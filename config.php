<?php
/**
 * Application configuration loader and session bootstrapper.
 */

/**
 * Load application configuration from `config.local.php` (cached per request).
 *
 * @param string|null $section Optional top-level section key ('app', 'db', 'sso', 'mail').
 * @return array<string, mixed>
 */
function app_config(?string $section = null): array
{
    static $config = null;

    if ($config === null) {
        $localPath = __DIR__ . '/config.local.php';
        if (!file_exists($localPath)) {
            http_response_code(500);
            die('ไม่พบไฟล์ตั้งค่าระบบ (config.local.php) กรุณาคัดลอก config.example.php เป็น config.local.php และตั้งค่าให้เรียบร้อย');
        }
        $config = require $localPath;
    }

    if ($section !== null) {
        return $config[$section] ?? [];
    }

    return $config;
}

/**
 * Initialize PHP session with consistent cookie settings across all endpoints.
 */
function start_app_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $appConfig  = app_config('app');
    $cookiePath = $appConfig['session_cookie_path'] ?? '/';

    ini_set('session.cookie_path', $cookiePath);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

/**
 * Check whether the given username is configured as a built-in admin.
 *
 * @param string $username Logged-in username.
 * @return bool
 */
function is_configured_admin(string $username): bool
{
    $admins = app_config('app')['admin_usernames'] ?? [];
    $normalized = array_map('strtolower', $admins);

    return in_array(strtolower($username), $normalized, true);
}
