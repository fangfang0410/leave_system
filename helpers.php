<?php
/**
 * Shared formatting, UI, and email notification helpers for the Leave System.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Format a date string into full Thai Buddhist Era format (e.g. "18 พฤษภาคม 2569").
 *
 * @param string|null $dateStr Date string parseable by strtotime().
 * @return string
 */
function thai_date_full(?string $dateStr): string
{
    if (empty($dateStr)) {
        return '-';
    }

    $months = [
        '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม',
        '04' => 'เมษายน', '05' => 'พฤษภาคม',  '06' => 'มิถุนายน',
        '07' => 'กรกฎาคม', '08' => 'สิงหาคม',  '09' => 'กันยายน',
        '10' => 'ตุลาคม',  '11' => 'พฤศจิกายน', '12' => 'ธันวาคม',
    ];

    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return '-';
    }

    $day   = date('d', $timestamp);
    $month = date('m', $timestamp);
    $year  = (int) date('Y', $timestamp) + 543;

    return "$day " . ($months[$month] ?? $month) . " $year";
}

/**
 * Format a date string into abbreviated Thai Buddhist Era format (e.g. "18 พ.ค. 2569").
 *
 * @param string|null $dateStr Date string parseable by strtotime().
 * @return string
 */
function thai_date_short(?string $dateStr): string
{
    if (empty($dateStr) || $dateStr === '0000-00-00') {
        return '-';
    }

    $months = [
        '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.',
        '04' => 'เม.ย.', '05' => 'พ.ค.', '06' => 'มิ.ย.',
        '07' => 'ก.ค.', '08' => 'ส.ค.', '09' => 'ก.ย.',
        '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.',
    ];

    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return $dateStr;
    }

    $day   = date('j', $timestamp);
    $month = date('m', $timestamp);
    $year  = (int) date('Y', $timestamp) + 543;

    return "$day " . ($months[$month] ?? $month) . " $year";
}

/**
 * Generate a deterministic hex color from a doctor's name for calendar display.
 *
 * @param string $name Doctor name.
 * @return string Hex color code (e.g. "#a1b2c3").
 */
function name_to_color(string $name): string
{
    return '#' . substr(md5($name), 0, 6);
}

/**
 * Send a formatted HTML email notification for leave submission or cancellation.
 *
 * @param array{
 *     is_cancel?: bool,
 *     subject: string,
 *     from_name?: string,
 *     doctor_name: string,
 *     leave_type: string,
 *     start_date: string,
 *     end_date: string,
 *     total_days: int|string,
 *     username?: string
 * } $payload Notification fields.
 * @throws \PHPMailer\PHPMailer\Exception When SMTP delivery fails.
 */
function send_leave_email(array $payload): void
{
    $mailConfig = app_config('mail');
    $isCancel   = !empty($payload['is_cancel']);

    $startThai  = thai_date_full($payload['start_date'] ?? '');
    $endThai    = thai_date_full($payload['end_date'] ?? '');
    $doctorName = htmlspecialchars((string) ($payload['doctor_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $leaveType  = htmlspecialchars((string) ($payload['leave_type'] ?? ''), ENT_QUOTES, 'UTF-8');
    $totalDays  = htmlspecialchars((string) ($payload['total_days'] ?? 0), ENT_QUOTES, 'UTF-8');
    $username   = htmlspecialchars((string) ($payload['username'] ?? ''), ENT_QUOTES, 'UTF-8');

    $bannerHtml = $isCancel
        ? "<div style='background-color: #ff4d4d; color: white; padding: 15px; text-align: center;'>
               <h2 style='margin:0;'>🚫 ขอยกเลิกการแจ้งลา</h2>
           </div>"
        : '';

    $headingHtml = $isCancel
        ? "<p>รายการแจ้งลานี้ได้รับการ <strong>ยกเลิก</strong> โดยผู้ใช้งาน</p>"
        : "<h3 style='color: #00a896; border-left: 5px solid #00a896; padding-left: 15px; margin-bottom: 25px;'>📋 รายละเอียดการแจ้งลา</h3>";

    $extraFooterHtml = $isCancel
        ? "<p style='margin-top:20px; color:red;'>*สถานะในระบบ: ยกเลิกแล้ว</p>"
        : "<div style='margin-top: 20px; padding: 10px; background-color: #fcfcfc; border-top: 1px solid #eee; font-size: 13px; color: #777;'>
               <strong>Username ผู้แจ้ง:</strong> $username
           </div>";

    $body = "
        <div style='font-family: \"Sarabun\", sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 20px auto; border: 1px solid #eee; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1);'>
            <div style='background-color: #f8f9fa; padding: 25px; text-align: center; border-bottom: 4px solid #00a896;'>
                <img src='https://upload.wikimedia.org/wikipedia/th/thumb/5/59/Logo-nuh.svg/1280px-Logo-nuh.svg.png' style='width: 80px; height: auto; margin-bottom: 10px;' width='80'>
                <h2 style='margin: 0; color: #004d40; font-size: 22px;'>โรงพยาบาลมหาวิทยาลัยนเรศวร</h2>
            </div>
            $bannerHtml
            <div style='padding: 30px; background-color: #ffffff;'>
                $headingHtml
                <table style='width: 100%; border-collapse: collapse;'>
                    <tr><td style='padding: 8px 0; font-weight: bold; width: 150px; color: #555;'>ชื่อแพทย์:</td><td>$doctorName</td></tr>
                    <tr><td style='padding: 8px 0; font-weight: bold; color: #555;'>ประเภทการลา:</td><td>$leaveType</td></tr>
                    <tr><td style='padding: 8px 0; font-weight: bold; color: #555;'>ช่วงวันที่:</td><td>$startThai ถึง $endThai</td></tr>
                    <tr><td style='padding: 8px 0; font-weight: bold; color: #555;'>ระยะเวลา:</td><td>$totalDays วัน</td></tr>
                </table>
                $extraFooterHtml
            </div>
            <div style='background-color: #9abe9e; color: #000000; padding: 25px; text-align: center; font-size: 13px; display: block;'>
                <p style='margin: 0 0 8px; font-size: 15px; font-weight: bold;'>โรงพยาบาลมหาวิทยาลัยนเรศวร</p>
                <p style='margin: 0;'>99 หมู่ 9 ต.ท่าโพธิ์ อ.เมือง จ.พิษณุโลก 65000</p>
                <p style='margin: 8px 0 0;'>📞 โทรศัพท์: 0 5596 5666 | 🌐 https://med.nu.ac.th/home/index.php</p>
                <div style='margin: 15px auto; width: 80%; border-top: 1px solid rgba(0,0,0,0.1);'></div>
                <p style='margin: 0; font-size: 11px; opacity: 0.8;'>อีเมลฉบับนี้ส่งโดยระบบอัตโนมัติ กรุณาอย่าตอบกลับ</p>
            </div>
        </div>";

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $mailConfig['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $mailConfig['username'];
    $mail->Password   = $mailConfig['password'];
    $mail->SMTPSecure = ($mailConfig['encryption'] ?? 'tls') === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) ($mailConfig['port'] ?? 587);
    $mail->CharSet    = 'UTF-8';

    $fromName = $payload['from_name'] ?? ($mailConfig['from_name'] ?? 'ระบบแจ้งลาคลินิกนอกเวลา');
    $mail->setFrom($mailConfig['from_email'], $fromName);
    $mail->addAddress($mailConfig['to_email'], $mailConfig['to_name'] ?? '');

    $mail->isHTML(true);
    $mail->Subject = $payload['subject'];
    $mail->Body    = $body;
    $mail->send();
}
