<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConvertRegisterToInnoDB extends Migration
{
    public function up()
    {
        // The current-grade screen stores the latest editor and timestamp directly on tb_register.
        $engine = $this->db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_register'")->getRow('ENGINE');
        if ($engine !== 'InnoDB') {
            $this->db->query('ALTER TABLE tb_register ENGINE = InnoDB');
        }
        if (!$this->db->tableExists('tb_grade_audit')) {
            $this->forge->addField([
                'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'student_id' => ['type' => 'VARCHAR', 'constraint' => 17],
                'subject_id' => ['type' => 'INT'],
                'register_year' => ['type' => 'VARCHAR', 'constraint' => 6],
                'old_grade' => ['type' => 'VARCHAR', 'constraint' => 10],
                'new_grade' => ['type' => 'VARCHAR', 'constraint' => 10],
                'actor_id' => ['type' => 'VARCHAR', 'constraint' => 55],
                'changed_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['student_id', 'changed_at']);
            $this->forge->createTable('tb_grade_audit');
        }
    }

    public function down()
    {
        // Do not silently downgrade the grade table to a non-transactional engine.
    }
}
