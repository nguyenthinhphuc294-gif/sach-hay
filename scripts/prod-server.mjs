import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT_DIR = path.resolve(__dirname, '..');
const PUBLIC_DIR = fs.realpathSync(path.join(ROOT_DIR, 'server', 'public'));
const ROUTER_SCRIPT = path.join(ROOT_DIR, 'php-mvc', 'prod-router.php');
const LOG_DIR = path.join(ROOT_DIR, 'php-mvc', 'storage', 'logs');
const SESSION_DIR = path.join(ROOT_DIR, 'php-mvc', 'storage', 'sessions');

fs.mkdirSync(LOG_DIR, { recursive: true });
fs.mkdirSync(SESSION_DIR, { recursive: true });

const HOST = '127.0.0.1';
const PORT = Number(process.env.PORT || 8787);
const WORKER_COUNT = Number(process.env.PHP_WORKERS || 4);
const BASE_WORKER_PORT = Number(process.env.PHP_BASE_PORT || 18781);

function resolvePhpBinary() {
  const bundled = path.join(ROOT_DIR, '.php-runtime', 'php.exe');
  if (fs.existsSync(bundled)) return bundled;
  return 'php';
}

const PHP_BIN = resolvePhpBinary();
const PHP_INI = path.join(ROOT_DIR, '.php-runtime', 'php.ini');

const MIME_TYPES = {
  '.css': 'text/css; charset=UTF-8',
  '.js': 'application/javascript; charset=UTF-8',
  '.mjs': 'application/javascript; charset=UTF-8',
  '.html': 'text/html; charset=UTF-8',
  '.json': 'application/json; charset=UTF-8',
  '.svg': 'image/svg+xml',
  '.webp': 'image/webp',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.gif': 'image/gif',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2',
  '.woff': 'font/woff',
  '.ttf': 'font/ttf',
  '.otf': 'font/otf',
  '.mp3': 'audio/mpeg',
  '.mp4': 'video/mp4',
  '.webm': 'video/webm',
  '.txt': 'text/plain; charset=UTF-8',
  '.xml': 'application/xml; charset=UTF-8',
  '.webmanifest': 'application/manifest+json; charset=UTF-8',
};

const COMPRESSIBLE_EXTS = new Set(['.css', '.js', '.mjs', '.html', '.svg', '.json', '.xml', '.txt', '.ttf', '.otf', '.webmanifest']);
const LONG_CACHE_EXTS = new Set(['.woff2', '.woff', '.ttf', '.otf', '.webp', '.png', '.jpg', '.jpeg', '.svg', '.ico']);

function chooseEncoding(req) {
  const accept = String(req.headers['accept-encoding'] || '').toLowerCase();
  if (accept.includes('br')) return 'br';
  if (accept.includes('gzip')) return 'gzip';
  return null;
}

function appendVary(existing, token) {
  if (!existing) return token;
  const parts = String(existing).split(',').map(s => s.trim().toLowerCase());
  return parts.includes(token.toLowerCase()) ? existing : `${existing}, ${token}`;
}

const CSP_POLICY = [
  "default-src 'self'",
  "base-uri 'self'",
  "form-action 'self'",
  "frame-ancestors 'self'",
  "object-src 'none'",
  "script-src 'self' 'unsafe-inline'",
  "style-src 'self' 'unsafe-inline'",
  "img-src 'self' data: blob: https:",
  "font-src 'self' data:",
  "media-src 'self' blob:",
  "connect-src 'self' blob:",
  "worker-src 'self' blob:",
  "frame-src 'self' https://maps.google.com https://www.google.com",
].join('; ');

const FORBIDDEN_EXT_RE =
  /\.(?:sqlite|sqlite3|db|db-wal|db-shm|sqlite-wal|sqlite-shm|sql|env|log|bak|old|orig|swp|ini|bat|cmd|ps1|sh|cjs|hash|attempts|yml|yaml|py)$/i;
const FORBIDDEN_PREFIX_RE = /^\/(?:storage|php-mvc|scripts|vendor|node_modules)(?:\/|$)/i;

function isForbiddenRequest(rawUrl) {
  if (!rawUrl || rawUrl.includes('\0')) return true;
  if (/%2e%2e|%5c|%00/i.test(rawUrl)) return true;
  let pathname = '/';
  try {
    const qIdx = rawUrl.indexOf('?');
    pathname = decodeURIComponent(qIdx >= 0 ? rawUrl.slice(0, qIdx) : rawUrl);
  } catch {
    return true;
  }
  if (pathname.includes('\0') || pathname.includes('\\')) return true;
  if (/(?:^|\/)\.\.(?:\/|$)/.test(pathname)) return true;
  if (/(?:^|\/)\.(?!well-known(?:\/|$))/.test(pathname)) return true;
  if (FORBIDDEN_EXT_RE.test(pathname)) return true;
  if (FORBIDDEN_PREFIX_RE.test(pathname)) return true;
  return false;
}

function isHttpsRequest(req) {
  const xfp = String(req.headers['x-forwarded-proto'] || '').split(',')[0].trim().toLowerCase();
  if (xfp === 'https') return true;
  const cfVisitor = String(req.headers['cf-visitor'] || '').toLowerCase();
  return cfVisitor.includes('"https"');
}

function setSecurityHeaders(req, res) {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('X-Frame-Options', 'SAMEORIGIN');
  res.setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
  res.setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
  res.setHeader('Content-Security-Policy', CSP_POLICY);
  if (isHttpsRequest(req)) {
    res.setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
  }
}

function tryServeStatic(req, res) {
  if (req.method !== 'GET' && req.method !== 'HEAD') return false;
  const qIdx = (req.url || '/').indexOf('?');
  const rawPath = qIdx >= 0 ? req.url.slice(0, qIdx) : (req.url || '/');
  let decodedPath;
  try {
    decodedPath = decodeURIComponent(rawPath);
  } catch {
    return false;
  }
  if (decodedPath === '/' || decodedPath.endsWith('.php') || decodedPath.startsWith('/api/') || decodedPath.startsWith('/media/')) {
    return false;
  }

  const candidatePath = path.join(PUBLIC_DIR, decodedPath.replace(/^\/+/, ''));
  let realCandidate;
  try {
    realCandidate = fs.realpathSync(candidatePath);
  } catch {
    return false;
  }

  const prefix = PUBLIC_DIR.endsWith(path.sep) ? PUBLIC_DIR : PUBLIC_DIR + path.sep;
  if (!realCandidate.toLowerCase().startsWith(prefix.toLowerCase())) {
    return false;
  }

  let stat;
  try {
    stat = fs.statSync(realCandidate);
  } catch {
    return false;
  }
  if (!stat.isFile()) return false;

  const ext = path.extname(realCandidate).toLowerCase();
  if (ext === '.php') return false;

  const mime = MIME_TYPES[ext] || 'application/octet-stream';
  setSecurityHeaders(req, res);
  res.setHeader('Content-Type', mime);
  const cacheControl = ext === '.html'
    ? 'public, max-age=300'
    : (LONG_CACHE_EXTS.has(ext)
      ? 'public, max-age=604800, stale-while-revalidate=604800'
      : 'public, max-age=86400, stale-while-revalidate=604800');
  res.setHeader('Cache-Control', cacheControl);
  res.setHeader('Accept-Ranges', 'bytes');

  const total = stat.size;
  const rangeHeader = req.headers.range;
  if (rangeHeader && /^bytes=\d*-\d*$/.test(rangeHeader)) {
    const [startStr, endStr] = rangeHeader.replace(/^bytes=/, '').split('-');
    let start = startStr === '' ? Math.max(0, total - Number(endStr || 0)) : Number(startStr);
    let end = endStr === '' || startStr === '' ? total - 1 : Math.min(total - 1, Number(endStr));
    if (Number.isNaN(start) || Number.isNaN(end) || start > end || start >= total) {
      res.writeHead(416, { 'Content-Range': `bytes */${total}` });
      res.end();
      return true;
    }
    res.writeHead(206, {
      'Content-Range': `bytes ${start}-${end}/${total}`,
      'Content-Length': end - start + 1,
    });
    if (req.method === 'HEAD') {
      res.end();
      return true;
    }
    const rStream = fs.createReadStream(realCandidate, { start, end });
    res.on('close', () => rStream.destroy());
    rStream.on('error', () => res.destroy());
    rStream.pipe(res);
    return true;
  }

  const encoding = total >= 1024 && COMPRESSIBLE_EXTS.has(ext) ? chooseEncoding(req) : null;
  if (encoding) {
    res.setHeader('Content-Encoding', encoding);
    res.setHeader('Vary', appendVary(res.getHeader('Vary'), 'Accept-Encoding'));
    res.writeHead(200);
    if (req.method === 'HEAD') {
      res.end();
      return true;
    }
    const compressor = encoding === 'br'
      ? zlib.createBrotliCompress({ params: { [zlib.constants.BROTLI_PARAM_QUALITY]: 4 } })
      : zlib.createGzip({ level: 6 });
    fs.createReadStream(realCandidate).pipe(compressor).pipe(res);
    return true;
  }

  res.writeHead(200, { 'Content-Length': total });
  if (req.method === 'HEAD') {
    res.end();
    return true;
  }
  const fStream = fs.createReadStream(realCandidate);
  res.on('close', () => fStream.destroy());
  fStream.on('error', () => res.destroy());
  fStream.pipe(res);
  return true;
}

const workers = [];
let shuttingDown = false;
let rrCursor = 0;

function spawnPhpWorker(index) {
  const port = BASE_WORKER_PORT + index;
  const args = [];
  if (fs.existsSync(PHP_INI)) {
    args.push('-c', PHP_INI);
  }
  args.push(
    '-d', 'display_errors=0',
    '-d', 'display_startup_errors=0',
    '-d', 'html_errors=0',
    '-d', 'log_errors=1',
    '-d', `error_log=${path.join(LOG_DIR, 'php-error.log')}`,
    '-d', 'expose_php=0',
    '-d', 'session.use_strict_mode=1',
    '-d', 'session.use_only_cookies=1',
    '-d', 'session.cookie_httponly=1',
    '-d', 'session.cookie_samesite=Lax',
    '-d', `session.save_path=${SESSION_DIR}`,
    '-S', `${HOST}:${port}`,
    '-t', PUBLIC_DIR,
    ROUTER_SCRIPT
  );

  const proc = spawn(PHP_BIN, args, {
    cwd: ROOT_DIR,
    stdio: ['ignore', 'ignore', 'pipe'],
    windowsHide: true,
    env: { ...process.env },
  });

  const worker = { index, port, proc, inflight: 0, alive: true };
  workers[index] = worker;

  const errLogStream = fs.createWriteStream(path.join(LOG_DIR, 'php-worker.log'), { flags: 'a' });
  proc.stderr.on('data', chunk => {
    const line = chunk.toString('utf8');
    // Bỏ log truy cập thông thường 200/303/204 của CLI server để không ghi IP hay query nhạy cảm thừa, chỉ giữ lỗi/cảnh báo
    if (/Fatal|Error|Warning|Exception|Security|Failed/i.test(line)) {
      errLogStream.write(`[worker-${port} ${new Date().toISOString()}] ${line}`);
    }
  });

  proc.on('exit', (code, signal) => {
    worker.alive = false;
    errLogStream.end();
    if (!shuttingDown) {
      setTimeout(() => spawnPhpWorker(index), 600);
    }
  });

  return worker;
}

function pickWorker() {
  let best = null;
  for (let i = 0; i < workers.length; i++) {
    const idx = (rrCursor + i) % workers.length;
    const w = workers[idx];
    if (!w || !w.alive) continue;
    if (!best || w.inflight < best.inflight) {
      best = w;
      if (w.inflight === 0) {
        rrCursor = (idx + 1) % workers.length;
        break;
      }
    }
  }
  return best || workers[0];
}

for (let i = 0; i < WORKER_COUNT; i++) {
  spawnPhpWorker(i);
}

const server = http.createServer((req, res) => {
  if (isForbiddenRequest(req.url || '/')) {
    setSecurityHeaders(req, res);
    res.writeHead(403, {
      'Content-Type': 'text/plain; charset=utf-8',
      'Cache-Control': 'no-store',
    });
    res.end('403 Forbidden');
    return;
  }

  if (tryServeStatic(req, res)) {
    return;
  }

  const worker = pickWorker();
  if (!worker) {
    setSecurityHeaders(req, res);
    res.writeHead(503, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('Máy chủ đang khởi động lại, vui lòng thử lại sau giây lát.');
    return;
  }

  worker.inflight++;
  const forwardHeaders = { ...req.headers };
  delete forwardHeaders.connection;

  const proxyReq = http.request(
    {
      hostname: HOST,
      port: worker.port,
      method: req.method,
      path: req.url,
      headers: forwardHeaders,
      timeout: 35000,
    },
    proxyRes => {
      const outHeaders = { ...proxyRes.headers };
      delete outHeaders['x-powered-by'];
      const ct = String(outHeaders['content-type'] || '').toLowerCase();
      const canCompress =
        req.method !== 'HEAD' &&
        (proxyRes.statusCode || 200) !== 204 &&
        !outHeaders['content-encoding'] &&
        /^(?:text\/|application\/(?:json|xml|javascript)|image\/svg\+xml)/i.test(ct);
      const encoding = canCompress ? chooseEncoding(req) : null;
      if (encoding) {
        delete outHeaders['content-length'];
        outHeaders['content-encoding'] = encoding;
        outHeaders['vary'] = appendVary(outHeaders['vary'], 'Accept-Encoding');
        res.writeHead(proxyRes.statusCode || 502, outHeaders);
        const compressor = encoding === 'br'
          ? zlib.createBrotliCompress({ params: { [zlib.constants.BROTLI_PARAM_QUALITY]: 4 } })
          : zlib.createGzip({ level: 6 });
        proxyRes.pipe(compressor).pipe(res);
        return;
      }
      res.writeHead(proxyRes.statusCode || 502, outHeaders);
      proxyRes.pipe(res);
    }
  );

  const finalize = () => {
    if (worker.inflight > 0) worker.inflight--;
  };
  res.on('close', finalize);

  proxyReq.on('timeout', () => {
    proxyReq.destroy(new Error('Upstream PHP timeout'));
  });

  proxyReq.on('error', () => {
    if (!res.headersSent) {
      setSecurityHeaders(req, res);
      res.writeHead(502, { 'Content-Type': 'text/plain; charset=utf-8' });
      res.end('Hệ thống đang bận xử lý yêu cầu. Vui lòng tải lại trang.');
    } else {
      res.end();
    }
  });

  req.pipe(proxyReq);
});

server.keepAliveTimeout = 65000;
server.headersTimeout = 66000;
server.requestTimeout = 0;

function shutdown() {
  if (shuttingDown) return;
  shuttingDown = true;
  server.close(() => process.exit(0));
  for (const w of workers) {
    try {
      if (w?.proc && !w.proc.killed) w.proc.kill();
    } catch {}
  }
  setTimeout(() => process.exit(0), 1500).unref();
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);

const gatewayLog = fs.createWriteStream(path.join(LOG_DIR, 'gateway.log'), { flags: 'a' });
server.listen(PORT, HOST, () => {
  gatewayLog.write(`[${new Date().toISOString()}] [Sach Hay Gateway] Listening on http://${HOST}:${PORT} with ${WORKER_COUNT} PHP 8.3 workers\n`);
});
