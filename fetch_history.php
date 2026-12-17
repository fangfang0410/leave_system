<?php
/**
 * Leave History Table Fragment.
 * Renders the latest 10 leave requests for the currently logged-in user.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';

start_app_session();

$login_user = $_SESSION['username'] ?? '';

if (!$login_user) {
    echo '<div class="p-4 text-center text-muted">กรุณาเข้าสู่ระบบ</div>';
    return;
}

/**
 * Map a Thai leave type label to a Bootstrap badge color class.
 *
 * @param string $leaveType Leave type name.
 * @return string
 */
function leave_type_badge_class(string $leaveType): string
{
    $map = [
        'ลาป่วย'           => 'bg-danger',
        'ลาพักผ่อน'        => 'bg-success',
        'ลากิจ'            => 'bg-warning text-dark',
        'ลาไปประชุม/อบรม' => 'bg-info text-dark',
    ];

    return $map[$leaveType] ?? 'bg-secondary';
}

try {
    $conn = get_db_connection();

    $sql = 'SELECT TOP 10 *, DATEDIFF(day, start_date, end_date) + 1 AS calculated_days
            FROM leave_requests
            WHERE username = ?
            ORDER BY created_at DESC';

    $stmt = $conn->prepare($sql);
    $stmt->execute([$login_user]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($rows) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-hover mb-0">';
        echo '<thead class="table-light">
                <tr>
                    <th>วันที่ส่ง</th>
                    <th>ชื่อแพทย์</th>
                    <th>ประเภท</th>
                    <th>ช่วงวันที่ลา</th>
                    <th class="text-end">สถานะ / การจัดการ</th>
                </tr>
            </thead>';
        echo '<tbody>';

        foreach ($rows as $row) {
            $s_date = isset($row['start_date']) ? date('d/m/y', strtotime($row['start_date'])) : '-';
            $e_date = isset($row['end_date']) ? date('d/m/y', strtotime($row['end_date'])) : '-';
            $range  = $s_date . ' - ' . $e_date;

            $l_type     = $row['leave_type'] ?? 'ไม่ระบุ';
            $type_class = leave_type_badge_class($l_type);
            $total_days = $row['total_days'] ?? $row['calculated_days'] ?? 0;
            $status     = $row['status'] ?? 'approved';
            $leave_id   = (int) $row['id'];

            $doctor_name_safe = htmlspecialchars((string) $row['doctor_name'], ENT_QUOTES, 'UTF-8');
            $l_type_safe      = htmlspecialchars((string) $l_type, ENT_QUOTES, 'UTF-8');

            echo "<tr>
                    <td class='align-middle'>
                        <div class='small'>" . date('d/m/Y', strtotime($row['created_at'])) . "</div>
                        <div class='text-muted' style='font-size: 0.7rem;'>" . date('H:i', strtotime($row['created_at'])) . " น.</div>
                    </td>
                    <td class='align-middle fw-bold'>{$doctor_name_safe}</td>
                    <td class='align-middle'><span class='badge $type_class'>{$l_type_safe}</span></td>
                    <td class='align-middle'>
                        <div>$range</div>
                        <div class='text-muted fw-bold' style='font-size: 0.75rem;'>รวม {$total_days} วัน</div>
                    </td>
                    <td class='align-middle text-end'>";

            if ($status === 'canceled' || $status === 'ยกเลิก') {
                echo "<span class='badge rounded-pill bg-light text-muted border'>ยกเลิกแล้ว</span>";
            } else {
                echo "<div class='d-flex flex-row align-items-center justify-content-end gap-2'>";
                echo "  <span class='badge rounded-pill bg-light text-success border' style='font-size: 0.75rem; padding: 5px 10px;'>ส่งแล้ว</span>";
                echo "  <button type='button' class='btn btn-outline-danger btn-sm rounded-pill px-3'
                            onclick='cancelLeave($leave_id)'
                            style='font-size: 0.75rem; padding: 2px 12px; min-width: 70px;'>
                            ยกเลิก
                        </button>";
                echo '</div>';
            }
            echo '</td></tr>';
        }

        echo '</tbody></table></div>';
    } else {
        echo '<div class="p-4 text-center text-muted border rounded bg-white">ไม่พบประวัติการลาของคุณ</div>';
    }
} catch (Exception $e) {
    echo "<div class='text-muted p-3'>ไม่สามารถดึงข้อมูลประวัติได้ในขณะนี้</div>";
}
