<?php
/**
 * Leave Cancellation Endpoint (AJAX POST).
 * Marks a leave request as 'canceled' in SQL Server and sends a cancellation email.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/helpers.php';

start_app_session();

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_POST['id'])) {
    exit();
}

$id = $_POST['id'];

try {
    $conn = get_db_connection();

    // ดึงข้อมูลการลาเดิมมาเก็บไว้เพื่อใช้ในอีเมลก่อนจะยกเลิก
    $stmt_select = $conn->prepare('SELECT * FROM leave_requests WHERE id = ?');
    $stmt_select->execute([$id]);
    $leave_data = $stmt_select->fetch(PDO::FETCH_ASSOC);

    if (!$leave_data) {
        echo 'error_data_not_found';
        exit();
    }

    // Update สถานะเป็น 'canceled'
    $stmt_update = $conn->prepare("UPDATE leave_requests SET status = 'canceled' WHERE id = ?");
    $result = $stmt_update->execute([$id]);

    if (!$result) {
        echo 'error_db_update';
        exit();
    }

    try {
        send_leave_email([
            'is_cancel'   => true,
            'subject'     => '⚠️ แจ้งยกเลิกการลา: ' . $leave_data['doctor_name'],
            'from_name'   => 'ระบบแจ้งลาคลินิกนอกเวลา (ยกเลิก)',
            'doctor_name' => $leave_data['doctor_name'],
            'leave_type'  => $leave_data['leave_type'] ?? '',
            'start_date'  => $leave_data['start_date'],
            'end_date'    => $leave_data['end_date'],
            'total_days'  => $leave_data['total_days'],
        ]);
        echo 'success';
    } catch (Exception $e) {
        echo 'success_but_mail_error: ' . $e->getMessage();
    }
} catch (PDOException $e) {
    echo 'Database Error: ' . $e->getMessage();
}
