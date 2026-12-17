<?php
/**
 * Administrator Dashboard.
 * Displays all leave requests with doctor/date filtering, an interactive FullCalendar
 * view of active leaves, and a modal to register additional admin accounts.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/helpers.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

start_app_session();

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// เชื่อมต่อฐานข้อมูล SQL Server
$db_status = false;
$db_error  = null;
try {
    $pdo       = get_db_connection();
    $db_status = true;
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

$doctors         = [];
$results         = [];
$events          = [];
$date_start      = $_GET['date_start'] ?? '';
$date_end        = $_GET['date_end'] ?? '';
$selected_doctor = $_GET['filter_doctor'] ?? '';

if ($db_status) {
    try {
        // ดึงรายชื่อหมอสำหรับ Filter Dropdown
        $stmt_docs = $pdo->query('SELECT DISTINCT doctor_name FROM leave_requests ORDER BY doctor_name ASC');
        $doctors   = $stmt_docs->fetchAll(PDO::FETCH_ASSOC);

        // Query รายการลาตามเงื่อนไข Filter (ชื่อหมอ และ/หรือ ช่วงวันที่ลาคาบเกี่ยว)
        $sql    = 'SELECT *, DATEDIFF(day, start_date, end_date) + 1 AS total_days
                   FROM leave_requests WHERE 1=1';
        $params = [];

        if (!empty($selected_doctor)) {
            $sql     .= ' AND doctor_name = ?';
            $params[] = $selected_doctor;
        }

        if (!empty($date_start) && !empty($date_end)) {
            $sql     .= ' AND (start_date <= ? AND end_date >= ?)';
            $params[] = $date_end;
            $params[] = $date_start;
        }

        $sql .= ' ORDER BY start_date DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // เตรียมข้อมูล Events สำหรับ FullCalendar (ไม่แสดงรายการที่ถูกยกเลิก)
        foreach ($results as $row) {
            if ($row['status'] === 'canceled' || $row['status'] === 'ยกเลิกแล้ว') {
                continue;
            }

            $events[] = [
                'title'         => $row['doctor_name'],
                'start'         => $row['start_date'],
                // FullCalendar end date is exclusive, so add 1 day to include end_date
                'end'           => date('Y-m-d', strtotime($row['end_date'] . ' + 1 day')),
                'color'         => name_to_color((string) $row['doctor_name']),
                'extendedProps' => [
                    'reason' => $row['reason'],
                    'days'   => $row['total_days'],
                ],
            ];
        }
    } catch (Exception $e) {
        $db_error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - ระบบแจ้งลา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://unpkg.com/@popperjs/core@2"></script>
    <script src="https://unpkg.com/tippy.js@6"></script>
    <link rel="stylesheet" href="https://unpkg.com/tippy.js@6/animations/scale.css" />
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f4f7f6; }
        .nav-tabs .nav-link.active { border-bottom: 3px solid #000000; color: #000000; font-weight: bold; }
        .nav-tabs .nav-link { border: #e9ecef #e9ecef; color: #6c757d; }
        #calendar { background: white; padding: 20px; border-radius: 15px; }
        .fc-col-header-cell-cushion { color: #000000 !important; border-color: #84abd1; text-decoration: none !important; }
        .fc-daygrid-day-number { color: #454d53 !important; text-decoration: none !important; padding: 5px !important; }
        .table-dark { background-color: #8db5dd !important; border-color: #2c3e50; }
        .calendar-input {
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-calendar-event" viewBox="0 0 16 16"><path d="M11 6.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5z"/><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            padding-right: 35px;
        }
        .table-responsive::-webkit-scrollbar { width: 6px; }
        .table-responsive::-webkit-scrollbar-track { background: #f1f1f1; }
        .table-responsive::-webkit-scrollbar-thumb { background: #9fa7a2; border-radius: 10px; }
        .leave-table-wrapper { max-height: 520px; overflow: auto; position: relative; }
        .leave-table { width: 100%; min-width: 1000px; table-layout: fixed; }
        .leave-table th, .leave-table td { padding: 12px 16px; vertical-align: middle; }
        .leave-table thead th { position: sticky; top: 0; z-index: 2; white-space: nowrap; }
        .leave-table .leave-date { white-space: nowrap; }
        .leave-table .leave-name, .leave-table .leave-reason { overflow-wrap: anywhere; }
        .leave-table .submitted-time { display: block; margin-top: 4px; color: #6c757d; white-space: nowrap; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center">
                <img src="images/nuhlogo.png" alt="Logo" height="50" class="me-3">
                <div class="d-flex flex-column justify-content-center">
                    <span class="fw-bold text-dark" style="font-size: 1.2rem; line-height: 1.2;">ระบบแจ้งลาคลินิกนอกเวลา (ผู้ดูแลระบบ)</span>
                    <small class="text-muted" style="font-size: 0.75rem;">โรงพยาบาลมหาวิทยาลัยนเรศวร</small>
                </div>
            </a>
            <div class="d-flex align-items-center">
                <div class="me-3 text-end d-none d-md-block">
                    <small class="text-muted d-block">ยินดีต้อนรับ</small>
                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="vr me-3 d-none d-md-block" style="height: 60px;"></div>
                <div class="d-flex flex-column justify-content-center">
                    <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3 mb-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus-fill me-2"></i>เพิ่ม Admin
                    </button>
                    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">เพิ่มผู้ดูแลระบบ (Admin)</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="addUserForm">
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">ชื่อ-นามสกุล</label>
                                            <input type="text" name="full_name" class="form-control" required>
                                        </div>
                                        <input type="hidden" name="role" value="admin">
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                                    <button type="button" class="btn btn-success" id="saveUserBtn">บันทึกข้อมูล</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?')">
                        <i class="bi me-1"></i> ออกจากระบบ
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <?php if ($db_error !== null): ?>
            <div class="alert alert-danger shadow-sm border-0"><strong>พบข้อผิดพลาด:</strong> <?= htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-4 border-0" id="adminTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active px-4" id="table-tab" data-bs-toggle="tab" data-bs-target="#tableView" type="button">
                    <i class="bi bi-table me-2"></i>รายการการลา
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link px-4" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendarView" type="button">
                    <i class="bi bi-calendar3 me-2"></i>ปฏิทินการลา
                </button>
            </li>
        </ul>

        <div class="tab-content" id="adminTabContent">
            <!-- แท็บตารางรายการลา -->
            <div class="tab-pane fade show active" id="tableView" role="tabpanel">
                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <form method="GET" action="admin_dashboard.php" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">รายชื่อแพทย์</label>
                                <select name="filter_doctor" class="form-select">
                                    <option value="">-- แสดงรายชื่อแพทย์ทั้งหมด --</option>
                                    <?php foreach ($doctors as $doc): ?>
                                        <option value="<?= htmlspecialchars($doc['doctor_name'], ENT_QUOTES, 'UTF-8') ?>" <?= ($selected_doctor === $doc['doctor_name']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($doc['doctor_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">จากวันที่</label>
                                <input type="text" name="date_start" id="start_date" class="form-control calendar-input" placeholder="คลิกเพื่อเลือกวันที่..." value="<?= htmlspecialchars($date_start, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">ถึงวันที่</label>
                                <input type="text" name="date_end" id="end_date" class="form-control calendar-input" placeholder="คลิกเพื่อเลือกวันที่..." value="<?= htmlspecialchars($date_end, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="col-md-2">
                                <button type="submit" class="btn btn-outline-primary w-100 shadow-sm mb-2">
                                    <i class="bi bi-search me-2"></i>ค้นหา
                                </button>
                                <a href="admin_dashboard.php" class="btn btn-outline-secondary w-100 shadow-sm">ล้างค่า</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="table-responsive leave-table-wrapper bg-white rounded shadow-sm">
                    <table class="table leave-table table-hover align-middle mb-0">
                        <colgroup>
                            <col style="width: 20%;">
                            <col style="width: 12%;">
                            <col style="width: 12%;">
                            <col style="width: 9%;">
                            <col style="width: 29%;">
                            <col style="width: 18%;">
                        </colgroup>
                        <thead class="table-dark">
                            <tr>
                                <th scope="col" class="ps-4">ชื่อแพทย์</th>
                                <th scope="col">เริ่มลาวันที่</th>
                                <th scope="col">ถึงวันที่</th>
                                <th scope="col" class="text-center">ระยะเวลา</th>
                                <th scope="col">เหตุผล</th>
                                <th scope="col">วันที่และเวลาที่ส่ง</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($results) > 0): ?>
                                <?php foreach ($results as $row):
                                    $is_canceled = ($row['status'] === 'canceled' || $row['status'] === 'ยกเลิกแล้ว');
                                    $row_style   = $is_canceled ? 'style="background-color: #f8f9fa; opacity: 0.6;"' : '';
                                ?>
                                <tr <?= $row_style ?>>
                                    <td class="ps-4 fw-bold leave-name">
                                        <?= htmlspecialchars($row['doctor_name'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($is_canceled): ?>
                                            <span class="badge bg-secondary ms-2" style="font-size: 0.65rem;">ยกเลิกแล้ว</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="leave-date"><?= thai_date_short($row['start_date']) ?></td>
                                    <td class="leave-date"><?= thai_date_short($row['end_date']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border"><?= (int) $row['total_days'] ?> วัน</span>
                                    </td>
                                    <td class="leave-reason">
                                        <small class="<?= $is_canceled ? 'text-decoration-line-through' : 'text-muted' ?>">
                                            <?= htmlspecialchars($row['reason'], ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>
                                    <td class="leave-date">
                                        <?php $submitted_timestamp = !empty($row['created_at']) ? strtotime($row['created_at']) : false; ?>
                                        <?php if ($submitted_timestamp !== false): ?>
                                            <?= thai_date_short($row['created_at']) ?>
                                            <small class="submitted-time"><?= date('H:i:s', $submitted_timestamp) ?> น.</small>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลการแจ้งลา</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- แท็บปฏิทินการลา -->
            <div class="tab-pane fade" id="calendarView" role="tabpanel">
                <div id="calendar" class="shadow-sm"></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>
    <script>
        /**
         * Initialize Flatpickr Thai date filters and auto-submit on date selection or clear.
         */
        function initFilterDatePickers() {
            const ThaiLocale = {
                firstDayOfWeek: 0,
                weekdays: {
                    shorthand: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                    longhand: ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์']
                },
                months: {
                    shorthand: ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'],
                    longhand: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม']
                }
            };

            flatpickr('#start_date, #end_date', {
                locale: ThaiLocale,
                altInput: true,
                altInputClass: 'form-control calendar-input',
                altFormat: 'j F Y',
                dateFormat: 'Y-m-d',
                allowInput: true,
                onChange: function(selectedDates, dateStr, instance) {
                    if (dateStr !== '') {
                        instance.element.closest('form').submit();
                    }
                }
            });

            $('.calendar-input').on('keyup', function() {
                if ($(this).val() === '') {
                    $(this).closest('form').submit();
                }
            });
        }

        /**
         * Escape HTML special characters before rendering strings in Tippy tooltips.
         *
         * @param {string} value Raw text value.
         * @returns {string}
         */
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function(ch) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
            });
        }

        /**
         * Initialize FullCalendar with active leave events and Tippy.js hover tooltips.
         * Re-renders when the Calendar tab is shown so layout dimensions calculate properly.
         */
        function initLeaveCalendar() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'th',
                aspectRatio: 1.5,
                contentHeight: 550,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,dayGridWeek'
                },
                events: <?= json_encode($events) ?>,
                eventDidMount: function(info) {
                    const title  = escapeHtml(info.event.title);
                    const days   = escapeHtml(info.event.extendedProps.days);
                    const reason = escapeHtml(info.event.extendedProps.reason);
                    tippy(info.el, {
                        content: `<strong>${title}</strong><br>ระยะเวลา: ${days} วัน<br>เหตุผล: ${reason}`,
                        allowHTML: true,
                        theme: 'light-border',
                        animation: 'scale'
                    });
                }
            });

            document.getElementById('calendar-tab').addEventListener('shown.bs.tab', function() {
                calendar.render();
            });
        }

        /**
         * Bind the Add Admin modal save button to submit via AJAX to `add_admin_action.php`.
         */
        function bindAddAdminForm() {
            $('#saveUserBtn').on('click', function() {
                const formData = $('#addUserForm').serialize();

                $.ajax({
                    url: 'add_admin_action.php',
                    type: 'POST',
                    data: formData,
                    success: function(res) {
                        if (res.trim() === 'success') {
                            Swal.fire('สำเร็จ!', 'เพิ่ม Admin ใหม่แล้ว', 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', res, 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'ไม่สามารถเชื่อมต่อไฟล์บันทึกได้', 'error');
                    }
                });
            });
        }

        $(document).ready(function() {
            initFilterDatePickers();
            bindAddAdminForm();
        });

        document.addEventListener('DOMContentLoaded', initLeaveCalendar);
    </script>
</body>
</html>
