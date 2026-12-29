<?php

namespace App\Core;

use Source\Models\User;

class Auth
{
    private static function getConfig(string $key, $default = null)
    {
        $envKey = 'AUTH_' . strtoupper($key);
        return env($envKey, $default);
    }

    /** Example values published in this repository; never valid as a secret. */
    private const PLACEHOLDER_SECRETS = [
        'your-super-secret-key',
        'your-super-secret-key-change-this-in-production',
    ];

    /**
     * Fail early when the signing key is missing or is a published example,
     * since anyone could then forge "remember me" tokens.
     */
    public static function assertConfigured(): void
    {
        self::secret();
    }

    private static function secret(): string
    {
        $secret = (string) self::getConfig('SECRET_KEY', '');

        if ($secret === '' || in_array($secret, self::PLACEHOLDER_SECRETS, true)) {
            throw new \RuntimeException(
                'AUTH_SECRET_KEY is missing or still set to the example value. Generate one with: '
                . 'php -r "echo bin2hex(random_bytes(32));"'
            );
        }

        return $secret;
    }

    /**
     * Return $url if it is a path on this site, or $default otherwise.
     */
    public static function localRedirect(mixed $url, string $default = '/'): string
    {
        // "//host" and "/\\host" leave the site, and browsers strip control characters.
        if (!is_string($url) || !preg_match('#^/(?![/\\\\])[^\x00-\x1f\x7f]*$#D', $url)) {
            return $default;
        }

        return $url;
    }

    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Strict');
            // Keep PHP from discarding session data before our own expiry.
            ini_set('session.gc_maxlifetime', (string) max((int) ini_get('session.gc_maxlifetime'), self::sessionExpiry()));

            session_start();

            if (!isset($_SESSION['last_regeneration'])) {
                self::regenerateSession();
            } elseif (time() - $_SESSION['last_regeneration'] > self::getConfig('SESSION_REGENERATE', 1800)) {
                self::regenerateSession();
            }
        }
    }

    private static function regenerateSession(): void
    {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }

    public static function generateToken(array $data, string $purpose = 'auth'): string
    {
        $secret = self::secret();
        $algorithm = self::getConfig('TOKEN_ALGORITHM', 'sha256');
        $timestamp = time();
        $random = bin2hex(random_bytes(32));

        $payload = implode('|', [
            json_encode($data),
            $purpose,
            $timestamp,
            $random,
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);

        $signature = hash_hmac($algorithm, $payload, $secret);

        return base64_encode(implode('|', [
            json_encode($data),
            $purpose,
            $timestamp,
            $random,
            $signature
        ]));
    }

    public static function validateToken(string $token, string $purpose = 'auth'): ?array
    {
        $secret = self::secret();
        $algorithm = self::getConfig('TOKEN_ALGORITHM', 'sha256');

        $parts = explode('|', base64_decode($token));
        if (count($parts) < 5) {
            return null;
        }

        // The JSON data comes first and may itself contain "|".
        [$tokenPurpose, $timestamp, $random, $signature] = array_splice($parts, -4);
        $dataString = implode('|', $parts);

        $tokenExpiry = self::getConfig('TOKEN_EXPIRY', 86400);
        if (time() - (int) $timestamp > $tokenExpiry) {
            return null;
        }

        if ($tokenPurpose !== $purpose) {
            return null;
        }

        $expectedPayload = implode('|', [
            $dataString,
            $purpose,
            $timestamp,
            $random,
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);

        $expectedSignature = hash_hmac($algorithm, $expectedPayload, $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        return json_decode($dataString, true);
    }

    public static function login(array $credentials, bool $remember = false): void
    {
        self::startSecureSession();
        // A new ID on login prevents session fixation.
        self::regenerateSession();

        $_SESSION['auth_credentials'] = $credentials;
        $_SESSION['auth_last_activity'] = time();
        $_SESSION['auth_session_id'] = bin2hex(random_bytes(16));

        if ($remember) {
            $rememberExpiry = (int) self::getConfig('REMEMBER_EXPIRY', 2592000);
            $rememberToken = RememberToken::issue((int) $credentials['user_id'], $rememberExpiry);
            setcookie('remember_token', $rememberToken, [
                'expires' => time() + $rememberExpiry,
                'path' => '/',
                'domain' => '',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
    }

    public static function user(): ?array
    {
        self::startSecureSession();

        if (isset($_SESSION['auth_credentials'])) {
            $credentials = self::validateSession();
            if ($credentials) {
                return $credentials;
            }
        }

        if (isset($_COOKIE['remember_token'])) {
            $userId = RememberToken::userId($_COOKIE['remember_token']);
            // Load the account again: it may have changed or been deleted.
            $user = $userId !== null ? ORMHelper::findByPK(User::class, $userId) : null;
            if ($user instanceof User) {
                self::login($user->credentials());
                return $user->credentials();
            }
        }

        return null;
    }

    private static function validateSession(): ?array
    {
        if (time() - ($_SESSION['auth_last_activity'] ?? 0) > self::sessionExpiry()) {
            // Not logout(): the "remember me" token must survive an idle session.
            $_SESSION = [];
            self::regenerateSession();
            return null;
        }

        $_SESSION['auth_last_activity'] = time();

        return $_SESSION['auth_credentials'];
    }

    /**
     * Seconds without requests after which a session ends.
     */
    private static function sessionExpiry(): int
    {
        return (int) self::getConfig('SESSION_EXPIRY', 1800);
    }

    public static function logout(): void
    {
        self::startSecureSession();

        $_SESSION = [];

        if (isset($_COOKIE['remember_token'])) {
            RememberToken::revoke($_COOKIE['remember_token']);
            setcookie('remember_token', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }

        session_destroy();
    }

    public static function requireAuth(string $redirectUrl = '/auth/login'): array
    {
        $user = self::user();

        if (!$user) {
            http_response_code(302);
            header('Location: ' . $redirectUrl . '?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }

        return $user;
    }

    public static function csrfToken(): string
    {
        self::startSecureSession();

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validateCsrf(mixed $token): bool
    {
        self::startSecureSession();

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }
}