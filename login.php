<?php
/**
 * Med SSO Login Redirector.
 * Redirects authenticated users to the main page, or posts an SSO login request.
 */

require_once __DIR__ . '/config.php';

start_app_session();

// ถ้า Login อยู่แล้ว ไม่ต้องไปหน้า SSO ให้เด้งไปหน้าหลักเลย
if (isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

$sso = app_config('sso');
$client_id    = $sso['client_id'];
$redirect_uri = $sso['redirect_uri'];
$sso_url      = $sso['login_url'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to Med SSO...</title>
</head>
<body onload="document.getElementById('sso_form').submit();">
    <div style="text-align: center; margin-top: 50px;">
        <p>กำลังนำคุณเข้าสู่ระบบ Med SSO...</p>
        <form id="sso_form" action="<?php echo htmlspecialchars($sso_url, ENT_QUOTES, 'UTF-8'); ?>" method="POST">
            <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($client_id, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect_uri" value="<?php echo htmlspecialchars($redirect_uri, ENT_QUOTES, 'UTF-8'); ?>">
            <noscript>
                <p>โปรดคลิกปุ่มด้านล่างเพื่อเข้าสู่ระบบ</p>
                <button type="submit">คลิกเพื่อเข้าสู่ระบบ</button>
            </noscript>
        </form>
    </div>
</body>
</html>
