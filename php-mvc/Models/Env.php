<?php
declare(strict_types=1);

final class Env
{
    private static bool $loaded = false;
    /** @var array<string, string> */
    private static array $values = [];

    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $projectEnv = dirname(__DIR__, 2) . '/.env';
        self::parseFile($projectEnv, null);

        // In local dev CLI server, allow fallback to ~/.env for AI API keys if not set in project .env
        if (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli') {
            $home = getenv('USERPROFILE') ?: getenv('HOME') ?: '';
            if ($home !== '') {
                self::parseFile($home . '/.env', [
                    'DEEPSEEK_API_KEY',
                    'DEEPSEEK_MODEL',
                    'DEEPSEEK_PRO_MODEL',
                    'GEMINI_API_KEY',
                    'GEMINI_MODEL',
                    'GROQ_API_KEY',
                    'GROQ_MODEL',
                    'OPENROUTER_API_KEY',
                    'OPENROUTER_MODEL',
                ]);
            }
        }
    }

    /**
     * @param list<string>|null $allowList
     */
    private static function parseFile(string $path, ?array $allowList): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }
            $eq = strpos($line, '=');
            if ($eq === false) {
                continue;
            }
            $name = trim(substr($line, 0, $eq));
            if ($name === '' || !preg_match('/^[A-Z0-9_]+$/', $name)) {
                continue;
            }
            if ($allowList !== null && !in_array($name, $allowList, true)) {
                continue;
            }
            if (isset(self::$values[$name])) {
                continue;
            }
            $val = trim(substr($line, $eq + 1));
            if (strlen($val) >= 2) {
                $first = $val[0];
                $last = $val[strlen($val) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $val = substr($val, 1, -1);
                }
            }
            if ($val !== '') {
                self::$values[$name] = $val;
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $envVal = getenv($key);
        if (is_string($envVal) && trim($envVal) !== '') {
            return trim($envVal);
        }
        if (isset($_ENV[$key]) && is_string($_ENV[$key]) && trim($_ENV[$key]) !== '') {
            return trim($_ENV[$key]);
        }
        self::load();
        if (isset(self::$values[$key]) && self::$values[$key] !== '') {
            return self::$values[$key];
        }
        if ($key === 'APP_URL') {
            $runtimeUrlFile = dirname(__DIR__, 2) . '/.online-state/current-url.txt';
            if (is_file($runtimeUrlFile) && is_readable($runtimeUrlFile)) {
                $runtimeUrl = trim((string) @file_get_contents($runtimeUrlFile));
                if ($runtimeUrl !== '' && preg_match('~^https?://[a-zA-Z0-9.-]+(?::\d{1,5})?$~D', $runtimeUrl)) {
                    return rtrim($runtimeUrl, '/');
                }
            }
        }
        return $default;
    }
}
