<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Persists the latest grade-entry timestamp and editor with the grade. */
final class GradeAudit
{
    public static function update(BaseConnection $db, array $key, array $data, ?string $actor): bool
    {
        if (empty($actor)) {
            throw new \RuntimeException('Cannot record a grade change without an authenticated user.');
        }

        $db->transBegin();
        try {
            $row = $db->query(
                'SELECT Grade FROM tb_register WHERE StudentID = ? AND SubjectID = ? AND RegisterYear = ? FOR UPDATE',
                [$key['StudentID'], $key['SubjectID'], $key['RegisterYear']]
            )->getRow();
            if (!$row) {
                $db->transRollback();
                return false;
            }
            $data['Grade_UpdateTime'] = date('Y-m-d H:i:s');
            $data['Grade_UserUpdate'] = $actor;
            if (!$db->table('tb_register')->where($key)->update($data)) {
                $db->transRollback();
                return false;
            }
            if ((string) $row->Grade !== (string) $data['Grade']) {
                $db->table('tb_grade_audit')->insert([
                    'student_id' => $key['StudentID'],
                    'subject_id' => $key['SubjectID'],
                    'register_year' => $key['RegisterYear'],
                    'old_grade' => (string) $row->Grade,
                    'new_grade' => (string) $data['Grade'],
                    'actor_id' => $actor,
                    'changed_at' => $data['Grade_UpdateTime'],
                ]);
            }
            if (!$db->transStatus()) {
                $db->transRollback();
                return false;
            }
            return $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
