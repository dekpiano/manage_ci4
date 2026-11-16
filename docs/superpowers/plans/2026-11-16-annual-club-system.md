# ระบบกิจกรรมชุมนุมแบบเรียนตลอดทั้งปีการศึกษา (Annual Club System) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** ปรับปรุงระบบกิจกรรมพัฒนาผู้เรียน (ชุมนุม) ทั้งใน `academic2025` และ `teacher2025` ให้เป็นการเลือกชุมนุมปีการศึกษาละ 1 ครั้ง โดยนักเรียนและชุมนุมคงอยู่ตลอดทั้งปีการศึกษา แต่ยังคงแยกการเช็คชื่อบันทึกเวลาเรียนและประเมินผลเป็นรายเทอม (เทอม 1 และ เทอม 2)

**Architecture:** 
- ปรับโครงสร้าง Query ให้ `tb_clubs` และ `tb_club_members` ผูกกับปีการศึกษา (`club_year`) เป็นหลัก
- ใน `academic2025`: ปรับ Dashboard, การแสดงผลตารางชุมนุม, การลงทะเบียนนักเรียน, และการ Export รายชื่อ ให้มองชุมนุมเป็นของทั้งปีการศึกษา
- ใน `teacher2025`: ปรับ `ClubModel::getClubsByTeacher` ให้ครูที่ปรึกษามองเห็นชุมนุมเดิมในทุกภาคเรียนของปีการศึกษานั้น ขณะที่ระบบบันทึกเวลาเรียน (`tb_club_settings_schedule`) ยังคงแยกตามภาคเรียน (`tcs_academic_trem`)

**Tech Stack:** CodeIgniter 4 (PHP 8.2+), MySQL / MariaDB, Bootstrap 5 / Sneat Template, jQuery & DataTables

**Spec:** `C:\Users\dekpi\.gemini\antigravity\brain\d1e7de57-8081-48cd-90fe-37eece830552\annual-club-system-design.md`

## Global Constraints
- โทนสีหลักของ UI ต้องเป็น `#15a362` เสมอ
- การแสดงผลปีต้องเป็น พ.ศ. เสมอ
- ห้ามทำให้ประวัติข้อมูลชุมนุมและผลการเรียนในอดีตเสียหาย
- ห้ามดัดแปลง layout หรือ CSS ที่อยู่นอกเหนือขอบเขตงาน

---

## Tasks

### Task 1: ปรับปรุง `teacher2025` ให้ดึงชุมนุมและสมาชิกตลอดทั้งปีการศึกษา
**Files:**
- Modify: `d:\SkjSystem\teacher2025\app\Models\ClubModel.php`
- Modify: `d:\SkjSystem\teacher2025\app\Controllers\ClubController.php`

- [x] **Step 1:** ตรวจสอบโค้ด `getClubsByTeacher` ใน `ClubModel.php` ปรับเงื่อนไขให้ดึงชุมนุมตาม `club_year` ของปีการศึกษาปัจจุบัน โดยไม่ตัดชุมนุมทิ้งเมื่อเปลี่ยนเป็นเทอม 2
- [x] **Step 2:** ใน `ClubController.php` ตรวจสอบเมธอด `index()` และเมธอดที่เกี่ยวข้องกับการจัดการชุมนุม (`manage`, `schedule`, `record_attendance`) ให้ส่ง context ปีและเทอมอย่างถูกต้อง
- [x] **Step 3:** ทดสอบ Logic การดึงข้อมูลชุมนุมในเทอม 2 ว่าครูยังเห็นชุมนุมและสมาชิกเดิมครบถ้วน

---

### Task 2: ปรับปรุง Backend `academic2025` (`ConAdminDevelopStudents.php`)
**Files:**
- Modify: `d:\SkjSystem\academic2025\app\Controllers\Admin\Academic\ConAdminDevelopStudents.php`

- [x] **Step 1:** ปรับส่วน Dashboard Statistics (`TotalClubs`, `TotalStudent`, `TotalTeacher`, `ClubPopula`) ให้กรองตาม `club_year`
- [x] **Step 2:** ปรับเมธอด `ClubsAllDatatable` ให้แสดงรายการชุมนุมประจำปีการศึกษา โดยรองรับการแสดงผลทั้งปี
- [x] **Step 3:** ปรับเมธอด `ClubsAdd` และ `ClubsUpdate` ในส่วนการตรวจสอบ Validation และค่า `club_trem` ให้รองรับการเป็นชุมนุมตลอดทั้งปี ('ALL' หรือ '1')
- [x] **Step 4:** ปรับเมธอดการลงทะเบียนนักเรียน (`AdminClubsStudentRegistration`, `GetStudentsByClassAndRoom`) และการส่งออกข้อมูล (`PrintClubMember`, `ExportExcelClubMember`) ให้ค้นหาสมาชิกตามปีการศึกษา

---

### Task 3: ปรับปรุง View และ Form ใน `academic2025`
**Files:**
- Modify: `d:\SkjSystem\academic2025\app\Views\admin\Academic\AdminDevelopStudents\Clubs\AdminClubsAll.php`
- Modify: `d:\SkjSystem\academic2025\app\Views\admin\Academic\AdminDevelopStudents\_modalClubsSetting.php`
- Modify: `d:\SkjSystem\academic2025\app\Views\admin\Academic\AdminDevelopStudents\Clubs\AdminClubsMain.php`

- [x] **Step 1:** ใน Modal สร้าง/แก้ไขชุมนุม (`AdminClubsAll.php` / `_modalClubsSetting.php`): ปรับช่องภาคเรียนให้ระบุชัดเจนว่าเป็น "ตลอดทั้งปีการศึกษา" (หรือซ่อน/ตั้งค่า default อัตโนมัติ)
- [x] **Step 2:** ในหน้าตารางรายชื่อชุมนุมและหน้าหลัก: เพิ่ม Badge แสดงสถานะ "ตลอดทั้งปีการศึกษา" ให้ผู้ใช้งานเข้าใจชัดเจน
- [x] **Step 3:** ตรวจสอบความสอดคล้องของ UI ตามมาตรฐาน Sneat และโทนสี `#15a362`

---

### Task 4: การตรวจสอบและทดสอบระบบครบวงจร (Verification & E2E Flow)
**Files:**
- Test scripts / Verification in both `academic2025` and `teacher2025`

- [x] **Step 1:** ตรวจสอบการเพิ่มและแก้ไขข้อมูลชุมนุมในฝั่ง Admin
- [x] **Step 2:** ตรวจสอบการตรวจสอบรายชื่อสมาชิกชุมนุมในเทอม 1 และการจำลองสลับเทอมเป็นเทอม 2
- [x] **Step 3:** ตรวจสอบฝั่งครูใน `teacher2025` ว่าสามารถเปิดชุมนุมเดิมในเทอม 2 และสร้างปฏิทินเช็คชื่อของเทอม 2 ได้โดยสมาชิกไม่หาย

---

### Task 5: ปรับปรุงระบบฝั่งนักเรียน (`student2025`)
**Files:**
- Modify: `d:\SkjSystem\student2025\app\Models\ModelClub.php`
- Modify: `d:\SkjSystem\student2025\app\Views\Club\ClubIndex.php`
- Modify: `d:\SkjSystem\student2025\app\Views\Club\ClubView.php`

- [x] **Step 1:** ปรับปรุง `getStudentClub` และ `getAvailableClubs` ให้ยึด `club_year` เพื่อให้นักเรียนเห็นชุมนุมเดิมต่อเนื่องในเทอม 2
- [x] **Step 2:** ปรับปรุง `getChangeCount` สำหรับการนับสิทธิ์การเปลี่ยนย้ายชุมนุมประจำปีการศึกษา
- [x] **Step 3:** ปรับปรุงหน้าแสดงผลชุมนุมของนักเรียน (`ClubIndex.php`, `ClubView.php`) ให้แสดงข้อความว่า "ชุมนุมตลอดทั้งปีการศึกษา"
