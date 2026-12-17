# ระบบแจ้งลาคลินิกนอกเวลา (After-Hours Clinic Leave System)

ระบบแจ้งลาคลินิกนอกเวลาสำหรับแพทย์ โรงพยาบาลมหาวิทยาลัยนเรศวร รองรับการเข้าสู่ระบบผ่าน **Med SSO**, การยื่นใบลาพร้อมตรวจสอบเงื่อนไขแจ้งลาล่วงหน้า, การยกเลิกใบลา, การส่งอีเมลแจ้งเตือนอัตโนมัติ และหน้าแดชบอร์ดสำหรับผู้ดูแลระบบ (ตารางข้อมูล + ปฏิทินการลา)

---

## ความสามารถหลัก (Key Features)

- **ยืนยันตัวตนผ่าน Med SSO (`login.php`, `callback.php`, `logout.php`)**
  - เข้าสู่ระบบด้วย Med SSO และตรวจสอบสิทธิ์กับ API ของคณะแพทยศาสตร์ พร้อมดึงชื่อ-นามสกุลภาษาไทยมาแสดงอัตโนมัติ
  - แยกสิทธิ์ผู้ใช้งาน (`doctor` / `admin`) ตามข้อมูลในตาราง `leave_requests_users` และการตั้งค่าในระบบ
- **หน้าแจ้งลาสำหรับแพทย์ (`index.php`, `fetch_history.php`)**
  - เลือกช่วงวันที่ลาด้วยปฏิทินภาษาไทย (Flatpickr) และคำนวณจำนวนวันลาอัตโนมัติ
  - ตรวจสอบเงื่อนไขการแจ้งลาล่วงหน้าอย่างน้อย 7 วัน (`process_leave.php`)
  - แสดงประวัติรายการลาล่าสุด (10 รายการ) พร้อมปุ่มยกเลิกใบลา (`cancel_leave.php`)
- **แจ้งเตือนทางอีเมลอัตโนมัติ (`helpers.php` + `phpmailer/`)**
  - ส่งอีเมลรูปแบบ HTML ผ่าน SMTP เมื่อมีการแจ้งลาใหม่หรือขอยกเลิกใบลา
- **แดชบอร์ดผู้ดูแลระบบ (`admin_dashboard.php`, `add_admin_action.php`)**
  - กรองรายการลาตามชื่อแพทย์และช่วงวันที่ลาคาบเกี่ยว
  - แสดงปฏิทินการลารายเดือน/รายสัปดาห์ด้วย FullCalendar พร้อม Tooltip รายละเอียดการลา (Tippy.js)
  - เพิ่มบัญชีผู้ดูแลระบบ (Admin) ผ่านหน้า Modal

---

## เทคโนโลยีที่ใช้ (Tech Stack)

- **Backend:** PHP (PDO `sqlsrv`, `curl`)
- **Database:** Microsoft SQL Server
- **Email:** PHPMailer (SMTP)
- **Frontend:** Bootstrap 5.3, jQuery 3.6, Flatpickr, SweetAlert2, FullCalendar 6, Tippy.js

---

## โครงสร้างโปรเจกต์ (Project Structure)

```text
├── config.example.php      # ไฟล์ตัวอย่างการตั้งค่า (Template สำหรับสร้าง config.local.php)
├── config.php              # ตัวโหลดค่าตั้งต้นระบบและจัดการ Session
├── db_config.php           # ตัวจัดการเชื่อมต่อฐานข้อมูล SQL Server (PDO)
├── helpers.php             # ฟังก์ชันช่วยจัดรูปแบบวันที่ สีปฏิทิน และส่งอีเมลแจ้งเตือน
├── login.php               # หน้าเริ่มต้นส่งคำขอเข้าสู่ระบบ Med SSO
├── callback.php            # รับ Token จาก Med SSO, ตรวจสอบสิทธิ์ และสร้าง Session
├── logout.php              # ล้าง Session และออกจากระบบ
├── index.php               # หน้าแจ้งลาและดูประวัติการลาสำหรับแพทย์
├── fetch_history.php       # ดึงตารางประวัติการลาล่าสุดของผู้ใช้งาน
├── process_leave.php       # บันทึกข้อมูลใบลาและส่งอีเมลแจ้งเตือน
├── cancel_leave.php        # อัปเดตสถานะยกเลิกใบลาและส่งอีเมลแจ้งยกเลิก
├── admin_dashboard.php     # แดชบอร์ดผู้ดูแลระบบ (ตารางรายการลา, ปฏิทิน, เพิ่ม Admin)
├── add_admin_action.php    # บันทึกเพิ่มผู้ดูแลระบบลงฐานข้อมูล
├── certs/cacert.pem        # CA Bundle สำหรับตรวจสอบ SSL เมื่อเรียก API ของ Med SSO
├── images/nuhlogo.png      # โลโก้โรงพยาบาลมหาวิทยาลัยนเรศวร
└── phpmailer/              # ไลบรารี PHPMailer สำหรับส่งอีเมล SMTP
```

---

## โครงสร้างตารางฐานข้อมูล (Database Schema Reference)

ระบบใช้งานตารางหลักใน Microsoft SQL Server ดังนี้:

1. **`leave_requests`** — เก็บข้อมูลการแจ้งลา (`id`, `doctor_name`, `start_date`, `end_date`, `leave_type`, `reason`, `username`, `total_days`, `status`, `created_at`)
2. **`leave_requests_users`** — เก็บสิทธิ์ผู้ใช้งานระบบ (`username`, `full_name`, `role`)

ตัวอย่าง SQL สำหรับสร้างตารางเบื้องต้น:

```sql
CREATE TABLE leave_requests (
    id INT IDENTITY(1,1) PRIMARY KEY,
    doctor_name NVARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    leave_type NVARCHAR(100) NULL,
    reason NVARCHAR(MAX) NULL,
    username NVARCHAR(100) NOT NULL,
    total_days INT NOT NULL,
    status NVARCHAR(50) NOT NULL DEFAULT N'ส่งแล้ว',
    created_at DATETIME NOT NULL DEFAULT GETDATE()
);

CREATE TABLE leave_requests_users (
    id INT IDENTITY(1,1) PRIMARY KEY,
    username NVARCHAR(100) NOT NULL UNIQUE,
    full_name NVARCHAR(255) NULL,
    role NVARCHAR(50) NOT NULL DEFAULT 'admin'
);
```

---

## การติดตั้งและตั้งค่า (Setup)

1. **Clone โปรเจกต์** ไปยัง Web Server ที่ติดตั้ง PHP (แนะนำ PHP 8.x) พร้อมเปิดใช้งาน Extension `pdo_sqlsrv`, `curl`, `openssl` และ `mbstring`
2. **สร้างไฟล์ตั้งค่าส่วนตัว** โดยคัดลอก `config.example.php` เป็น `config.local.php`
   ```bash
   cp config.example.php config.local.php
   ```
3. **แก้ไขค่าใน `config.local.php`** ให้ตรงกับสภาพแวดล้อมจริง:
   - `app`: `session_cookie_path` และ `admin_usernames`
   - `db`: `host`, `database`, `username`, `password` ของ SQL Server
   - `sso`: `client_id`, `redirect_uri`, `login_url`, `api_url` ของ Med SSO
   - `mail`: ข้อมูล SMTP (`host`, `port`, `username`, `password`, `from_email`, `to_email`)

> **หมายเหตุความปลอดภัย:** ไฟล์ `config.local.php` ถูกกำหนดไว้ใน `.gitignore` แล้ว ห้าม commit ไฟล์ที่มีรหัสผ่านหรือ Token ขึ้น GitHub
