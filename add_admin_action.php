<?php
/**
 * Add Admin User Endpoint (AJAX POST).
 * Restricts access to admin users, checks for duplicate usernames,
 * and inserts a new admin record into `leave_requests_users`.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';

start_app_session();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('ไม่มีสิทธิ์เข้าถึง (Role ปัจจุบัน: ' . ($_SESSION['role'] ?? 'ว่างเปล่า') . ')');
}

try {
    $pdo = get_db_connection();

    $username  = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = $_POST['role'] ?? 'admin';

    // ตรวจสอบว่ามี username นี้อยู่ในระบบหรือยัง
    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM leave_requests_users WHERE username = ?');
    $checkStmt->execute([$username]);
    if ($checkStmt->fetchColumn() > 0) {
        die('Username นี้มีในระบบแล้ว');
    }

    $stmt = $pdo->prepare('INSERT INTO leave_requests_users (username, full_name, role) VALUES (?, ?, ?)');
    if ($stmt->execute([$username, $full_name, $role])) {
        echo 'success';
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
