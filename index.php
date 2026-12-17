<?php
/**
 * Doctor Leave Request Portal.
 * Provides the leave submission form (with Flatpickr date selection and 7-day validation)
 * and displays the user's submitted leave history with cancellation support.
 */

require_once __DIR__ . '/config.php';

start_app_session();

// ถ้าไม่ได้ Login ให้เด้งไปหน้า Login
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// อนุญาตให้ทั้ง doctor, admin หรือ username ที่กำหนดใน config เข้าใช้งานหน้านี้ได้
if (
    ($_SESSION['role'] ?? '') !== 'doctor' &&
    ($_SESSION['role'] ?? '') !== 'admin' &&
    !is_configured_admin((string) $_SESSION['username'])
) {
    echo 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้...';
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบแจ้งลาคลินิกนอกเวลา</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #ffffff; color: #333; }
        .card { border: none; border-radius: 15px; overflow: hidden; }
        .card-header { font-weight: 600; padding: 15px 20px; border-bottom: none; }
        .bg-medical { background-color: #246e32 !important; color: white; }
        .bg-history { background-color: #2f3e46 !important; color: white; }
        .btn-submit { background-color: #4b9959; color: white; font-weight: 600; padding: 12px; border-radius: 10px; transition: 0.3s; border: none; }
        .btn-submit:hover { background-color: #7ec08a; transform: translateY(-2px); color: white; }
        .table { background: white; border-radius: 10px; }
        .table thead { background-color: #f8f9fa; }
        .status-badge { background-color: #e1f5fe; color: #0288d1; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        #display_days { font-size: 1rem; font-weight: 700; color: #00a896; }
        .main-logo { height: 75px; margin-bottom: 5px; }
        .calendar-input {
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%23666" viewBox="0 0 16 16"><path d="M11 6.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5z"/><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/></svg>') !important;
            background-repeat: no-repeat !important;
            background-position: right 12px center !important;
            background-size: 18px !important;
            padding-right: 40px !important;
            cursor: pointer;
        }
    </style>
</head>
<body class="bg-white">

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center">
                <img src="images/nuhlogo.png" alt="Logo" height="50" class="me-3">
                <div class="d-flex flex-column justify-content-center">
                    <span class="fw-bold text-dark" style="font-size: 1.2rem; line-height: 1.2;">ระบบแจ้งลาคลินิกนอกเวลา</span>
                    <small class="text-muted" style="font-size: 0.75rem;">โรงพยาบาลมหาวิทยาลัยนเรศวร</small>
                </div>
            </a>
            <div class="d-flex align-items-center">
                <div class="me-3 text-end d-none d-md-block">
                    <small class="text-muted d-block">ยินดีต้อนรับ</small>
                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="vr me-3 d-none d-md-block" style="height: 30px;"></div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?')">
                    <i class="bi me-1"></i> ออกจากระบบ
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row g-4">
            <!-- ฝั่งเขียนใบลา -->
            <div class="col-lg-5">
                <div class="card shadow border-0">
                    <div class="card-header bg-medical">
                        <i class="bi bi-pencil-square me-2"></i> เขียนใบแจ้งลา
                    </div>
                    <div class="card-body p-4">
                        <form id="leaveForm">
                            <div class="mb-3">
                                <label class="form-label fw-bold">ชื่อ-นามสกุล</label>
                                <input type="text"
                                       class="form-control bg-light"
                                       id="doctor_name"
                                       name="doctor_name"
                                       value="<?php echo htmlspecialchars($_SESSION['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                       readonly>
                            </div>

                            <div class="row g-2">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">เริ่มลาวันที่</label>
                                    <input type="text" name="start_date" id="start_date" class="form-control calendar-input" placeholder="คลิกเพื่อเลือกวันที่..." required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">ถึงวันที่</label>
                                    <input type="text" name="end_date" id="end_date" class="form-control calendar-input" placeholder="คลิกเพื่อเลือกวันที่..." required>
                                </div>
                            </div>

                            <div>
                                <label class="form-label text-danger d-block text-center" style="font-size: 14px;">
                                    *** กรุณาแจ้งลาล่วงหน้าอย่างน้อย 7 วัน ถ้าน้อยกว่า 7 วันกรุณาโทรแจ้ง ***
                                </label>
                            </div>

                            <div class="text-center my-3 p-3 bg-light rounded-3">
                                <span class="d-block text-muted small">รวมระยะเวลา</span>
                                <span id="display_days">0</span> <span class="fw-bold">วัน</span>
                                <input type="hidden" name="total_days" id="total_days">
                            </div>

                            <div class="col-12 mb-3">
                                <label for="reason" class="form-label fw-bold text-secondary">
                                    <i class="bi bi-pencil-square me-1"></i> หมายเหตุการลา
                                </label>
                                <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                            </div>

                            <button type="submit" class="btn btn-submit w-100 shadow-sm">ยืนยันการลา</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ฝั่งประวัติ (Sent Box) -->
            <div class="col-lg-7">
                <div class="card shadow border-0">
                    <div class="card-header bg-history text-white py-3">
                        <i class="bi bi-clock-history me-2"></i> รายการที่ส่งแจ้งลาแล้ว
                    </div>
                    <div class="card-body p-0">
                        <div id="historyTable" class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                            <?php include 'fetch_history.php'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>
    <script>
        /**
         * Calculate inclusive day count between `#start_date` and `#end_date`
         * and sync the result into `#display_days` and `#total_days`.
         */
        function calculateDays() {
            const startVal = document.getElementById('start_date').value;
            const endVal   = document.getElementById('end_date').value;

            if (!startVal || !endVal) {
                return;
            }

            const start = new Date(startVal);
            const end   = new Date(endVal);

            if (!isNaN(start) && !isNaN(end) && end >= start) {
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                $('#display_days').text(diffDays);
                $('#total_days').val(diffDays);
            } else {
                $('#display_days').text(0);
                $('#total_days').val(0);
            }
        }

        /**
         * Prompt the user for confirmation and send an AJAX request to cancel
         * a submitted leave record via `cancel_leave.php`.
         *
         * @param {number} id Leave request primary key.
         */
        function cancelLeave(id) {
            Swal.fire({
                title: 'ยืนยันการยกเลิก?',
                text: 'เมื่อยืนยันแล้ว ระบบจะส่งอีเมลแจ้งยกเลิกทันที',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                Swal.fire({
                    title: 'กำลังดำเนินการ...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: 'cancel_leave.php',
                    type: 'POST',
                    data: { id: id },
                    success: function(response) {
                        if (response.includes('success')) {
                            Swal.fire('เรียบร้อย!', 'ยกเลิกรายการแจ้งลาแล้ว', 'success')
                                .then(() => { location.reload(); });
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', response, 'error');
                        }
                    }
                });
            });
        }

        $(document).ready(function() {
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

            // Initialize Flatpickr date pickers (enforce minimum advance notice)
            flatpickr('#start_date, #end_date', {
                locale: ThaiLocale,
                altInput: true,
                altInputClass: 'form-control calendar-input',
                altFormat: 'j F Y',
                dateFormat: 'Y-m-d',
                minDate: new Date().fp_incr(8),
                allowInput: true,
                onChange: function() {
                    calculateDays();
                }
            });

            $('#start_date, #end_date').on('change', calculateDays);

            // Handle leave request submission with SweetAlert2 confirmation and AJAX POST
            $('#leaveForm').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                $('#total_days').val($('#display_days').text());

                Swal.fire({
                    title: 'ยืนยันการส่งใบลา?',
                    text: 'ระบบจะบันทึกข้อมูลและส่งอีเมลแจ้งเตือนทันที',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#00a838',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'ตกลง',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    Swal.fire({
                        title: 'กรุณารอสักครู่...',
                        text: 'ระบบกำลังทำการบันทึกข้อมูลและส่งอีเมลแจ้งเตือน',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    const btn = form.find('button[type="submit"]');
                    btn.prop('disabled', true).text('กำลังส่งข้อมูล...');

                    $.ajax({
                        url: 'process_leave.php',
                        type: 'POST',
                        data: form.serialize(),
                        success: function(response) {
                            if (response.trim() === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'บันทึกสำเร็จ!',
                                    text: 'ส่งข้อมูลและอีเมลเรียบร้อยแล้ว',
                                    confirmButtonColor: '#00a896'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', response, 'error');
                                btn.prop('disabled', false).text('ยืนยันการลา');
                            }
                        },
                        error: function() {
                            Swal.fire('Error', 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', 'error');
                            btn.prop('disabled', false).text('ยืนยันการลา');
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>
