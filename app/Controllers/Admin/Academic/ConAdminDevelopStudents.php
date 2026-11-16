<?php

namespace App\Controllers\Admin\Academic;

use App\Controllers\BaseController;
use App\Models\Admin\Academic\ModAdminClubs;

class ConAdminDevelopStudents extends BaseController
{
    protected $db;
    protected $DBpersonnel; // Declare DBpersonnel property
    protected $datethai; // Declare datethai property
    protected $ModAdminClubs;

    public function __construct()
    {
        $this->DBpersonnel = \Config\Database::connect('personnel'); // Initialize DBpersonnel
        $this->db = \Config\Database::connect(); // Initialize the default database connection
        $this->datethai = new \App\Libraries\Datethai(); // Initialize Datethai library
        $this->ModAdminClubs = new ModAdminClubs(); // Instantiate the new model

        // CI3 session check equivalent
        if (empty(session()->get('fullname'))) {
            return redirect()->to(base_url('LogoutTeacher'));
        }

        $check_status_data = $this->db->table('tb_admin_rloes')->where('admin_rloes_userid', session()->get('login_id'))->get()->getRow();

        if (empty($check_status_data) || (! in_array($check_status_data->admin_rloes_status, ["admin", "manager", "superadmin"]))) {
            session()->setFlashdata(['msg' => 'OK', 'messge' => 'คุณไม่มีสิทธ์ในระบบจัดข้อมูลนี้ ติดต่อเจ้าหน้าที่คอม', 'alert' => 'error']);
            return redirect()->to(base_url('welcome'));
        }
    }

    public function updateClubOnoffStatus()
    {
        $target = $this->request->getVar('target');
        $status = $this->request->getVar('status');

        // Fetch active config for club year/term
        $activeConfig = $this->db->table('tb_club_onoff')
                                    ->select('c_onoff_year, c_onoff_term')
                                    ->where('c_onoff_for', 'active_config')
                                    ->get()->getRow();

        if (empty($activeConfig) || empty($activeConfig->c_onoff_year) || empty($activeConfig->c_onoff_term)) {
            return $this->response->setJSON(['success' => false, 'message' => 'ไม่พบปีการศึกษาหรือภาคเรียนที่ใช้งานอยู่']);
        }

        $raw_year = $activeConfig->c_onoff_year;
        $term = $activeConfig->c_onoff_term;

        // Extract only the year part
        if (strpos($raw_year, '/') !== false) {
            $parts = explode('/', $raw_year);
            $year = end($parts);
        } else {
            $year = $raw_year;
        }

        // Add validation for term (still relevant for the fetched term)
        if (empty($term) || !in_array($term, ['1', '2'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'ภาคเรียนไม่ถูกต้อง']);
        }
        if (in_array($target, ['student', 'teacher', 'system']) && in_array($status, [0, 1]) && !empty($year) && !empty($term)) {
            $result = $this->ModAdminClubs->update_onoff_status($year, $term, $target, $status); // Pass term to model

            if ($result) {
                $targetThai = '';
                if ($target === 'student') $targetThai = 'นักเรียน';
                if ($target === 'teacher') $targetThai = 'ครู';
                
                if ($target === 'system') {
                    $message = $status == 1 ? 'ระบบถูกปิดปรับปรุงเรียบร้อยแล้ว' : 'ระบบเปิดใช้งานออนไลน์เรียบร้อยแล้ว';
                } else {
                    $statusText = $status == 1 ? 'เปิด' : 'ปิด';
                    $message = "อัปเดตสถานะสำหรับ {$targetThai} เป็น '{$statusText}' เรียบร้อยแล้ว";
                }

                return $this->response->setJSON(['success' => true, 'message' => $message]);
            } else {
                return $this->response->setJSON(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลลงฐานข้อมูลได้']);
            }
        }
        return $this->response->setJSON(['success' => false, 'message' => 'ข้อมูลที่ส่งมาไม่ถูกต้อง']);
    }

    public function updateClubOnoffDates()
    {
        $target = $this->request->getVar('target');
        $startDate = $this->request->getVar('startDate');
        $endDate = $this->request->getVar('endDate');
        
        // Get active year and term from DB
        $activeConfig = $this->db->table('tb_club_onoff')->where('c_onoff_for', 'active_config')->get()->getRow();
        if (empty($activeConfig) || empty($activeConfig->c_onoff_year) || empty($activeConfig->c_onoff_term)) {
            return $this->response->setJSON(['success' => false, 'message' => 'ไม่พบการตั้งค่าปีการศึกษา']);
        }
        $year = $activeConfig->c_onoff_year;
        $term = $activeConfig->c_onoff_term;

        // Basic validation
        if (!in_array($target, ['student', 'teacher', 'system'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'เป้าหมายไม่ถูกต้อง']);
        }

        $result = $this->ModAdminClubs->update_onoff_dates($year, $term, $target, $startDate, $endDate);

        if ($result) {
            return $this->response->setJSON(['success' => true, 'message' => 'อัปเดตวันที่สำเร็จ']);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'อัปเดตวันที่ไม่สำเร็จ']);
        }
    }

    protected function AllData()
    {
        // $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow(); // Removed dependency
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();
        $data['CheckYear'] = $this->db->table('tb_send_plan_setup')->get()->getResult();

        // Fetch active config for club year/term
        $activeConfig = $this->db->table('tb_club_onoff')
                                            ->select('c_onoff_year, c_onoff_term')
                                            ->where('c_onoff_for', 'active_config')
                                            ->get()->getRow();

        // Parse c_onoff_year into year and term for safer access
        $activeYear = get_selected_year_only(); // Default value from system active year
        $activeTerm = get_selected_term_only(); // Default value from system active term
        if ($activeConfig) {
            $raw_year = $activeConfig->c_onoff_year ?? '';
            $term = $activeConfig->c_onoff_term ?? '';
            if (strpos($raw_year, '/') !== false) {
                $parts = explode('/', $raw_year);
                $activeYear = end($parts);
            } else if (!empty($raw_year)) {
                $activeYear = $raw_year;
            }
            if (!empty($term)) {
                $activeTerm = $term;
            }
        }
        $data['CheckOnoffClubParsed'] = [$activeYear, $activeTerm];
        $data['CheckOnoffClub'] = $activeConfig;

        // Fetch student, teacher, and system registration periods
        $onoffData = $this->db->table('tb_club_onoff')
                              ->where('c_onoff_year', $activeYear)
                              ->where('c_onoff_term', $activeTerm)
                              ->whereIn('c_onoff_for', ['student', 'teacher', 'system'])
                              ->get()->getResult();

        $student_dates = array_filter($onoffData, fn($row) => $row->c_onoff_for === 'student');
        $teacher_dates = array_filter($onoffData, fn($row) => $row->c_onoff_for === 'teacher');
        $system_status = array_filter($onoffData, fn($row) => $row->c_onoff_for === 'system');

        $student_dates = reset($student_dates);
        $teacher_dates = reset($teacher_dates);
        $system_status = reset($system_status);

        $isSystemClosed = (isset($system_status->c_onoff_status) && $system_status->c_onoff_status == 1);

        // Format dates for display
        $data['formatted_student_regisstart'] = isset($student_dates->c_onoff_regisstart) ? $this->datethai->thai_date_and_time(strtotime($student_dates->c_onoff_regisstart)) : '-';
        $data['formatted_student_regisend'] = isset($student_dates->c_onoff_regisend) ? $this->datethai->thai_date_and_time(strtotime($student_dates->c_onoff_regisend)) : '-';
        $data['formatted_teacher_regisstart'] = isset($teacher_dates->c_onoff_regisstart) ? $this->datethai->thai_date_and_time(strtotime($teacher_dates->c_onoff_regisstart)) : '-';
        $data['formatted_teacher_regisend'] = isset($teacher_dates->c_onoff_regisend) ? $this->datethai->thai_date_and_time(strtotime($teacher_dates->c_onoff_regisend)) : '-';

        // Student Status Logic
        $data['StatusOnoffClubStudent'] = (isset($student_dates->c_onoff_status) && $student_dates->c_onoff_status == 1 && (!isset($student_dates->c_onoff_regisend) || $student_dates->c_onoff_regisend > date("Y-m-d H:i:s"))) ? "เปิด" : "ปิด";

        // Teacher Status Logic: More flexible, priorities manual status if set to 1
        // For teachers, we focus on the manual status first. If it's 1, it's open.
        // Dates are informative but status toggle is the primary control for teachers.
        $data['StatusOnoffClubTeacher'] = (isset($teacher_dates->c_onoff_status) && $teacher_dates->c_onoff_status == 1) ? "เปิด" : "ปิด";

        return $data;
    }

    public function ClubsMain()
    {
        $data = $this->AllData();
        $data['title'] = "หน้าแรกชุมนุม";
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();

        // รับค่าปีการศึกษา/ภาคเรียนจาก GET params (สำหรับดูข้อมูลย้อนหลัง)
        $filterYear = $this->request->getGet('year');
        $filterTerm = $this->request->getGet('term');

        // ถ้ามีค่ากรอง ให้ใช้ค่านั้น ถ้าไม่มีให้ใช้ค่า active config
        $activeYear = !empty($filterYear) ? $filterYear : $data['CheckOnoffClubParsed'][0];
        $activeTerm = !empty($filterTerm) ? $filterTerm : $data['CheckOnoffClubParsed'][1];

        // ส่งค่ากรองปัจจุบันไปยัง View
        $data['filterYear'] = $activeYear;
        $data['filterTerm'] = $activeTerm;
        $data['isViewingHistory'] = (!empty($filterYear) && ($filterYear != $data['CheckOnoffClubParsed'][0] || $filterTerm != $data['CheckOnoffClubParsed'][1]));

        // --- Data for Settings Modal ---
        $current_year = $data['CheckOnoffClubParsed'][0];
        $current_term = $data['CheckOnoffClubParsed'][1];
        $data['current_year'] = $current_year;
        $data['current_term'] = $current_term;
        $data['onoff_status'] = $this->ModAdminClubs->get_onoff_status($current_year, $current_term);
        // --- End Data for Settings Modal ---

        // ดึงรายการปี/เทอมทั้งหมดสำหรับ Dropdown กรอง
        $yearAllFromDB = $this->ClubsViweYearAll();

        // ตรวจสอบว่าปีปัจจุบัน (active config) อยู่ในรายการหรือไม่ ถ้าไม่มีให้เพิ่มเข้าไป
        $currentExists = false;
        foreach ($yearAllFromDB as $yt) {
            if ($yt['club_year'] == $current_year && $yt['club_trem'] == $current_term) {
                $currentExists = true;
                break;
            }
        }
        if (!$currentExists) {
            // เพิ่มปีปัจจุบันเข้าไปด้านบนสุดของรายการ
            array_unshift($yearAllFromDB, [
                'club_year' => $current_year,
                'club_trem' => $current_term,
            ]);
        }
        $data['YearAll'] = $yearAllFromDB;

        // ชื่อตารางชุมนุม (ระบบชุมนุมประจำปีการศึกษา)
        $clubQuery = $this->db->table('tb_clubs')->where('club_year', $activeYear);
        if ($activeTerm && $activeTerm !== 'all') {
            $clubQuery->groupStart()
                      ->where('club_trem', $activeTerm)
                      ->orWhere('club_trem', 'ALL')
                      ->orWhere('club_trem', '1')
                      ->orWhere('club_trem IS NULL')
                      ->orWhere('club_trem', '')
                      ->groupEnd();
        }
        $data['TotalClubs'] = $clubQuery->get()->getResult();

        // จำนวนนักเรียนลงทะเบียน
        $studentQuery = $this->db->table('tb_club_members')
                                        ->select('COUNT(tb_club_members.member_student_id) AS StudentAll')
                                        ->join('tb_clubs', 'tb_club_members.member_club_id = tb_clubs.club_id')
                                        ->join('tb_students', 'tb_club_members.member_student_id = tb_students.StudentID')
                                        ->where('tb_clubs.club_year', $activeYear)
                                        ->where('tb_club_members.member_status', 'active')
                                        ->where('tb_students.StudentStatus', '1/ปกติ');
        if ($activeTerm && $activeTerm !== 'all') {
            $studentQuery->groupStart()
                         ->where('tb_clubs.club_trem', $activeTerm)
                         ->orWhere('tb_clubs.club_trem', 'ALL')
                         ->orWhere('tb_clubs.club_trem', '1')
                         ->orWhere('tb_clubs.club_trem IS NULL')
                         ->orWhere('tb_clubs.club_trem', '')
                         ->groupEnd();
        }
        $data['TotalStudent'] = $studentQuery->get()->getResult();

        // นับจำนวนครู
        $teacherQuery = $this->db->table('tb_clubs')
                                        ->select("SUM(LENGTH(club_faculty_advisor) - LENGTH(REPLACE(club_faculty_advisor, '|', '')) + 1) AS total_advisors")
                                        ->where('club_year', $activeYear);
        if ($activeTerm && $activeTerm !== 'all') {
            $teacherQuery->groupStart()
                         ->where('club_trem', $activeTerm)
                         ->orWhere('club_trem', 'ALL')
                         ->orWhere('club_trem', '1')
                         ->orWhere('club_trem IS NULL')
                         ->orWhere('club_trem', '')
                         ->groupEnd();
        }
        $data['TotalTeacher'] = $teacherQuery->get()->getResult();

        // ชุมนุมยอดนิยม
        $populaQuery = $this->db->table('tb_clubs')
                                    ->select('
                                        tb_clubs.club_id,
                                        tb_clubs.club_name,
                                        COUNT(tb_club_members.member_student_id) AS total_members
                                    ')
                                    ->join('tb_club_members', 'tb_club_members.member_club_id = tb_clubs.club_id AND tb_club_members.member_status = "active"', 'left')
                                    ->where('tb_clubs.club_year', $activeYear);
        if ($activeTerm && $activeTerm !== 'all') {
            $populaQuery->groupStart()
                        ->where('tb_clubs.club_trem', $activeTerm)
                        ->orWhere('tb_clubs.club_trem', 'ALL')
                        ->orWhere('tb_clubs.club_trem', '1')
                        ->orWhere('tb_clubs.club_trem IS NULL')
                        ->orWhere('tb_clubs.club_trem', '')
                        ->groupEnd();
        }
        $data['ClubPopula'] = $populaQuery->groupBy('tb_clubs.club_id')
                                          ->orderBy('total_members', 'DESC')
                                          ->limit(1)->get()->getRow();

        
        echo view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsMain', $data);
        
    }

    public function ClubGetDateRegister()
    {
        date_default_timezone_set('Asia/Bangkok');
        
        // Get active year and term from active_config
        $activeConfig = $this->db->table('tb_club_onoff')
                                  ->select('c_onoff_year, c_onoff_term')
                                  ->where('c_onoff_for', 'active_config')
                                  ->get()->getRow();
        
        if (empty($activeConfig)) {
            return $this->response->setJSON(['datetime' => null]);
        }
        
        $activeYear = $activeConfig->c_onoff_year;
        $activeTerm = $activeConfig->c_onoff_term;
        
        // Get student registration dates for active year/term
        $Dete = $this->db->table('tb_club_onoff')
                        ->select('c_onoff_regisstart, c_onoff_regisend')
                        ->where('c_onoff_for', 'student')
                        ->where('c_onoff_year', $activeYear)
                        ->where('c_onoff_term', $activeTerm)
                        ->get()->getRow();

        return $this->response->setJSON(['datetime' => $Dete]);
    }

    public function ClubsAll()
    {
        $data = $this->AllData();
        $data['title'] = "ชุมนุมทั้งหมด";
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();

        $data['Teacher'] = $this->DBpersonnel->table('tb_personnel') // Use the class property
                                    ->select('pers_id,pers_img,pers_prefix,pers_firstname,pers_lastname')
                                    ->where('pers_status', 'กำลังใช้งาน')
                                    ->groupStart()
                                        ->where('pers_position', 'posi_003')
                                        ->orWhere('pers_position', 'posi_004')
                                        ->orWhere('pers_position', 'posi_005')
                                        ->orWhere('pers_position', 'posi_006')
                                    ->groupEnd()
                                    ->where('pers_status', 'กำลังใช้งาน')
                                    ->get()->getResult();

        $data['YearAll'] = $this->ClubsViweYearAll();
        $data['is_scout_page'] = false;
        $data['default_category'] = $this->request->getGet('category') ?? 'club';

        echo view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsAll', $data);
    }

    public function ScoutAll()
    {
        $data = $this->AllData();
        $data['title'] = "กิจกรรมลูกเสือ - เนตรนารี";
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();

        $data['Teacher'] = $this->DBpersonnel->table('tb_personnel')
                                    ->select('pers_id,pers_img,pers_prefix,pers_firstname,pers_lastname')
                                    ->where('pers_status', 'กำลังใช้งาน')
                                    ->groupStart()
                                        ->where('pers_position', 'posi_003')
                                        ->orWhere('pers_position', 'posi_004')
                                        ->orWhere('pers_position', 'posi_005')
                                        ->orWhere('pers_position', 'posi_006')
                                    ->groupEnd()
                                    ->where('pers_status', 'กำลังใช้งาน')
                                    ->get()->getResult();

        $data['YearAll'] = $this->ClubsViweYearAll();
        $data['is_scout_page'] = true;
        $data['default_category'] = 'scout';

        echo view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsAll', $data);
    }

    public function ClubsShow()
    {
        $year = urldecode($this->request->getGet('year')); // รับค่าปีการศึกษาจาก AJAX
        $ExYear = explode("/", $year);
        $targetYear = !empty($ExYear[1]) ? $ExYear[1] : $ExYear[0];
        $targetTerm = !empty($ExYear[1]) ? $ExYear[0] : null;

        $builder = $this->db->table('skjacth_academic.tb_clubs')
                        ->select('skjacth_academic.tb_clubs.*,
                            (SELECT COUNT(*) FROM skjacth_academic.tb_club_members WHERE skjacth_academic.tb_club_members.member_club_id = skjacth_academic.tb_clubs.club_id AND skjacth_academic.tb_club_members.member_status = "active") as member_count,
                            GROUP_CONCAT(CONCAT(skjacth_personnel.tb_personnel.pers_prefix,skjacth_personnel.tb_personnel.pers_firstname," ",skjacth_personnel.tb_personnel.pers_lastname) SEPARATOR ", ") as advisor_names') // Explicitly reference DBpersonnel table
                        ->join($this->DBpersonnel->database . '.tb_personnel', 'FIND_IN_SET(' . $this->DBpersonnel->database . '.tb_personnel.pers_id , REPLACE(club_faculty_advisor, "|", ",")) > 0', 'LEFT') // Use the class property for DBpersonnel
                        ->where('club_year', $targetYear);

        if ($targetTerm && $targetTerm !== 'all') {
            $builder->groupStart()
                    ->where('club_trem', $targetTerm)
                    ->orWhere('club_trem', 'ALL')
                    ->orWhere('club_trem', '1') // ชุมนุมที่สร้างต้นปีให้แสดงตลอดปี
                    ->orWhere('club_trem IS NULL')
                    ->orWhere('club_trem', '')
                    ->groupEnd();
        }

        $clubs = $builder->groupBy('club_id')->get()->getResult();

        $countClub = 0;
        $countScout = 0;
        foreach ($clubs as $c) {
            $isScout = $this->isScoutClub($c->club_name);
            $c->is_scout = $isScout;
            $c->activity_type = $isScout ? 'scout' : 'club';
            if ($isScout) {
                $countScout++;
            } else {
                $countClub++;
            }
        }

        return $this->response->setJSON([
            "filters" => [
                "year" => $year
            ],
            "counts" => [
                "all" => count($clubs),
                "club" => $countClub,
                "scout" => $countScout,
            ],
            'data' => $clubs
        ]); // ส่งข้อมูลกลับในรูปแบบ JSON
    }

    public function ClubsInsert()
    {
        $rules = [
            'club_name' => 'required|min_length[3]|max_length[255]',
            'club_year' => 'required|numeric|exact_length[4]',
            'club_trem' => 'permit_empty|in_list[1,2,ALL]',
            'club_max_participants' => 'required|numeric|greater_than[0]',
            'club_level' => 'required',
            'advisors' => 'required', // Will be checked after json_decode
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['status' => 'error', 'message' => $this->validator->getErrors()]);
        }

        $advisors = json_decode($this->request->getPost('advisors'));
        if (empty($advisors)) {
            return $this->response->setJSON(['status' => 'error', 'message' => ['advisors' => 'กรุณาเลือกครูที่ปรึกษาอย่างน้อยหนึ่งคน']]);
        }

        $d_est = new \DateTime();
        $date_est = $d_est->format('Y-m-d');
        
        $postTrem = $this->request->getPost('club_trem');
        $clubTrem = (!empty($postTrem) && in_array($postTrem, ['1', '2', 'ALL'])) ? $postTrem : '1';

        $data = [
            'club_name'             => $this->request->getPost('club_name'),
            'club_description'      => $this->request->getPost('club_description'),
            'club_faculty_advisor'  => implode('|', $advisors),
            'club_year'             => $this->request->getPost('club_year'),
            'club_trem'             => $clubTrem,
            'club_max_participants' => $this->request->getPost('club_max_participants'),
            'club_level'            => $this->request->getPost('club_level'),
            'club_status'           => 'open',
            'club_established_date' => $date_est,
        ];

        if ($this->db->table('tb_clubs')->insert($data)) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'บันทึกข้อมูลสำเร็จ']);
        } else {
            return $this->response->setJSON(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล']);
        }
    }

    public function ClubsEdit($id)
    {
        $data = $this->db->table('tb_clubs')->where(['club_id' => $id])->get()->getRowArray();

        if (!empty($data['club_faculty_advisor'])) {
            $advisorIds = explode('|', $data['club_faculty_advisor']);
            $preselectedAdvisors = $this->DBpersonnel->table('tb_personnel')
                                                    ->select('pers_id, CONCAT(pers_prefix,pers_firstname," ",pers_lastname) AS FullName')
                                                    ->whereIn('pers_id', $advisorIds)
                                                    ->get()->getResultArray();
            $data['preselected_advisor_details'] = $preselectedAdvisors;
        } else {
            $data['preselected_advisor_details'] = [];
        }

        return $this->response->setJSON($data);
    }

    public function ClubsUpdate()
    {
        log_message('debug', 'ClubsUpdate method called.');
        log_message('debug', 'Incoming POST data: ' . json_encode($this->request->getPost()));

        $rules = [
            'club_id' => 'required|numeric', // Ensure club_id is present for update
            'club_name' => 'required|min_length[3]|max_length[255]',
            'club_year' => 'required|numeric|exact_length[4]',
            'club_trem' => 'permit_empty|in_list[1,2,ALL]',
            'club_max_participants' => 'required|numeric|greater_than[0]',
            'club_level' => 'required',
            'advisors' => 'required', // Will be checked after json_decode
        ];

        if (!$this->validate($rules)) {
            log_message('error', 'ClubsUpdate validation failed: ' . json_encode($this->validator->getErrors()));
            return $this->response->setJSON(['status' => 'error', 'message' => $this->validator->getErrors()]);
        }

        $advisors = json_decode($this->request->getPost('advisors'));
        log_message('debug', 'Decoded advisors: ' . json_encode($advisors));

        if (empty($advisors)) {
            log_message('error', 'ClubsUpdate: Advisors array is empty.');
            return $this->response->setJSON(['status' => 'error', 'message' => ['advisors' => 'กรุณาเลือกครูที่ปรึกษาอย่างน้อยหนึ่งคน']]);
        }

        $postTrem = $this->request->getPost('club_trem');
        $clubTrem = (!empty($postTrem) && in_array($postTrem, ['1', '2', 'ALL'])) ? $postTrem : '1';

        $data = [
            'club_name'             => $this->request->getPost('club_name'),
            'club_description'      => $this->request->getPost('club_description'),
            'club_faculty_advisor'  => implode('|', $advisors),
            'club_year'             => $this->request->getPost('club_year'),
            'club_trem'             => $clubTrem,
            'club_max_participants' => $this->request->getPost('club_max_participants'),
            'club_level'            => $this->request->getPost('club_level'),
        ];
        $id = $this->request->getPost('club_id');
        log_message('debug', 'ClubsUpdate data for update: ' . json_encode($data) . ' for club_id: ' . $id);

        $Update = $this->db->table('tb_clubs')->where('club_id', $id)->update($data);

        if ($Update) {
            log_message('debug', 'ClubsUpdate successful for club_id: ' . $id);
            return $this->response->setJSON(['status' => 'success', 'message' => 'อัปเดตข้อมูลสำเร็จ']);
        } else {
            log_message('error', 'ClubsUpdate failed for club_id: ' . $id . '. Database error: ' . $this->db->error()['message']);
            return $this->response->setJSON(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล']);
        }
    }

    public function ClubsDelete($id)
    {
        $result = $this->db->table('tb_clubs')->where('club_id', $id)->delete();
        if ($result) {
            return $this->response->setJSON(['status' => 'success']);
        } else {
            return $this->response->setJSON(['status' => 'error']);
        }
    }

    public function ClubsViweYearAll()
    {
        return $this->db->table('tb_clubs')
                        ->select('club_year,club_trem')
                        ->groupBy('club_year, club_trem') // รวมปีและเทอมที่ไม่ซ้ำ
                        ->orderBy('club_year', 'DESC') // เรียงปีการศึกษาล่าสุดลงไป
                        ->orderBy('club_trem', 'DESC') // เรียงเทอม
                        ->get()->getResultArray();
    }

    public function ClubsStudentList()
    {
        $students = $this->db->table('tb_students')
                            ->select('StudentID, CONCAT(StudentPrefix,StudentFirstName," ",StudentLastName," ",StudentClass," เลขที่ ",StudentNumber) AS FullName,StudentClass')
                            ->where('StudentStatus', '1/ปกติ')
                            ->orderBy('StudentClass', 'ASC')
                            ->orderBy('StudentNumber', 'ASC')
                            ->get()->getResultArray();
        return $this->response->setJSON($students);
    }

    public function ClubsTeacherList()
    {
        $searchTerm = $this->request->getGet('q') ?? $this->request->getGet('term') ?? '';

        $builder = $this->DBpersonnel->table('tb_personnel')
                                    ->select('pers_id, CONCAT(pers_prefix,pers_firstname," ",pers_lastname) AS FullName')
                                    ->where('pers_status', 'กำลังใช้งาน')
                                    ->groupStart()
                                        ->where('pers_position', 'posi_003')
                                        ->orWhere('pers_position', 'posi_004')
                                        ->orWhere('pers_position', 'posi_005')
                                        ->orWhere('pers_position', 'posi_006')
                                    ->groupEnd();

        if (!empty($searchTerm)) {
            $builder->groupStart()
                    ->like('pers_firstname', $searchTerm)
                    ->orLike('pers_lastname', $searchTerm)
                    ->groupEnd();
        }

        $teachers = $builder->get()->getResultArray();
        return $this->response->setJSON($teachers);
    }

    /**
     * Check if a club is categorized as a Scout/Activity club (ลูกเสือ/เนตรนารี/ยุวกาชาด/ฯลฯ)
     */
    private function isScoutClub(?string $clubName): bool
    {
        if (empty($clubName)) {
            return false;
        }
        $keywords = ['ลูกเสือ', 'เนตรนารี', 'ยุวกาชาด', 'ผู้บำเพ็ญประโยชน์'];
        foreach ($keywords as $kw) {
            if (mb_stripos($clubName, $kw) !== false) {
                return true;
            }
        }
        return false;
    }

    public function ClubGetStudentsByClass()
    {
        $club_id = $this->request->getVar('club_id');
        $classrooms = $this->request->getVar('classrooms');
        $gender = $this->request->getVar('gender') ?? 'all';

        if (empty($classrooms)) {
            return $this->response->setJSON([
                'status' => 'success',
                'students' => [],
                'summary' => [
                    'total' => 0,
                    'male' => 0,
                    'female' => 0,
                    'available' => 0,
                    'already_here' => 0,
                    'in_other_club' => 0,
                ]
            ]);
        }

        // Get club year and term
        $club = $this->db->table('tb_clubs')->where('club_id', $club_id)->get()->getRow();
        $sameTermClubIds = [];
        $clubNameMap = [];
        $scoutClubIds = [];
        $regularClubIds = [];

        if ($club) {
            $sameTermClubs = $this->db->table('tb_clubs')
                                     ->select('club_id, club_name')
                                     ->where('club_year', $club->club_year)
                                     ->get()->getResultArray();
            foreach ($sameTermClubs as $c) {
                $cid = (int)$c['club_id'];
                $sameTermClubIds[] = $cid;
                $clubNameMap[$cid] = $c['club_name'];
                if ($this->isScoutClub($c['club_name'])) {
                    $scoutClubIds[] = $cid;
                } else {
                    $regularClubIds[] = $cid;
                }
            }
        }

        $isCurrentClubScout = $club ? $this->isScoutClub($club->club_name) : false;

        $builder = $this->db->table('tb_students')
            ->select('
                tb_students.StudentID,
                tb_students.StudentCode,
                tb_students.StudentPrefix,
                tb_students.StudentFirstName,
                tb_students.StudentLastName,
                tb_students.StudentClass,
                tb_students.StudentNumber,
                tb_students.StudentSex,
                CONCAT(StudentPrefix, StudentFirstName, " ", StudentLastName) AS FullName
            ')
            ->where('StudentStatus', '1/ปกติ');

        if (is_array($classrooms)) {
            $builder->whereIn('StudentClass', $classrooms);
        } else {
            $builder->where('StudentClass', $classrooms);
        }

        if ($gender === 'male') {
            $builder->groupStart()
                ->where('StudentSex', 'ชาย')
                ->orWhereIn('StudentPrefix', ['เด็กชาย', 'นาย'])
                ->groupEnd();
        } else if ($gender === 'female') {
            $builder->groupStart()
                ->where('StudentSex', 'หญิง')
                ->orWhereIn('StudentPrefix', ['เด็กหญิง', 'นางสาว'])
                ->groupEnd();
        }

        $builder->orderBy('StudentClass', 'ASC')
                ->orderBy('CAST(StudentNumber AS UNSIGNED)', 'ASC')
                ->orderBy('StudentNumber', 'ASC');

        $students = $builder->get()->getResultArray();

        // Check active memberships in this term (categorized into scout and regular)
        $studentIds = array_column($students, 'StudentID');
        $studentMemberships = []; // [StudentID => ['scout' => [club_id, club_name], 'regular' => [club_id, club_name]]]

        if (!empty($studentIds) && !empty($sameTermClubIds)) {
            $memberRows = $this->db->table('tb_club_members')
                ->select('member_student_id, member_club_id')
                ->where('member_status', 'active')
                ->whereIn('member_club_id', $sameTermClubIds)
                ->whereIn('member_student_id', $studentIds)
                ->get()->getResultArray();

            foreach ($memberRows as $mr) {
                $sid = $mr['member_student_id'];
                $cid = (int)$mr['member_club_id'];
                $cname = $clubNameMap[$cid] ?? '';
                $isScout = in_array($cid, $scoutClubIds);
                $key = $isScout ? 'scout' : 'regular';
                $studentMemberships[$sid][$key] = [
                    'club_id'   => $cid,
                    'club_name' => $cname
                ];
            }
        }

        $total = count($students);
        $maleCount = 0;
        $femaleCount = 0;
        $availableCount = 0;
        $alreadyHereCount = 0;
        $inOtherClubCount = 0;

        foreach ($students as &$s) {
            $sid = $s['StudentID'];
            $isMale = in_array($s['StudentPrefix'], ['เด็กชาย', 'นาย']) || $s['StudentSex'] === 'ชาย';
            $s['computed_sex'] = $isMale ? 'ชาย' : 'หญิง';
            if ($isMale) {
                $maleCount++;
            } else {
                $femaleCount++;
            }

            $mScout = $studentMemberships[$sid]['scout'] ?? null;
            $mRegular = $studentMemberships[$sid]['regular'] ?? null;

            // 1. ตรวจสอบว่าอยู่ในชุมนุมปัจจุบันนี้แล้วหรือไม่
            $isAlreadyInThisClub = ($mScout && $mScout['club_id'] == $club_id) || ($mRegular && $mRegular['club_id'] == $club_id);

            if ($isAlreadyInThisClub) {
                $s['status_code'] = 'already_here';
                $s['status_text'] = 'อยู่ในชุมนุมนี้แล้ว';
                $s['can_select'] = false;
                $s['is_checked'] = false;
                $alreadyHereCount++;
            } else if ($isCurrentClubScout) {
                // ชุมนุมเป้าหมายคือ "ชุมนุมลูกเสือ"
                if ($mScout) {
                    // อยู่ในชุมนุมลูกเสืออื่นอยู่แล้ว -> ต้องย้าย
                    $s['status_code'] = 'in_other_club';
                    $s['status_text'] = 'อยู่: ' . $mScout['club_name'];
                    $s['other_club_id'] = $mScout['club_id'];
                    $s['other_club_name'] = $mScout['club_name'];
                    $s['can_select'] = true;
                    $s['is_checked'] = false;
                    $inOtherClubCount++;
                } else {
                    // ยังไม่มีชุมนุมลูกเสือ (มีชุมนุมทั่วไปอยู่แล้ว ก็สามารถเพิ่มได้ นักเรียนจะมี 2 ชุมนุม)
                    $s['status_code'] = 'available';
                    $s['can_select'] = true;
                    $s['is_checked'] = true;
                    if ($mRegular) {
                        $s['status_text'] = 'พร้อมเพิ่ม (มี ' . $mRegular['club_name'] . ')';
                        $s['has_dual_club'] = true;
                        $s['other_club_name'] = $mRegular['club_name'];
                    } else {
                        $s['status_text'] = 'พร้อมเพิ่ม';
                    }
                    $availableCount++;
                }
            } else {
                // ชุมนุมเป้าหมายคือ "ชุมนุมทั่วไป"
                if ($mRegular) {
                    // อยู่ในชุมนุมทั่วไปอื่นอยู่แล้ว -> ต้องย้าย
                    $s['status_code'] = 'in_other_club';
                    $s['status_text'] = 'อยู่: ' . $mRegular['club_name'];
                    $s['other_club_id'] = $mRegular['club_id'];
                    $s['other_club_name'] = $mRegular['club_name'];
                    $s['can_select'] = true;
                    $s['is_checked'] = false;
                    $inOtherClubCount++;
                } else {
                    // ยังไม่มีชุมนุมทั่วไป (มีชุมนุมลูกเสืออยู่แล้ว ก็สามารถเพิ่มได้ นักเรียนจะมี 2 ชุมนุม)
                    $s['status_code'] = 'available';
                    $s['can_select'] = true;
                    $s['is_checked'] = true;
                    if ($mScout) {
                        $s['status_text'] = 'พร้อมเพิ่ม (มี ' . $mScout['club_name'] . ')';
                        $s['has_dual_club'] = true;
                        $s['other_club_name'] = $mScout['club_name'];
                    } else {
                        $s['status_text'] = 'พร้อมเพิ่ม';
                    }
                    $availableCount++;
                }
            }
        }
        unset($s);

        return $this->response->setJSON([
            'status' => 'success',
            'students' => $students,
            'summary' => [
                'total' => $total,
                'male' => $maleCount,
                'female' => $femaleCount,
                'available' => $availableCount,
                'already_here' => $alreadyHereCount,
                'in_other_club' => $inOtherClubCount,
            ]
        ]);
    }

    public function ClubsAddStudentToClub()
    {
        try {
            $rules = [
                'club_id' => 'required|numeric',
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON(['status' => 'error', 'message' => $this->validator->getErrors()]);
            }

            $student_ids = $this->request->getVar('student_ids');
            $club_id = $this->request->getVar('club_id');
            $allow_transfer = $this->request->getVar('allow_transfer'); // '1' or '0'

            if (empty($student_ids) || !is_array($student_ids)) {
                return $this->response->setJSON(['status' => 'error', 'message' => ['student_ids' => 'กรุณาเลือกนักเรียนอย่างน้อยหนึ่งคน']]);
            }

            // Check students already active in THIS club
            $alreadyInClub = $this->db->table('tb_club_members')
                ->select('member_student_id')
                ->where('member_club_id', $club_id)
                ->where('member_status', 'active')
                ->whereIn('member_student_id', $student_ids)
                ->get()->getResultArray();
            $alreadyIds = array_column($alreadyInClub, 'member_student_id');

            $toAddIds = array_values(array_diff($student_ids, $alreadyIds));

            if (empty($toAddIds)) {
                return $this->response->setJSON([
                    'status' => 'info',
                    'message' => 'นักเรียนทุกคนที่เลือกอยู่ในชุมนุมนี้เรียบร้อยแล้ว'
                ]);
            }

            // Transfer logic: Remove only from conflicting clubs of the SAME category (scout vs regular)
            $transferredCount = 0;
            $currentClub = $this->db->table('tb_clubs')->where('club_id', $club_id)->get()->getRow();
            if ($currentClub) {
                $isCurrentClubScout = $this->isScoutClub($currentClub->club_name);

                $sameTermClubs = $this->db->table('tb_clubs')
                    ->select('club_id, club_name')
                    ->where('club_year', $currentClub->club_year)
                    ->get()->getResultArray();

                $targetConflictingClubIds = [];
                foreach ($sameTermClubs as $c) {
                    if ((int)$c['club_id'] === (int)$club_id) {
                        continue;
                    }
                    $cIsScout = $this->isScoutClub($c['club_name']);
                    // ถ้าชุมนุมปัจจุบันคือ "ลูกเสือ" -> ย้ายเฉพาะจากชุมนุมลูกเสืออื่น (ไม่ลบชุมนุมทั่วไป)
                    // ถ้าชุมนุมปัจจุบันคือ "ชุมนุมทั่วไป" -> ย้ายเฉพาะจากชุมนุมทั่วไปอื่น (ไม่ลบลูกเสือ)
                    if ($isCurrentClubScout && $cIsScout) {
                        $targetConflictingClubIds[] = (int)$c['club_id'];
                    } else if (!$isCurrentClubScout && !$cIsScout) {
                        $targetConflictingClubIds[] = (int)$c['club_id'];
                    }
                }

                if (!empty($allow_transfer) && !empty($targetConflictingClubIds)) {
                    $this->db->table('tb_club_members')
                        ->whereIn('member_club_id', $targetConflictingClubIds)
                        ->whereIn('member_student_id', $toAddIds)
                        ->delete();
                    $transferredCount = $this->db->affectedRows();
                }

                // Ensure any inactive/cancelled duplicate record in this specific club is cleared before insert
                $this->db->table('tb_club_members')
                    ->where('member_club_id', $club_id)
                    ->whereIn('member_student_id', $toAddIds)
                    ->delete();
            }

            // Correct MySQL DATE format (YYYY-MM-DD)
            $date_join = date('Y-m-d');

            $data = [];
            foreach ($toAddIds as $sid) {
                $data[] = [
                    'member_club_id'    => $club_id,
                    'member_student_id' => $sid,
                    'member_join_date'  => $date_join,
                    'member_role'       => 'Member',
                    'member_status'     => 'active',
                ];
            }

            // เพิ่มนักเรียนเข้าชุมนุม
            $result = $this->db->table('tb_club_members')->insertBatch($data);

            if ($result) {
                return $this->response->setJSON([
                    'status'            => 'success',
                    'added_count'       => count($toAddIds),
                    'skipped_count'     => count($alreadyIds),
                    'transferred_count' => $transferredCount,
                    'message'           => 'เพิ่มนักเรียนเข้าชุมนุมเรียบร้อยแล้วจำนวน ' . count($toAddIds) . ' คน'
                ]);
            } else {
                return $this->response->setJSON(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'ClubsAddStudentToClub error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage()
            ]);
        }
    }

    public function ClubsTbShowStudentList()
    {
        $club_id = $this->request->getGet('club_id');

        $query = $this->db->table('tb_club_members')
                        ->select('
                            CONCAT_WS(" ", StudentPrefix, StudentFirstName, StudentLastName) AS Fullname,
                            tb_students.StudentCode,
                            tb_students.StudentID,
                            tb_students.StudentClass,
                            tb_students.StudentNumber,
                            tb_students.StudentSex,
                            tb_students.StudentPrefix,
                            tb_club_members.member_club_id')
                        ->join('tb_students', 'tb_students.StudentID = tb_club_members.member_student_id')
                        ->where('member_club_id', $club_id)
                        ->where('tb_club_members.member_status', 'active')
                        ->orderBy('tb_students.StudentClass', 'ASC')
                        ->orderBy('CAST(tb_students.StudentNumber AS UNSIGNED)', 'ASC')
                        ->orderBy('tb_students.StudentNumber', 'ASC')
                        ->get();
        return $this->response->setJSON($query->getResultArray());
    }

    public function ClubDeleteStudentToClub()
    {
        $rules = [
            'club_id' => 'required|numeric',
            'student_id' => 'required|numeric',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['status' => 'error', 'message' => $this->validator->getErrors()]);
        }

        $club_id = $this->request->getVar('club_id');
        $student_id = $this->request->getVar('student_id');

        // ลบข้อมูลนักเรียนออกจากชุมนุม
        $this->db->table('tb_club_members')
                ->where('member_club_id', $club_id)
                ->where('member_student_id', $student_id)
                ->delete();

        if ($this->db->affectedRows() > 0) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'ลบนักเรียนออกจากชุมนุมแล้ว']);
        } else {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่สามารถลบข้อมูลได้']);
        }
    }

    public function ClubBatchDeleteStudents()
    {
        $club_id = $this->request->getVar('club_id');
        $student_ids = $this->request->getVar('student_ids');

        if (empty($club_id) || empty($student_ids) || !is_array($student_ids)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ข้อมูลไม่ถูกต้อง']);
        }

        $this->db->table('tb_club_members')
                ->where('member_club_id', $club_id)
                ->whereIn('member_student_id', $student_ids)
                ->delete();

        return $this->response->setJSON([
            'status' => 'success',
            'deleted_count' => $this->db->affectedRows(),
            'message' => 'ลบรายชื่อนักเรียนออกจากชุมนุมเรียบร้อยแล้ว'
        ]);
    }

    //------------------------ แดชบอร์ด --------------------------
    // ดูนักเรียนลงทะเบียน
    public function ClubGetClassroom()
    {
        $query = $this->db->table('tb_students')
                        ->select('StudentClass')
                        ->distinct()
                        ->where('StudentStatus', '1/ปกติ')
                        ->orderBy('StudentClass', 'ASC')
                        ->get();
        $classrooms = $query->getResultArray();

        return $this->response->setJSON(['classrooms' => $classrooms]);
    }

    public function ClubGetStudentRegisterClub()
    {
        try {
            $data = $this->AllData();
            $activeYear = $data['CheckOnoffClubParsed'][0];
            $activeTerm = $data['CheckOnoffClubParsed'][1];

            $builder = $this->db->table('tb_students')
                            ->select('
                                IFNULL(tb_clubs.club_name, "ยังไม่ได้เลือกชุมนุม") AS club_name,
                                tb_students.StudentClass,
                                tb_students.StudentCode,
                                tb_students.StudentNumber,
                                CONCAT_WS(" ", StudentPrefix, StudentFirstName, StudentLastName) AS Fullname
                            ')
                            ->join('tb_club_members', 'tb_club_members.member_student_id = tb_students.StudentID 
                                AND tb_club_members.member_status = "active" 
                                AND tb_club_members.member_club_id IN (
                                    SELECT club_id FROM tb_clubs WHERE club_year = '.$this->db->escape($activeYear).'
                                )', 'left', false)
                            ->join('tb_clubs', 'tb_club_members.member_club_id = tb_clubs.club_id', 'left');
            
            $builder->where('tb_students.StudentStatus', '1/ปกติ');
            $builder->orderBy('tb_students.StudentClass', 'ASC');
            $builder->orderBy('tb_students.StudentNumber', 'ASC');
            $query = $builder->get();
            return $this->response->setJSON(['data' => $query->getResultArray()]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function ClubsStudentRegistrationPage()
    {
        $data['title'] = "ข้อมูลนักเรียนที่ลงทะเบียนชุมนุม";
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();
        
        return view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsStudentRegistration', $data);
    }

    // ตั้งค่าปีการศึกษา
    public function ClubSetOnoffYear()
    {
        

        $c_onoff_term = $this->request->getPost('c_onoff_term');
        $c_onoff_year = $this->request->getPost('c_onoff_year');
       
        $builder = $this->db->table('tb_club_onoff');
        $existingConfig = $builder->where('c_onoff_for', 'active_config')->get()->getRow();
      
        //print_r($existingConfig); exit();
        $dataToSave = [
            'c_onoff_year' => $c_onoff_year,
            'c_onoff_term' => $c_onoff_term
        ];
        

        if ($existingConfig) {
            $result = $builder->where('c_onoff_for', 'active_config')->update($dataToSave);
        } else {
            $dataToSave['c_onoff_for'] = 'active_config';
            $dataToSave['c_onoff_status'] = 1; // Default to active
            $result = $builder->insert($dataToSave);
        }
        
        if ($result) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'บันทึกข้อมูลสำเร็จ']);
        } else {
            return $this->response->setJSON(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล']);
        }
    }

    // ตั้งค่าวันลงทะเบียน
    public function ClubSetDateRegister()
    {
        // แปลงชื่อเดือนจากภาษาไทยเป็นภาษาอังกฤษ
        $thaiMonthFull = [
            'มกราคม' => 'January', 'กุมภาพันธ์' => 'February', 'มีนาคม' => 'March', 'เมษายน' => 'April',
            'พฤษภาคม' => 'May', 'มิถุนายน' => 'June', 'กรกฎาคม' => 'July', 'สิงหาคม' => 'August',
            'กันยายน' => 'September', 'ตุลาคม' => 'October', 'พฤศจิกายน' => 'November', 'ธันวาคม' => 'December',
        ];

        $c_onoff_regisstart = $this->request->getPost('c_onoff_regisstart');
        $c_onoff_regisend = $this->request->getPost('c_onoff_regisend');

        log_message('debug', 'Incoming c_onoff_regisstart: ' . $c_onoff_regisstart); // Debug log
        log_message('debug', 'Incoming c_onoff_regisend: ' . $c_onoff_regisend); // Debug log

        $dateString1 = strtr($c_onoff_regisstart, $thaiMonthFull);
        log_message('debug', 'After strtr c_onoff_regisstart: ' . $dateString1); // Debug log
        $start = \DateTime::createFromFormat('d F Y H:i', $dateString1);
        
        $dateString2 = strtr($c_onoff_regisend, $thaiMonthFull);
        log_message('debug', 'After strtr c_onoff_regisend: ' . $dateString2); // Debug log
        $end = \DateTime::createFromFormat('d F Y H:i', $dateString2);
        
        if ($start === false || $end === false) {
            log_message('error', 'DateTime::createFromFormat failed for start: ' . ($start === false ? 'true' : 'false') . ' and end: ' . ($end === false ? 'true' : 'false')); // Debug log
            return $this->response->setJSON(['status' => 'error', 'message' => 'รูปแบบวันที่ไม่ถูกต้อง']);
        }

        $start1 = $start->format('Y-m-d H:i:s');
        $end1 = $end->format('Y-m-d H:i:s');

        // Get active year and term from active_config
        $activeConfig = $this->db->table('tb_club_onoff')
                                  ->select('c_onoff_year, c_onoff_term')
                                  ->where('c_onoff_for', 'active_config')
                                  ->get()->getRow();
        
        if (empty($activeConfig)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่พบการตั้งค่าปีการศึกษา']);
        }
        
        $activeYear = $activeConfig->c_onoff_year;
        $activeTerm = $activeConfig->c_onoff_term;

        // Update student registration dates for active year/term
        $result = $this->db->table('tb_club_onoff')
                           ->where('c_onoff_for', 'student')
                           ->where('c_onoff_year', $activeYear)
                           ->where('c_onoff_term', $activeTerm)
                           ->update(['c_onoff_regisstart' => $start1, 'c_onoff_regisend' => $end1]);
        
        if ($result) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'บันทึกข้อมูลสำเร็จ']);
        } else {
            return $this->response->setJSON(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล']);
        }
    }

    //-----------------------------  ข้อมูลพื้นฐานระบบ ------------------------------
    public function ClubGetWeeksToUpdate()
    {
        log_message('debug', 'ClubGetWeeksToUpdate method called.');
        $CheckYear = $this->db->table('tb_club_onoff')->where('c_onoff_for', 'active_config')->get()->getRow();
        
        if (empty($CheckYear) || empty($CheckYear->c_onoff_year) || empty($CheckYear->c_onoff_term)) {
            log_message('error', 'ClubGetWeeksToUpdate: tb_club_onoff is empty or year/term is not set.');
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่พบปีการศึกษาหรือภาคเรียนสำหรับชุมนุม']);
        }
        $raw_year = $CheckYear->c_onoff_year;
        // Extract only the year part
        if (strpos($raw_year, '/') !== false) {
            $parts = explode('/', $raw_year);
            $academicYear = end($parts);
        } else {
            $academicYear = $raw_year;
        }
        log_message('debug', 'ClubGetWeeksToUpdate: c_onoff_year is ' . $academicYear . ' and c_onoff_term is ' . $CheckYear->c_onoff_term);
        $academicTerm = $CheckYear->c_onoff_term;

        $weeks = $this->db->table('tb_club_settings_schedule')
                        ->select('tcs_schedule_id, tcs_start_date, tcs_week_number, tcs_week_status, tcs_academic_trem')
                        ->where('tcs_academic_year', $academicYear)
                        ->where('tcs_academic_trem', $academicTerm)
                        ->orderBy('tcs_week_number', 'ASC')
                        ->get()->getResultArray();
        
        if (! empty($weeks)) {
            log_message('debug', 'ClubGetWeeksToUpdate: Found ' . count($weeks) . ' weeks.');
            
            // tcs_start_date is DATE column (Y-m-d format) - send directly to frontend
            $formattedWeeks = $weeks;

            return $this->response->setJSON(['status' => 'success', 'data' => $formattedWeeks]);
        } else {
            log_message('debug', 'ClubGetWeeksToUpdate: No weeks found for academic year ' . $academicYear . ' term ' . $academicTerm);
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่มีข้อมูล']);
        }
    }

    public function ClubCreateWeeks()
    {
        log_message('debug', 'ClubCreateWeeks method called.');
        $CheckYear = $this->db->table('tb_club_onoff')->where('c_onoff_for', 'active_config')->get()->getRow();
        
        if (empty($CheckYear) || empty($CheckYear->c_onoff_year) || empty($CheckYear->c_onoff_term)) {
            log_message('error', 'ClubCreateWeeks: tb_club_onoff is empty or year/term is not set.');
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่พบปีการศึกษาหรือภาคเรียนสำหรับชุมนุม']);
        }
        $raw_year = $CheckYear->c_onoff_year;
        // Extract only the year part
        if (strpos($raw_year, '/') !== false) {
            $parts = explode('/', $raw_year);
            $academicYear = end($parts);
        } else {
            $academicYear = $raw_year;
        }
        log_message('debug', 'ClubCreateWeeks: c_onoff_year is ' . $academicYear . ' and c_onoff_term is ' . $CheckYear->c_onoff_term);
        $academicTerm = $CheckYear->c_onoff_term;

        try {
            $CheckYeaDuplicater = $this->db->table('tb_club_settings_schedule')
                                            ->where('tcs_academic_year', $academicYear)
                                            ->where('tcs_academic_trem', $academicTerm)
                                            ->get()->getRow();

            if (! $CheckYeaDuplicater) {
                log_message('debug', 'ClubCreateWeeks: No existing weeks found, creating new ones.');
                $data = [];
                for ($i = 0; $i < 20; $i++) {
                    $data[] = [
                        'tcs_academic_year' => $academicYear,
                        'tcs_academic_trem' => $academicTerm,
                        'tcs_week_number'   => $i + 1,
                        'tcs_week_status'   => 'เปิด',
                        'tcs_start_date'    => date('Y-m-d'), // ใส่วันที่ปัจจุบันเป็นค่าเริ่มต้น (DATE column)
                    ];
                }

                // บันทึกข้อมูล
                $this->db->table('tb_club_settings_schedule')->insertBatch($data);
                log_message('debug', 'ClubCreateWeeks: Successfully inserted 20 weeks.');

                return $this->response->setJSON(['status' => 'success', 'message' => 'เพิ่มข้อมูลสัปดาห์สำเร็จ']);
            } else {
                log_message('debug', 'ClubCreateWeeks: Weeks already exist for academic year ' . $academicYear . ' term ' . $academicTerm);
                return $this->response->setJSON(['status' => 'success', 'message' => 'เคยเพิ่มข้อมูลแล้ว']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'ClubCreateWeeks error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function ClubUpdateSchedule()
    {
        $rules = [
            'id' => 'required|numeric',
            'date' => 'required|valid_date[Y-m-d]', // Assuming date is in Y-m-d format
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['status' => 'error', 'message' => $this->validator->getErrors()]);
        }

        $CheckYear = $this->db->table('tb_club_onoff')->where('c_onoff_for', 'active_config')->get()->getRow();
        
        if (empty($CheckYear) || empty($CheckYear->c_onoff_year) || empty($CheckYear->c_onoff_term)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่พบปีการศึกษาหรือภาคเรียนสำหรับชุมนุม']);
        }
        $raw_year = $CheckYear->c_onoff_year;
        // Extract only the year part
        if (strpos($raw_year, '/') !== false) {
            $parts = explode('/', $raw_year);
            $academicYear = end($parts);
        } else {
            $academicYear = $raw_year;
        }

        $id = $this->request->getPost('id'); // รับค่า ID
        $date = $this->request->getPost('date'); // รับค่าวันที่ใหม่ในรูปแบบ Y-m-d

        // tcs_start_date is DATE column - save in Y-m-d format directly
        $formatted_date = $date; // Already in Y-m-d from input type="date"

        $result = $this->db->table('tb_club_settings_schedule')
                            ->where('tcs_academic_year', $academicYear)
                            ->where('tcs_academic_trem', $CheckYear->c_onoff_term)
                            ->where('tcs_schedule_id', $id)
                            ->update(['tcs_start_date' => $formatted_date]); // อัปเดตวันที่เป็น พ.ศ.

            if ($result) {
                return $this->response->setJSON(['status' => 'success']);
            } else {
                return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตได้']);
            }
    }

    public function ClubUpdateStatus()
    {
        if ($this->request->isAJAX()) {
            $id = $this->request->getPost('id');
            $status = $this->request->getPost('status');

            if (!empty($id) && in_array($status, ['เปิด', 'ปิด'])) {
                $result = $this->db->table('tb_club_settings_schedule')
                                   ->where('tcs_schedule_id', $id)
                                   ->update(['tcs_week_status' => $status]);
                if ($result) {
                    return $this->response->setJSON(['status' => 'success']);
                }
            }
            return $this->response->setJSON(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะได้']);
        }
        return redirect()->to(base_url());
    }


    public function ClubGetAcademicYears()
    {
        $activeConfig = $this->db->table('tb_club_onoff')
                                ->select('c_onoff_year')
                                ->where('c_onoff_for', 'active_config')
                                ->get()->getRow();

        $academicYears = [];
        $currentYear = date('Y') + 543; // Default to current Buddhist year

        if ($activeConfig && !empty($activeConfig->c_onoff_year)) {
            $raw_year = $activeConfig->c_onoff_year;
            // Extract only the year part
            if (strpos($raw_year, '/') !== false) {
                $parts = explode('/', $raw_year);
                $activeYear = end($parts);
            } else {
                $activeYear = $raw_year;
            }
            $currentYear = (int)$activeYear;
        }
        
        // Add the current active year and the next year to the list
        $academicYears[] = $currentYear;
        $academicYears[] = $currentYear + 1;
        
        sort($academicYears); // Sort years in ascending order
        return $this->response->setJSON($academicYears);
    }

    // ===================== รายงานผลชุมนุม =====================

    /**
     * แสดงหน้ารายงานผลการประเมินชุมนุม (ผ่าน/ไม่ผ่าน)
     */
    public function ClubsReport()
    {
        $data['title'] = 'รายงานผลการประเมินชุมนุม';
        $data['is_scout_page'] = false;
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();

        // ดึงปีการศึกษาจาก tb_clubs
        $data['AcademicYears'] = $this->db->table('tb_clubs')
            ->select('club_year')
            ->where('club_year IS NOT NULL')
            ->groupBy('club_year')
            ->orderBy('club_year', 'DESC')
            ->get()->getResult();

        // ดึงปีปัจจุบันจาก club_onoff
        $activeConfig = $this->db->table('tb_club_onoff')
            ->select('c_onoff_year, c_onoff_term')
            ->where('c_onoff_for', 'active_config')
            ->get()->getRow();
        $data['currentYear'] = $activeConfig->c_onoff_year ?? get_selected_year_only();
        $data['currentTerm'] = $activeConfig->c_onoff_term ?? get_selected_term_only();

        // ดึงรายชื่อชุมนุมทั้งหมดของปี/เทอมปัจจุบัน (ชุมนุมทั่วไป)
        $clubQuery = $this->db->table('tb_clubs')
            ->select('club_id, club_name')
            ->where('club_year', $data['currentYear']);
        if ($data['currentTerm'] && $data['currentTerm'] !== 'all') {
            $clubQuery->groupStart()
                      ->where('club_trem', $data['currentTerm'])
                      ->orWhere('club_trem', 'ALL')
                      ->orWhere('club_trem', '1')
                      ->orWhere('club_trem IS NULL')
                      ->orWhere('club_trem', '')
                      ->groupEnd();
        }
        $allClubs = $clubQuery->orderBy('club_name', 'ASC')->get()->getResult();

        $data['Clubs'] = array_values(array_filter($allClubs, function($c) {
            return !$this->isScoutClub($c->club_name);
        }));

        echo view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsReport', $data);
    }

    /**
     * แสดงหน้ารายงานผลการประเมินกิจกรรมลูกเสือ - เนตรนารี
     */
    public function ScoutReport()
    {
        $data['title'] = 'รายงานผลการประเมินกิจกรรมลูกเสือ - เนตรนารี';
        $data['is_scout_page'] = true;
        $data['SchoolYear'] = $this->db->table('tb_schoolyear')->get()->getRow();
        $data['checkOnOff'] = $this->db->table('tb_register_onoff')->select('*')->get()->getResult();

        // ดึงปีการศึกษาจาก tb_clubs
        $data['AcademicYears'] = $this->db->table('tb_clubs')
            ->select('club_year')
            ->where('club_year IS NOT NULL')
            ->groupBy('club_year')
            ->orderBy('club_year', 'DESC')
            ->get()->getResult();

        // ดึงปีปัจจุบันจาก club_onoff
        $activeConfig = $this->db->table('tb_club_onoff')
            ->select('c_onoff_year, c_onoff_term')
            ->where('c_onoff_for', 'active_config')
            ->get()->getRow();
        $data['currentYear'] = $activeConfig->c_onoff_year ?? get_selected_year_only();
        $data['currentTerm'] = $activeConfig->c_onoff_term ?? get_selected_term_only();

        // ดึงเฉพาะกิจกรรมลูกเสือ-เนตรนารีของปี/เทอมปัจจุบัน
        $scoutQuery = $this->db->table('tb_clubs')
            ->select('club_id, club_name')
            ->where('club_year', $data['currentYear']);
        if ($data['currentTerm'] && $data['currentTerm'] !== 'all') {
            $scoutQuery->groupStart()
                       ->where('club_trem', $data['currentTerm'])
                       ->orWhere('club_trem', 'ALL')
                       ->orWhere('club_trem', '1')
                       ->orWhere('club_trem IS NULL')
                       ->orWhere('club_trem', '')
                       ->groupEnd();
        }
        $allClubs = $scoutQuery->orderBy('club_name', 'ASC')->get()->getResult();

        $data['Clubs'] = array_values(array_filter($allClubs, function($c) {
            return $this->isScoutClub($c->club_name);
        }));

        echo view('admin/Academic/AdminDevelopStudents/Clubs/AdminClubsReport', $data);
    }

    /**
     * Helper: กรองประเภทกิจกรรม (ชุมนุมทั่วไป VS ลูกเสือ-เนตรนารี) ใน Query Builder
     */
    protected function applyActivityTypeFilter($builder, string $activityType, string $column = 'c.club_name')
    {
        $scoutKeywords = ['ลูกเสือ', 'เนตรนารี', 'ยุวกาชาด', 'ผู้บำเพ็ญประโยชน์', 'นศท', 'รักษาดินแดน'];
        if ($activityType === 'scout') {
            $builder->groupStart();
            foreach ($scoutKeywords as $i => $kw) {
                if ($i === 0) {
                    $builder->like($column, $kw);
                } else {
                    $builder->orLike($column, $kw);
                }
            }
            $builder->groupEnd();
        } else if ($activityType === 'club') {
            $builder->groupStart();
            foreach ($scoutKeywords as $kw) {
                $builder->notLike($column, $kw);
            }
            $builder->groupEnd();
        }
        return $builder;
    }

    /**
     * AJAX: ดึงรายชื่อกิจกรรมตามปี/เทอมและประเภทกิจกรรม (สำหรับ Dropdown หน้ารายงาน)
     */
    public function ClubGetClubsByYearTerm()
    {
        $year = $this->request->getVar('year');
        $term = $this->request->getVar('term');
        $activityType = $this->request->getVar('activity_type') ?? 'club';

        $builder = $this->db->table('tb_clubs')
            ->select('club_id, club_name')
            ->where('club_year', $year);

        if ($term && $term !== 'all') {
            $builder->groupStart()
                    ->where('club_trem', $term)
                    ->orWhere('club_trem', 'ALL')
                    ->orWhere('club_trem', '1')
                    ->orWhere('club_trem IS NULL')
                    ->orWhere('club_trem', '')
                    ->groupEnd();
        }

        $this->applyActivityTypeFilter($builder, $activityType, 'club_name');

        $clubs = $builder->orderBy('club_name', 'ASC')->get()->getResult();

        return $this->response->setJSON([
            'status' => 'success',
            'clubs' => $clubs
        ]);
    }

    /**
     * AJAX: ดึงข้อมูลรายงานผลชุมนุม
     */
    public function ClubReportData()
    {
        try {
            $year   = $this->request->getPost('year');
            $term   = $this->request->getPost('term');
            $clubId = $this->request->getPost('club_id');
            $activityType = $this->request->getPost('activity_type') ?? ($this->request->getPost('is_scout') == '1' ? 'scout' : 'club');

            // 1. ดึงสมาชิกชุมนุม
            $builder = $this->db->table('tb_club_members AS m')
                ->select('
                    m.member_student_id,
                    m.member_club_id,
                    s.StudentCode AS student_code,
                    s.StudentPrefix AS student_prefix,
                    s.StudentFirstName AS student_firstname,
                    s.StudentLastName AS student_lastname,
                    s.StudentClass AS student_class,
                    c.club_name,
                    c.club_faculty_advisor
                ')
                ->join('tb_students AS s', 's.StudentID = m.member_student_id', 'left')
                ->join('tb_clubs AS c', 'c.club_id = m.member_club_id', 'left')
                ->where('c.club_year', $year)
                ->where('m.member_status', 'active');

            if ($term && $term !== 'all') {
                $builder->groupStart()
                        ->where('c.club_trem', $term)
                        ->orWhere('c.club_trem', 'ALL')
                        ->orWhere('c.club_trem', '1')
                        ->orWhere('c.club_trem IS NULL')
                        ->orWhere('c.club_trem', '')
                        ->groupEnd();
            }

            if ($clubId && $clubId !== 'all') {
                $builder->where('m.member_club_id', $clubId);
            } else {
                $this->applyActivityTypeFilter($builder, $activityType, 'c.club_name');
            }

            $builder->orderBy('c.club_name', 'ASC')
                    ->orderBy('s.StudentClass', 'ASC')
                    ->orderBy('s.StudentNumber', 'ASC');

            $members = $builder->get()->getResult();

            // 2. ดึงหน้าผลประเมินสรุป
            $evalData = [];
            $sumQuery = $this->db->table('tb_club_student_summary')
                ->select('student_id, club_id, objective_result')
                ->where('academic_year', $year)
                ->where('academic_term', $term);
            if ($clubId && $clubId !== 'all') {
                $sumQuery->where('club_id', $clubId);
            }
            $summaries = $sumQuery->get()->getResult();

            foreach ($summaries as $s) {
                $key = trim($s->student_id) . '|' . $s->club_id;
                $val = trim((string)$s->objective_result);
                if ($val !== '') {
                    $evalData[$key] = $val;
                }
            }

            // 3. ดึงความก้าวหน้า (เช็คเงื่อนไข: 0 แม้แต่ตัวเดียว คือ ไม่ผ่าน)
            $progQuery = $this->db->table('tb_club_student_progress AS p')
                ->select('p.student_id, p.club_id, p.status')
                ->join('tb_clubs AS c', 'c.club_id = p.club_id')
                ->where('c.club_year', $year);

            if ($term && $term !== 'all') {
                $progQuery->groupStart()
                          ->where('c.club_trem', $term)
                          ->orWhere('c.club_trem', 'ALL')
                          ->orWhere('c.club_trem', '1')
                          ->orWhere('c.club_trem IS NULL')
                          ->orWhere('c.club_trem', '')
                          ->groupEnd();
            }
            if ($clubId && $clubId !== 'all') {
                $progQuery->where('p.club_id', $clubId);
            }
            $progresses = $progQuery->get()->getResult();
            
            // ประมวลผลความก้าวหน้า
            $progFail = []; // เก็บคนที่ตก (มี 0)
            $progPass = []; // เก็บคนที่ผ่านทุกตัว (หรืออย่างน้อยมี 1 แต่ไม่มี 0)
            foreach ($progresses as $p) {
                $key = trim($p->student_id) . '|' . $p->club_id;
                if ($p->status == 0) {
                    $progFail[$key] = true;
                } else {
                    $progPass[$key] = true;
                }
            }
            
            // อัปเดต evalData: ถ้าตกใน progress ให้บังคับเป็น มผ ทันที (Override Summary)
            foreach ($progFail as $key => $ignore) {
                $evalData[$key] = 'มผ';
            }
            // ถ้าไม่มีใน evalData และไม่มีใน progFail แต่มีใน progPass ให้ถือว่า ผ่าน
            foreach ($progPass as $key => $ignore) {
                if (!isset($evalData[$key])) {
                    $evalData[$key] = 'ผ';
                }
            }

            // 4. ดึงข้อมูลครูที่ปรึกษา (แตก pipe แยกคน)
            $advisorMap = [];
            $allAdvisorIds = [];
            foreach ($members as $m) {
                if ($m->club_faculty_advisor) {
                    $ids = explode('|', $m->club_faculty_advisor);
                    $allAdvisorIds = array_merge($allAdvisorIds, $ids);
                }
            }
            $allAdvisorIds = array_unique(array_filter($allAdvisorIds));
            
            if (!empty($allAdvisorIds)) {
                $advisors = $this->DBpersonnel->table('tb_personnel')
                    ->select('pers_id, pers_prefix, pers_firstname, pers_lastname')
                    ->whereIn('pers_id', $allAdvisorIds)
                    ->get()->getResult();
                foreach ($advisors as $adv) {
                    $advisorMap[$adv->pers_id] = $adv->pers_prefix . $adv->pers_firstname . ' ' . $adv->pers_lastname;
                }
            }

            // 5. สรุปข้อมูลรายคน
            $data = [];
            $passCount = 0; $failCount = 0; $pendingCount = 0;

            foreach ($members as $m) {
                $cid = $m->member_club_id;
                $keyID = trim($m->member_student_id) . '|' . $cid;
                $keyCode = trim($m->student_code) . '|' . $cid;

                $res = $evalData[$keyID] ?? ($evalData[$keyCode] ?? '');
                $resultCode = '';

                if ((string)$res !== '') {
                    $resStr = trim((string)$res);
                    // ตรวจสอบผลประเมิน (แก้ไขเพื่อไม่ให้ มผ ไปติดใน ผ)
                    if ($resStr === 'มผ' || $resStr === '0' || $res === 0 || preg_match('/ไม่ผ่าน/u', $resStr)) {
                        $resultCode = 'มผ'; $failCount++;
                    } elseif ($resStr === 'ผ' || $resStr === '1' || preg_match('/ผ่าน|ดี/u', $resStr)) {
                        $resultCode = 'ผ'; $passCount++;
                    } else {
                        $pendingCount++;
                    }
                } else {
                    $pendingCount++;
                }

                // สรุปชื่อครูที่ปรึกษา
                $advNames = [];
                if ($m->club_faculty_advisor) {
                    $ids = explode('|', $m->club_faculty_advisor);
                    foreach ($ids as $id) {
                        if (isset($advisorMap[$id])) {
                            $advNames[] = $advisorMap[$id];
                        }
                    }
                }

                $data[] = [
                    'student_code'      => $m->student_code,
                    'student_prefix'    => $m->student_prefix,
                    'student_firstname' => $m->student_firstname,
                    'student_lastname'  => $m->student_lastname,
                    'student_class'     => $m->student_class,
                    'club_name'         => $m->club_name,
                    'advisor_name'      => !empty($advNames) ? implode(', ', $advNames) : '-',
                    'result'            => $resultCode
                ];
            }

            return $this->response->setJSON([
                'status'  => 'success',
                'data'    => $data,
                'summary' => [
                    'total' => count($data), 'pass' => $passCount, 'fail' => $failCount, 'pending' => $pendingCount
                ]
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX: ดึงข้อมูลรายงานบันทึกการมาเรียนชุมนุม
     * ข้อมูลจาก tb_club_recoed_activity (tcra_ma, tcra_khad, tcra_rapwy, tcra_rakic เก็บเป็น comma-separated StudentIDs)
     */
    public function ClubAttendanceReportData()
    {
        try {
            $year   = $this->request->getPost('year');
            $term   = $this->request->getPost('term');
            $clubId = $this->request->getPost('club_id');
            $activityType = $this->request->getPost('activity_type') ?? ($this->request->getPost('is_scout') == '1' ? 'scout' : 'club');

            // ดึงสัปดาห์ทั้งหมดของปี/เทอมนี้
            $weeks = $this->db->table('tb_club_settings_schedule')
                ->select('tcs_schedule_id, tcs_week_number, tcs_start_date, tcs_week_status')
                ->where('tcs_academic_year', $year)
                ->where('tcs_academic_trem', $term)
                ->orderBy('tcs_week_number', 'ASC')
                ->get()->getResult();

            // ดึงสมาชิกชุมนุม
            $memberBuilder = $this->db->table('tb_club_members AS m')
                ->select('m.member_student_id, s.StudentPrefix, s.StudentFirstName, s.StudentLastName, s.StudentClass, s.StudentNumber, c.club_name, c.club_id')
                ->join('tb_students AS s', 'CAST(s.StudentID AS UNSIGNED) = m.member_student_id', 'left')
                ->join('tb_clubs AS c', 'c.club_id = m.member_club_id', 'left')
                ->where('c.club_year', $year)
                ->where('m.member_status', 'active');

            if ($term && $term !== 'all') {
                $memberBuilder->groupStart()
                              ->where('c.club_trem', $term)
                              ->orWhere('c.club_trem', 'ALL')
                              ->orWhere('c.club_trem', '1')
                              ->orWhere('c.club_trem IS NULL')
                              ->orWhere('c.club_trem', '')
                              ->groupEnd();
            }

            if ($clubId && $clubId !== 'all') {
                $memberBuilder->where('m.member_club_id', $clubId);
            } else {
                $this->applyActivityTypeFilter($memberBuilder, $activityType, 'c.club_name');
            }

            $memberBuilder->orderBy('c.club_name', 'ASC')
                          ->orderBy('s.StudentClass', 'ASC')
                          ->orderBy('CAST(s.StudentNumber AS UNSIGNED)', 'ASC');

            $members = $memberBuilder->get()->getResult();

            // ดึงข้อมูลการเช็คชื่อ
            $actBuilder = $this->db->table('tb_club_record_activity AS a')
                ->select('a.tcra_club_id, a.trca_schedule_id, a.tcra_ma, a.tcra_khad, a.tcra_rapwy, a.tcra_rakic')
                ->join('tb_club_settings_schedule AS ss', 'ss.tcs_schedule_id = a.trca_schedule_id', 'left')
                ->where('ss.tcs_academic_year', $year)
                ->where('ss.tcs_academic_trem', $term);

            if ($clubId && $clubId !== 'all') {
                $actBuilder->where('a.tcra_club_id', $clubId);
            }

            $activities = $actBuilder->get()->getResult();

            // สร้าง map [club_id][schedule_id] => { ma:[], khad:[], ... }
            $actMap = [];
            $checkedSchedules = [];
            foreach ($activities as $act) {
                $cid = $act->tcra_club_id;
                $sid = $act->trca_schedule_id;
                $checkedSchedules[$sid] = true;

                $actMap[$cid][$sid] = [
                    'ma'    => array_map('trim', array_filter(explode(',', $act->tcra_ma ?? ''))),
                    'khad'  => array_map('trim', array_filter(explode(',', $act->tcra_khad ?? ''))),
                    'rapwy' => array_map('trim', array_filter(explode(',', $act->tcra_rapwy ?? ''))),
                    'rakic' => array_map('trim', array_filter(explode(',', $act->tcra_rakic ?? ''))),
                ];
            }

            // สร้างข้อมูลต่อนักเรียน
            $data = [];
            $highAbsent = 0;

            foreach ($members as $m) {
                $studentName = ($m->StudentPrefix ?? '') . ($m->StudentFirstName ?? '') . ' ' . ($m->StudentLastName ?? '');
                $weekly = [];
                $sumMa = 0; $sumKhad = 0; $sumPuay = 0; $sumKij = 0;

                // cast เป็น string เพื่อเทียบกับ explode result
                $studentIdStr = (string) $m->member_student_id;

                foreach ($weeks as $w) {
                    $schedId = $w->tcs_schedule_id;
                    $weekNum = $w->tcs_week_number;
                    $clubAct = $actMap[$m->club_id][$schedId] ?? null;

                    $status = '';
                    if ($clubAct) {
                        if (in_array($studentIdStr, $clubAct['ma'])) {
                            $status = 'มา'; $sumMa++;
                        } elseif (in_array($studentIdStr, $clubAct['khad'])) {
                            $status = 'ขาด'; $sumKhad++;
                        } elseif (in_array($studentIdStr, $clubAct['rapwy'])) {
                            $status = 'ลาป่วย'; $sumPuay++;
                        } elseif (in_array($studentIdStr, $clubAct['rakic'])) {
                            $status = 'ลากิจ'; $sumKij++;
                        }
                    }
                    $weekly[$weekNum] = $status;
                }

                if ($sumKhad >= 3) { $highAbsent++; }

                $data[] = [
                    'student_name'  => trim($studentName),
                    'student_class' => $m->StudentClass ?? '-',
                    'club_name'     => $m->club_name ?? '-',
                    'weekly'        => $weekly,
                    'sum_ma'        => $sumMa,
                    'sum_khad'      => $sumKhad,
                    'sum_puay'      => $sumPuay,
                    'sum_kij'       => $sumKij,
                ];
            }

            // สร้าง weeks array สำหรับ header
            $weeksForHeader = [];
            foreach ($weeks as $w) {
                $weeksForHeader[] = [
                    'week_number' => $w->tcs_week_number,
                    'date'        => $w->tcs_start_date,
                ];
            }

            return $this->response->setJSON([
                'status'  => 'success',
                'data'    => $data,
                'weeks'   => $weeksForHeader,
                'summary' => [
                    'total_students' => count($members),
                    'weeks_total'    => count($weeks),
                    'weeks_checked'  => count($checkedSchedules),
                    'high_absent'    => $highAbsent,
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
                'file'    => $e->getFile() . ':' . $e->getLine(),
                'data'    => [],
                'weeks'   => [],
                'summary' => ['total_students' => 0, 'weeks_total' => 0, 'weeks_checked' => 0, 'high_absent' => 0]
            ]);
        }
    }
}
