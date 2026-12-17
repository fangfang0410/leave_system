<?php
/**
 * Leave Request Submission Endpoint (AJAX POST).
 * Validates the 7-day advance notice requirement, inserts the leave request
 * into SQL Server, and sends an HTML email notification via PHPMailer.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/helpers.php';

start_app_session();

ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit();
}

$doctor_name = $_POST['doctor_name'] ?? '';
$leave_type  = $_POST['leave_type'] ?? '';
$start_date  = $_POST['start_date'] ?? '';
$end_date    = $_POST['end_date'] ?? '';
$total_days  = $_POST['total_days'] ?? 0;
$reason      = $_POST['reason'] ?? '';

// ตรวจสอบเงื่อนไขการลาล่วงหน้าอย่างน้อย 7 วัน
$today        = new DateTime('today');
$start        = new DateTime($start_date);
$interval     = $today->diff($start);
$days_advance = (int) $interval->format('%r%a');

if ($days_advance < 7) {
    die("Error: เงื่อนไขการลาต้องล่วงหน้า 7 วัน (คุณเลือกห่างเพียง $days_advance วัน)");
}

$username = $_SESSION['username'] ?? 'guest';

try {
    $conn = get_db_connection();

    $sql = 'INSERT INTO leave_requests (doctor_name, start_date, end_date, leave_type, reason, username, total_days, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, GETDATE())';
    $stmt = $conn->prepare($sql);
    $status_value = 'ส่งแล้ว';

    $insert_success = $stmt->execute([
        $doctor_name,
        $start_date,
        $end_date,
        $leave_type,
        $reason,
        $username,
        $total_days,
        $status_value,
    ]);

    if ($insert_success) {
        try {
            send_leave_email([
                'is_cancel'   => false,
                'subject'     => "แจ้งลาแพทย์นอกเวลา: $doctor_name",
                'doctor_name' => $doctor_name,
                'leave_type'  => $leave_type,
                'start_date'  => $start_date,
                'end_date'    => $end_date,
                'total_days'  => $total_days,
                'username'    => $username,
            ]);
            echo 'success';
        } catch (Exception $e) {
            echo 'บันทึกสำเร็จแต่ส่งอีเมลไม่สำเร็จ: ' . $e->getMessage();
        }
    }
} catch (Exception $e) {
    echo 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage();
}
