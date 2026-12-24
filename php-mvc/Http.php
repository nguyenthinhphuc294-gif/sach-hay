<?php
declare(strict_types=1);

final class ApiError extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}

final class Http
{
    private static ?string $cspNonce = null;

    public static function cspNonce(): string
    {
        return self::$cspNonce ??= base64_encode(random_bytes(16));
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        if ($status !== 204) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        exit;
    }

    public static function raw(int $limit): string
    {
        if (!preg_match('~^application/json(?:\s*;|$)~i', $_SERVER['CONTENT_TYPE'] ?? '')) {
            throw new ApiError(415, 'INVALID_REQUEST', 'Yêu cầu cần gửi dữ liệu JSON.');
        }
        $body = file_get_contents('php://input', false, null, 0, $limit + 1);
        if ($body === false || strlen($body) > $limit) throw new ApiError(413, 'INVALID_JSON', 'Nội dung gửi lên quá lớn.');
        return $body;
    }

    public static function decode(string $raw): array
    {
        try {
            $value = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $value = null;
        }
        if (!is_array($value)) throw new ApiError(400, 'INVALID_JSON', 'Nội dung yêu cầu không hợp lệ.');
        return $value;
    }

    public static function input(int $limit = 32768): array
    {
        if (($_SERVER['HTTP_X_SACHHAY_REQUEST'] ?? '') !== '1') {
            throw new ApiError(403, 'INVALID_REQUEST', 'Yêu cầu không hợp lệ.');
        }
        self::verifySameOriginIfPresent();
        return self::decode(self::raw($limit));
    }

    public static function verifySameOriginIfPresent(): void
    {
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin === '') {
            return;
        }
        $originHost = (string) (parse_url($origin, PHP_URL_HOST) ?? '');
        $originPort = parse_url($origin, PHP_URL_PORT);
        $originAuthority = $originPort ? ($originHost . ':' . $originPort) : $originHost;

        $allowedHosts = [];
        $reqHost = self::requestHost();
        if ($reqHost !== '') {
            $allowedHosts[] = strtolower($reqHost);
        }
        $appUrl = class_exists('Env') ? Env::get('APP_URL') : '';
        if ($appUrl !== '') {
            $appHost = (string) (parse_url($appUrl, PHP_URL_HOST) ?? '');
            $appPort = parse_url($appUrl, PHP_URL_PORT);
            if ($appHost !== '') {
                $allowedHosts[] = strtolower($appPort ? ($appHost . ':' . $appPort) : $appHost);
            }
        }
        if ($allowedHosts !== [] && !in_array(strtolower($originAuthority), $allowedHosts, true)) {
            throw new ApiError(403, 'INVALID_ORIGIN', 'Nguồn yêu cầu không hợp lệ.');
        }
    }

    public static function invalid(string $message = 'Dữ liệu gửi lên không hợp lệ.'): never
    {
        throw new ApiError(400, 'INVALID_INPUT', $message);
    }

    public static function text(mixed $value, int $max, int $min = 1): string
    {
        if (!is_string($value)) self::invalid();
        $value = trim($value);
        $size = mb_strlen($value, 'UTF-8');
        if ($size < $min || $size > $max) self::invalid();
        return $value;
    }

    public static function email(mixed $value): string
    {
        $email = strtolower(self::text($value, 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) self::invalid('Email không hợp lệ.');
        return $email;
    }

    public static function fromTrustedProxy(): bool
    {
        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remote === '') {
            return false;
        }
        $rawList = class_exists('Env') ? Env::get('TRUSTED_PROXY_IPS', '127.0.0.1,::1') : '127.0.0.1,::1';
        $trusted = array_filter(array_map('trim', explode(',', $rawList)));
        return in_array($remote, $trusted, true);
    }

    public static function secure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (self::fromTrustedProxy()) {
            $xfp = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
            if ($xfp === 'https') {
                return true;
            }
            $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
            if ($cfVisitor !== '' && str_contains(strtolower($cfVisitor), '"https"')) {
                return true;
            }
        }
        return false;
    }

    public static function clientIp(): string
    {
        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (self::fromTrustedProxy()) {
            $cfIp = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
            if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
                return $cfIp;
            }
            $xff = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
            if ($xff !== '') {
                $first = trim(explode(',', $xff)[0]);
                if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
                    return $first;
                }
            }
        }
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unknown';
    }

    public static function requestHost(): string
    {
        $candidates = [];
        if (self::fromTrustedProxy() && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $candidates[] = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
        }
        if (!empty($_SERVER['HTTP_HOST'])) {
            $candidates[] = trim((string) $_SERVER['HTTP_HOST']);
        }
        foreach ($candidates as $host) {
            if (preg_match('/^[a-zA-Z0-9.-]+(?::\d{1,5})?$/D', $host)) {
                return $host;
            }
        }
        return '';
    }

    public static function baseUrl(): string
    {
        $configured = class_exists('Env') ? rtrim(Env::get('APP_URL'), '/') : '';
        if ($configured !== '' && preg_match('~^https?://[a-zA-Z0-9.-]+(?::\d{1,5})?$~D', $configured)) {
            // Khi truy cập trực tiếp ở cổng nội bộ (127.0.0.1 / localhost) không qua tunnel, giữ đúng host nội bộ để dev không bị nhảy sang tunnel
            $host = self::requestHost();
            $isLocalDirect = !self::fromTrustedProxy() || empty($_SERVER['HTTP_CF_RAY']) && empty($_SERVER['HTTP_X_FORWARDED_PROTO']);
            if (!$isLocalDirect || $host === '' || str_ends_with(strtolower(parse_url($configured, PHP_URL_HOST) ?: ''), strtolower( explode(':', $host)[0] ))) {
                return $configured;
            }
            if (!in_array(strtolower(explode(':', $host)[0]), ['127.0.0.1', 'localhost'], true)) {
                return $configured;
            }
        }
        $host = self::requestHost();
        if ($host !== '') {
            return (self::secure() ? 'https://' : 'http://') . $host;
        }
        return $configured !== '' ? $configured : 'http://127.0.0.1:8787';
    }

    public static function configuredAppUrl(): string
    {
        $configured = class_exists('Env') ? rtrim(Env::get('APP_URL'), '/') : '';
        if ($configured !== '' && preg_match('~^https?://[a-zA-Z0-9.-]+(?::\d{1,5})?$~D', $configured)) {
            return $configured;
        }
        return self::baseUrl();
    }

    public static function url(string $path = '/'): string
    {
        $cleanPath = '/' . ltrim($path, '/');
        return self::baseUrl() . $cleanPath;
    }

    public static function sendSecurityHeaders(): void
    {
        $nonce = self::cspNonce();
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; font-src 'self' data:; media-src 'self' blob:; connect-src 'self' blob:; worker-src 'self' blob:; frame-src 'self' https://www.youtube-nocookie.com https://maps.google.com https://www.google.com");
        if (self::secure()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function enforceAdminEdgeProtection(bool $jsonResponse = false): void
    {
        if (!class_exists('Env')) {
            return;
        }
        $allowedRaw = Env::get('ADMIN_ALLOWED_IPS');
        if ($allowedRaw !== '') {
            $allowedIps = array_filter(array_map('trim', explode(',', $allowedRaw)));
            $clientIp = self::clientIp();
            if ($allowedIps !== [] && !in_array($clientIp, $allowedIps, true)) {
                if ($jsonResponse) {
                    self::json(['error' => 'Địa chỉ IP hiện tại không được phép truy cập trang quản trị.'], 403);
                }
                http_response_code(403);
                header('Content-Type: text/plain; charset=utf-8');
                exit('403 Forbidden - Truy cập quản trị bị giới hạn theo địa chỉ IP.');
            }
        }

        $basicUser = Env::get('ADMIN_BASIC_AUTH_USER');
        $basicHash = Env::get('ADMIN_BASIC_AUTH_HASH');
        if ($basicUser !== '' && $basicHash !== '') {
            $sentUser = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
            $sentPass = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');
            if ($sentUser === '' && !empty($_SERVER['HTTP_AUTHORIZATION']) && str_starts_with($_SERVER['HTTP_AUTHORIZATION'], 'Basic ')) {
                $decoded = base64_decode(substr($_SERVER['HTTP_AUTHORIZATION'], 6), true);
                if (is_string($decoded) && str_contains($decoded, ':')) {
                    [$sentUser, $sentPass] = explode(':', $decoded, 2);
                }
            }
            if (!hash_equals($basicUser, $sentUser) || !password_verify($sentPass, $basicHash)) {
                header('WWW-Authenticate: Basic realm="Sach Hay Admin Gate", charset="UTF-8"');
                http_response_code(401);
                if ($jsonResponse) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Yêu cầu xác thực lớp bảo vệ quản trị.'], JSON_UNESCAPED_UNICODE);
                } else {
                    header('Content-Type: text/plain; charset=utf-8');
                    echo '401 Unauthorized';
                }
                exit;
            }
        }
    }
}
