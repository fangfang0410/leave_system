<?php
/**
 * Med SSO Callback Handler.
 * Verifies the SSO bearer token via the Faculty HR API, resolves the user's role,
 * initializes the PHP session, and redirects to the appropriate dashboard.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';

start_app_session();

ini_set('display_errors', 0);
error_reporting(E_ALL);

/**
 * Fetch user profile from Med SSO HR API using the provided bearer token.
 *
 * @param string $username Username returned by Med SSO.
 * @param string $token    Bearer access token returned by Med SSO.
 * @param array  $sso      SSO configuration array.
 * @return array{ok: bool, data?: array<string, mixed>, error_code?: string, error_message?: string}
 */
function verify_sso_token(string $username, string $token, array $sso): array
{
    $api_url = $sso['api_url']
        . '?username=' . urlencode($username)
        . '&client_id=' . urlencode($sso['client_id']);

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        // Use the bundled Mozilla roots instead of the server's missing/outdated CA store.
        CURLOPT_CAINFO         => $sso['ca_bundle'] ?? (__DIR__ . '/certs/cacert.pem'),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CUSTOMREQUEST  => 'GET',
        CURLOPT_HTTPHEADER     => [
            "Authorization: Bearer $token",
        ],
    ]);

    $response   = curl_exec($curl);
    $http_code  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_errno = curl_errno($curl);
    $curl_error = curl_error($curl);
    curl_close($curl);

    // Separate transport failures from SSO rejections; never log the bearer token.
    if ($response === false || $curl_errno !== 0 || $http_code === 0) {
        $error_code = 'CURL-' . $curl_errno;
        $error_message = map_curl_error_message($curl_errno);

        $safe_error = str_replace([$token, $username], '[redacted]', $curl_error);
        $safe_error = str_replace(["\r", "\n"], ' ', $safe_error);
        error_log('[Med SSO] ' . $error_code . '; HTTP ' . $http_code . '; ' . $safe_error);

        return ['ok' => false, 'error_code' => $error_code, 'error_message' => $error_message];
    }

    if ($http_code !== 200) {
        $error_code = 'HTTP-' . $http_code;
        $error_message = ($http_code === 401 || $http_code === 403)
            ? 'Med SSO ไม่อนุญาตให้ยืนยันตัวตน กรุณาเริ่มเข้าสู่ระบบใหม่'
            : 'Med SSO ตอบกลับผิดพลาด กรุณาลองใหม่หรือแจ้งผู้ดูแลระบบ';
        error_log('[Med SSO] ' . $error_code);

        return ['ok' => false, 'error_code' => $error_code, 'error_message' => $error_message];
    }

    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($result)
        || !isset($result[0]) || !is_array($result[0]) || empty($result[0])) {
        $error_code = 'SSO-INVALID-RESPONSE';
        error_log('[Med SSO] ' . $error_code . '; HTTP ' . $http_code);

        return [
            'ok'            => false,
            'error_code'    => $error_code,
            'error_message' => 'Med SSO ส่งข้อมูลผู้ใช้ไม่สมบูรณ์ กรุณาลองใหม่หรือแจ้งผู้ดูแลระบบ',
        ];
    }

    return ['ok' => true, 'data' => $result[0]];
}

/**
 * Map a cURL error number to a user-friendly Thai diagnostic message.
 *
 * @param int $curl_errno cURL error code.
 * @return string
 */
function map_curl_error_message(int $curl_errno): string
{
    switch ($curl_errno) {
        case 5:
        case 6:
            return 'เว็บเซิร์ฟเวอร์ค้นหาที่อยู่ Med SSO ไม่ได้ กรุณาแจ้งผู้ดูแลระบบตรวจสอบ DNS';
        case 7:
            return 'เว็บเซิร์ฟเวอร์เชื่อมต่อ Med SSO ไม่ได้ กรุณาแจ้งผู้ดูแลระบบตรวจสอบเครือข่ายและ Firewall';
        case 28:
            return 'การเชื่อมต่อ Med SSO ใช้เวลานานเกินกำหนด กรุณาลองเข้าสู่ระบบใหม่';
        case 35:
        case 51:
        case 60:
        case 77:
            return 'เว็บเซิร์ฟเวอร์มีปัญหาในการเชื่อมต่อ SSL กับ Med SSO กรุณาแจ้งผู้ดูแลระบบตรวจสอบใบรับรอง CA และ TLS';
        default:
            return 'เว็บเซิร์ฟเวอร์ไม่ได้รับคำตอบจาก Med SSO กรุณาลองใหม่หรือแจ้งผู้ดูแลระบบ';
    }
}

/**
 * Determine whether the given username has administrator privileges in the database
 * or in local configuration.
 *
 * @param string $username Logged-in username.
 * @return bool
 */
function user_is_admin(string $username): bool
{
    if (is_configured_admin($username)) {
        return true;
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT role FROM leave_requests_users WHERE username = :uname');
        $stmt->execute(['uname' => $username]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user_data && strtolower((string) $user_data['role']) === 'admin';
    } catch (Exception $e) {
        // Fallback to doctor role if DB lookup fails so the login flow does not crash
        return false;
    }
}

// 1. รับค่าจากหน้า Login ของ Med SSO
$username = $_POST['username'] ?? null;
$token    = $_POST['token'] ?? null;

if (!$username || !$token) {
    header('Location: login.php?error=no_data');
    exit();
}

// 2. ตรวจสอบ Token กับ API ของคณะ
$sso    = app_config('sso');
$verify = verify_sso_token($username, $token, $sso);

if (!$verify['ok']) {
    header('Content-Type: text/html; charset=UTF-8');
    http_response_code(502);
    echo "<div style='text-align:center; margin-top:50px; font-family: \"Sarabun\", sans-serif;'>";
    echo '<h3>ขออภัย! การยืนยันตัวตนกับ Med SSO ผิดพลาด</h3>';
    echo '<p>' . htmlspecialchars($verify['error_message'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>รหัสข้อผิดพลาด: ' . htmlspecialchars($verify['error_code'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo "<a href='login.php' class='btn btn-primary'>กลับไปหน้าเข้าสู่ระบบ</a>";
    echo '</div>';
    exit();
}

// 3. ประกอบชื่อ-นามสกุลภาษาไทยและบันทึก Session
$profile   = $verify['data'];
$thaiFName = $profile['thaifname'] ?? '';
$thaiLName = $profile['thailname'] ?? '';
$fullname  = trim($thaiFName . ' ' . $thaiLName);

if ($fullname === '') {
    $fullname = $username;
}

$_SESSION['username'] = $username;
$_SESSION['fullname'] = $fullname;

// ตั้งค่าสิทธิ์เริ่มต้นเป็นแพทย์ และอัปเกรดเป็น admin หากตรงเงื่อนไข
$_SESSION['role'] = 'doctor';
$redirect_to      = 'index.php';

if (user_is_admin($username)) {
    $_SESSION['role'] = 'admin';
    $redirect_to      = 'admin_dashboard.php';
}

session_write_close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบสำเร็จ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Sarabun', sans-serif; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="card p-5 text-center" style="max-width: 400px;">
        <div class="mb-4">
            <div class="spinner-border text-success" style="width: 3rem; height: 3rem;" role="status"></div>
        </div>
        <h3 class="text-success mb-3">เข้าสู่ระบบสำเร็จ</h3>
        <p class="text-muted">ยินดีต้อนรับคุณ<br><strong class="text-dark"><?php echo htmlspecialchars($_SESSION['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <p class="small text-secondary mt-2">กำลังพาคุณไปยังหน้าหลัก...</p>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = <?php echo json_encode($redirect_to); ?>;
        }, 2000);
    </script>
</body>
</html>
