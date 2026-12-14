<?= $this->extend('admin/layout/main') ?>
<?= $this->section('content') ?>
<?php
$thaiDateTime = static function (?string $value): string {
    if (!$value || str_starts_with($value, '0000-00-00')) {
        return 'ไม่มีข้อมูลวันบันทึก';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$date || (is_array($dateErrors) && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
        return 'ไม่มีข้อมูลวันบันทึก';
    }
    $months = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    return $date->format('j') . ' ' . $months[(int) $date->format('n')]
        . ' ' . ((int) $date->format('Y') + 543) . ' เวลา ' . $date->format('H:i') . ' น.';
};
?>
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold">ตรวจสอบเกรดล่าสุด</h4>
    <p>สำหรับ Superadmin • ดูข้อมูลอย่างเดียว</p>
    <div class="card mb-4"><div class="card-body">
        <form method="get" action="<?= base_url('Admin/Acade/GradeHistory') ?>" class="row g-2">
            <div class="col-md-8"><label for="student-search" class="form-label">ค้นหาด้วยรหัส ชื่อ หรือนามสกุลนักเรียน</label>
                <input id="student-search" class="form-control" name="q" value="<?= esc($query) ?>" required></div>
            <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary" type="submit">ค้นหา</button></div>
        </form>
        <?php if ($query !== ''): ?>
            <div class="table-responsive mt-3">
                <table id="student-results" class="table table-striped w-100">
                    <thead><tr><th>รหัสนักเรียน</th><th>ชื่อ-นามสกุล</th><th>ชั้นเรียนปัจจุบัน</th><th>ดูผลการเรียน</th></tr></thead>
                    <tbody><?php foreach ($students as $item): ?><tr>
                        <td><?= esc($item->StudentCode) ?></td>
                        <td><?= esc($item->StudentPrefix . $item->StudentFirstName . ' ' . $item->StudentLastName) ?></td>
                        <td><?= esc($item->StudentClass) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= base_url('Admin/Acade/GradeHistory') ?>?student=<?= urlencode($item->StudentID) ?>">ดูผลการเรียน</a></td>
                    </tr><?php endforeach ?></tbody>
                </table>
            </div>
        <?php endif ?>
    </div></div>
    <?php if ($student): ?>
    <div class="card mb-4"><div class="card-body">
        <h5><?= esc($student->StudentPrefix . $student->StudentFirstName . ' ' . $student->StudentLastName) ?></h5>
        <p>รหัส <?= esc($student->StudentCode) ?> • ชั้นเรียนปัจจุบัน <?= esc($student->StudentClass) ?></p>
        <div class="table-responsive"><table id="grade-results" class="table table-striped w-100">
            <thead><tr><th>ภาคเรียน/ปีการศึกษา</th><th>รหัสวิชา</th><th>รายวิชา</th><th>เกรดสุดท้าย</th><th>บันทึก/แก้ไขล่าสุด</th><th>ผู้บันทึก/แก้ไขล่าสุด</th></tr></thead>
            <tbody><?php foreach ($grades as $grade): ?><tr>
                <td><?= esc($grade->RegisterYear) ?></td><td><?= esc($grade->SubjectCode ?? '-') ?></td>
                <td><?= esc($grade->SubjectName ?? 'ไม่พบรายวิชา') ?></td><td><?= esc($grade->Grade) ?></td>
                <td data-order="<?= esc($grade->Grade_UpdateTime ?: '') ?>"><?= esc($thaiDateTime($grade->Grade_UpdateTime)) ?></td>
                <td><?= esc($grade->pers_firstname ? $grade->pers_prefix . $grade->pers_firstname . ' ' . $grade->pers_lastname : ($grade->Grade_UserUpdate ?: $grade->TeacherID ?: 'ไม่ทราบผู้บันทึก')) ?></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
    </div></div>
    <div class="card"><div class="card-body">
        <h5>ประวัติการเปลี่ยนเกรด</h5>
        <p class="text-muted">แสดงเฉพาะการเปลี่ยนเกรดที่เกิดขึ้นหลังเริ่มบันทึกประวัติ ไม่ใช่ประวัติย้อนหลังทั้งหมด</p>
        <div class="table-responsive"><table id="grade-history" class="table table-striped w-100">
            <thead><tr><th>วันและเวลา</th><th>ภาคเรียน</th><th>รหัสวิชา</th><th>รายวิชา</th><th>เกรดเดิม</th><th>เกรดใหม่</th><th>ผู้แก้ไข</th></tr></thead>
            <tbody><?php foreach ($history as $event): ?><tr>
                <td data-order="<?= esc($event->changed_at) ?>"><?= esc($thaiDateTime($event->changed_at)) ?></td>
                <td><?= esc($event->register_year) ?></td>
                <td><?= esc($event->SubjectCode ?? '-') ?></td>
                <td><?= esc($event->SubjectName ?? 'ไม่พบรายวิชา') ?></td>
                <td><?= esc($event->old_grade) ?></td>
                <td><?= esc($event->new_grade) ?></td>
                <td><?= esc($event->pers_firstname ? $event->pers_prefix . $event->pers_firstname . ' ' . $event->pers_lastname : $event->actor_id) ?></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
    </div></div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(function () {
    if (!$.fn.DataTable) return;
    const language = {
        search: 'ค้นหาในตาราง:',
        lengthMenu: 'แสดง _MENU_ รายการ',
        info: 'แสดง _START_–_END_ จาก _TOTAL_ รายการ',
        infoEmpty: 'ไม่มีรายการ',
        zeroRecords: 'ไม่พบข้อมูลที่ค้นหา',
        emptyTable: 'ไม่มีข้อมูล',
        paginate: { first: 'หน้าแรก', previous: 'ก่อนหน้า', next: 'ถัดไป', last: 'หน้าสุดท้าย' }
    };
    $('#student-results').DataTable({ language, pageLength: 10, columnDefs: [{ targets: 3, orderable: false, searchable: false }] });
    $('#grade-results').DataTable({ language, pageLength: 25, order: [[0, 'desc'], [1, 'asc']] });
    $('#grade-history').DataTable({ language, pageLength: 25, order: [[0, 'desc']] });
});
</script>
<?= $this->endSection() ?>
