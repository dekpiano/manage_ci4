<?php

namespace App\Controllers\Admin\Academic;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class ConGradeHistory extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $user = session()->get('login_id');
        if (!$user || !$db->table('tb_admin_rloes')->where('admin_rloes_userid', $user)
                ->where('admin_rloes_status', 'superadmin')->countAllResults()) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }
        $query = trim((string) $this->request->getGet('q'));
        $studentId = (string) $this->request->getGet('student');
        $students = [];
        $student = null;
        $grades = [];
        $history = [];
        if ($query !== '') {
            $students = $db->table('tb_students')->select('StudentID, StudentCode, StudentPrefix, StudentFirstName, StudentLastName, StudentClass')
                ->groupStart()->like('StudentCode', $query)->orLike('StudentFirstName', $query)
                ->orLike('StudentLastName', $query)->groupEnd()->orderBy('StudentClass')->limit(100)->get()->getResult();
        }
        if (ctype_digit($studentId)) {
            $student = $db->table('tb_students')->select('StudentID, StudentCode, StudentPrefix, StudentFirstName, StudentLastName, StudentClass')
                ->where('StudentID', $studentId)->get()->getRow();
            if (!$student) {
                throw PageNotFoundException::forPageNotFound();
            }
            $grades = $db->table('tb_register r')
                ->select('r.StudentID, r.SubjectID, r.RegisterYear, r.Grade, r.Grade_UpdateTime, r.Grade_UserUpdate, r.TeacherID, s.SubjectCode, s.SubjectName, p.pers_prefix, p.pers_firstname, p.pers_lastname')
                ->join('tb_subjects s', 's.SubjectID = r.SubjectID', 'left')
                ->join('skjacth_personnel.tb_personnel p', "p.pers_id = COALESCE(NULLIF(r.Grade_UserUpdate, ''), r.TeacherID)", 'left', false)
                ->where('r.StudentID', $studentId)->orderBy('r.RegisterYear', 'DESC')->get()->getResult();
            $history = $db->table('tb_grade_audit a')
                ->select('a.*, s.SubjectCode, s.SubjectName, p.pers_prefix, p.pers_firstname, p.pers_lastname')
                ->join('tb_subjects s', 's.SubjectID = a.subject_id', 'left')
                ->join('skjacth_personnel.tb_personnel p', 'p.pers_id = a.actor_id', 'left')
                ->where('a.student_id', $studentId)->orderBy('a.changed_at', 'DESC')->orderBy('a.id', 'DESC')->get()->getResult();
        }
        return view('admin/Academic/GradeHistory', compact('query', 'students', 'student', 'grades', 'history') + ['title' => 'ตรวจสอบเกรดล่าสุด']);
    }
}
