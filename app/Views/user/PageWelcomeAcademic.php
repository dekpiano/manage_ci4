<?= $this->extend('user/layout/main') ?>

<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Sophisticated Header -->
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="row mb-5 mt-3">
        <div class="col-12 text-center text-md-start">
            <h5 class="text-uppercase ls-1 fw-semibold mb-1" style="color: #15a362;">Academic Services</h5>
            <h2 class="fw-bold text-dark mb-0" style="letter-spacing: -1px;">ระบบบริหารจัดการงานวิชาการดิจิทัล</h2>
            <div class="mt-2 text-muted">เข้าถึงระบบสารสนเทศและการบริการต่างๆ ของกลุ่มบริหารงานวิชาการ</div>
        </div>
    </div>

    <!-- Minimal System Grid -->
    <div class="row g-4">
        <!-- System 1: ตารางเรียน / ตารางสอน -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="<?= base_url('ClassSchedule') ?>" class="sys-card p-4 transition-all">
                <div class="sys-icon bg-label-primary mb-3">
                    <i class='bx bx-calendar-event fs-2'></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2">ตารางเรียน / ตารางสอน</h6>
                <p class="small text-muted mb-0">ค้นหาตารางเรียนรายห้อง & ตารางสอนรายครู</p>
            </a>
        </div>

        <!-- System 2: ตารางสอบ -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="<?= base_url('ExamSchedule') ?>" class="sys-card p-4 transition-all">
                <div class="sys-icon bg-label-info mb-3">
                    <i class='bx bx-spreadsheet fs-2'></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2">ตารางสอบ</h6>
                <p class="small text-muted mb-0">ตารางสอบกลางภาค/ปลายภาค</p>
            </a>
        </div>

        <!-- System 3: รายชื่อนักเรียน -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="<?= base_url('StudentsList') ?>" class="sys-card p-4 transition-all">
                <div class="sys-icon bg-label-success mb-3">
                    <i class='bx bx-group fs-2'></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2">รายชื่อนักเรียน</h6>
                <p class="small text-muted mb-0">ตรวจสอบรายชื่อนักเรียนแยกตามห้อง</p>
            </a>
        </div>

        <!-- System 4: ผลการเรียน (Link to Student Login context) -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="https://student.skj.ac.th/" class="sys-card p-4 transition-all">
                <div class="sys-icon bg-label-danger mb-3">
                    <i class='bx bx-line-chart fs-2'></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2">ผลการเรียน</h6>
                <p class="small text-muted mb-0">ตรวจสอบผลการเรียนรายเทอม</p>
            </a>
        </div>

        <!-- System 5: ผลงานการแข่งขัน (Public View & Register Gateway) -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="<?= base_url('competition/show') ?>" class="sys-card p-4 transition-all" style="border: 1px solid rgba(21, 163, 98, 0.3); background-color: rgba(255, 255, 255, 0.98);">
                <div class="sys-icon bg-label-warning mb-3" style="background-color: rgba(255, 193, 7, 0.1); color: #ffc107;">
                    <i class='bx bx-trophy fs-2' style="color: #ffc107;"></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2" style="color: #1b5e20;">ผลงานการแข่งขัน</h6>
                <p class="small text-muted mb-0">ดูสถิติ/เกียรติบัตร & บันทึกข้อมูล</p>
            </a>
        </div>

         <!-- System 7: ประกันคุณภาพ -->
         <div class="col-6 col-md-4 col-lg-3">
            <a href="https://sites.google.com/skj.ac.th/skj68/home" target="_blank" class="sys-card p-4 transition-all">
                <div class="sys-icon bg-label-dark mb-3">
                    <i class='bx bx-check-shield fs-2'></i>
                </div>
                <h6 class="fw-bold mb-1 mt-2">ประกันคุณภาพ</h6>
                <p class="small text-muted mb-0">ข้อมูล QA และการประเมินการศึกษา</p>
            </a>
        </div>

        <!-- System 8: สำหรับเจ้าหน้าที่ -->
        <div class="col-6 col-md-4 col-lg-3">
            <?php if (session()->get('login_id')): ?>
                <a href="<?= base_url('Admin/Home') ?>" class="sys-card p-4 transition-all" style="background: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), white; border: 2px solid #4361ee30;">
                    <div class="sys-icon bg-label-primary mb-3" style="background-color: #4361ee10; color: #4361ee;">
                        <i class='bx bx-dashboard fs-2'></i>
                    </div>
                    <h6 class="fw-bold mb-1 mt-2 text-primary">เข้าสู่ระบบหลังบ้าน</h6>
                    <p class="small text-muted mb-0">คุณเข้าสู่ระบบอยู่แล้ว กดเพื่อจัดการระบบ</p>
                </a>
            <?php else: ?>
                <a href="<?= base_url('Auth/login') ?>" class="sys-card p-4 transition-all" style="background: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), white; border: 2px solid rgba(67, 97, 238, 0.1);">
                    <div class="sys-icon bg-label-primary mb-3" style="background-color: rgba(67, 97, 238, 0.1); color: #4361ee;">
                        <i class='bx bx-user-circle fs-2' style="color: #4361ee;"></i>
                    </div>
                    <h6 class="fw-bold mb-1 mt-2" style="color: #4361ee;">สำหรับเจ้าหน้าที่</h6>
                    <p class="small text-muted mb-0">คลิกเพื่อเข้าสู่ระบบบริหารจัดการ</p>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Auto show error alert if there's an error from redirect
    <?php if (session()->getFlashdata('error')): ?>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'error',
            title: 'แจ้งเตือน',
            text: '<?= session()->getFlashdata('error') ?>',
            confirmButtonColor: '#4361ee'
        });
    });
    <?php endif; ?>
</script>

<!-- Academic illustration at the bottom of the home page -->
<div class="academic-footer-art">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 190" role="img" aria-label="ภาพหนังสือเปิด หมวกครุย และดินสอ สื่อถึงงานวิชาการ">
        <defs>
            <linearGradient id="academic-book" x1="0" x2="1" y1="0" y2="1">
                <stop offset="0" stop-color="#e8f5e9"/>
                <stop offset="1" stop-color="#abdd93"/>
            </linearGradient>
        </defs>
        <path d="M0 113C180 71 327 135 480 114S789 83 1200 122V190H0Z" fill="#15a362" opacity=".12"/>
        <path d="M0 151C210 123 365 171 600 145S975 126 1200 155V190H0Z" fill="#15a362" opacity=".09"/>
        <g transform="translate(280 0)">
        <ellipse cx="320" cy="172" rx="256" ry="12" fill="#15a362" opacity=".12"/>
        <path d="M320 68c-44-24-98-27-150-14v92c56-12 108-7 150 18 42-25 94-30 150-18V54c-52-13-106-10-150 14Z" fill="#fff" stroke="#0d6d41" stroke-width="5" stroke-linejoin="round"/>
        <path d="M320 68c-44-24-98-27-150-14v92c56-12 108-7 150 18V68Z" fill="url(#academic-book)"/>
        <path d="M320 68v96M193 77c36-5 69 0 99 14M193 96c36-5 69 0 99 14M347 91c30-14 63-19 100-14M347 110c30-14 63-19 100-14" fill="none" stroke="#0d6d41" stroke-width="3" stroke-linecap="round" opacity=".55"/>
        <path d="m320 13-68 28 68 28 68-28-68-28Z" fill="#0d6d41"/>
        <path d="M281 55v17c25 15 53 15 78 0V55" fill="#15a362" stroke="#0d6d41" stroke-width="3"/>
        <path d="M388 41v35" fill="none" stroke="#0d6d41" stroke-width="3"/>
        <circle cx="388" cy="79" r="5" fill="#f2b84b"/>
        <path d="m91 120 17-48 14 5-17 48-21 17 7-22Z" fill="#f2b84b" stroke="#0d6d41" stroke-width="3" stroke-linejoin="round"/>
        <path d="m91 120 14 5-21 17 7-22Z" fill="#fff" stroke="#0d6d41" stroke-width="3"/>
        <path d="M518 139V91M540 139V73M562 139V105" stroke="#15a362" stroke-width="12" stroke-linecap="round"/>
        <path d="M501 146h81" stroke="#0d6d41" stroke-width="3" stroke-linecap="round"/>
        <circle cx="145" cy="36" r="5" fill="#f2b84b"/>
        <circle cx="490" cy="32" r="5" fill="#15a362"/>
        <path d="M522 39v18M513 48h18M126 46v14M119 53h14" stroke="#0d6d41" stroke-width="3" stroke-linecap="round"/>
        </g>
    </svg>
</div>

<style>
    .ls-1 { letter-spacing: 0.1rem; }
    .content-wrapper > .container-xxl {
        display: flex;
        flex-direction: column;
    }
    .academic-footer-art {
        position: relative;
        z-index: 1;
        width: 100%;
        margin: auto 0 -1.5rem;
        padding: 0;
    }
    .academic-footer-art svg {
        display: block;
        width: 100%;
        height: auto;
    }
    
    html, body {
        background-color: #f4fbf8 !important;
        background-image: 
            radial-gradient(#15a36220 2px, transparent 2px),
            radial-gradient(#15a36220 2px, transparent 2px) !important;
        background-size: 50px 50px !important;
        background-position: 0 0, 25px 25px !important;
        background-attachment: fixed !important;
    }

    .content-wrapper, .layout-page, .layout-wrapper {
        background: transparent !important;
    }

    .sys-card {
        display: block;
        height: 100%;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(21, 163, 98, 0.15);
        border-radius: 20px;
        text-decoration: none;
        color: inherit;
        text-align: center;
        position: relative;
        z-index: 2;
        box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    }

    .sys-card:hover {
        background: #fff;
        border-color: #15a362;
        box-shadow: 0 20px 40px rgba(21, 163, 98, 0.15);
        transform: translateY(-10px);
    }

    .sys-icon {
        width: 70px;
        height: 70px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        box-shadow: 0 8px 20px rgba(21, 163, 98, 0.1);
    }

    .sys-card h6 {
        color: #2b3c4d;
        font-size: 1.1rem;
        font-weight: 700;
        transition: color 0.2s;
    }

    .sys-card:hover h6 {
        color: #15a362;
    }

    .transition-all {
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @media (max-width: 576px) {
        .sys-card {
            padding: 1.5rem 1rem !important;
        }
        .sys-card p {
            display: none;
        }
        .sys-icon {
            width: 60px;
            height: 60px;
        }
    }
</style>

<?= $this->endSection() ?>
