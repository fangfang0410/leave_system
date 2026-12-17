<?php
/**
 * Session Logout Handler.
 * Clears session data, expires the session cookie, and redirects to login.php.
 */

require_once __DIR__ . '/config.php';

start_app_session();

// ล้างค่า Session ทั้งหมด
$_SESSION = [];

// ทำลาย Cookie ของ Session ใน Browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: login.php');
exit();
