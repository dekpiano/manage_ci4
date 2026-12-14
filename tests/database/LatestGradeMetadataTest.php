<?php

use App\Libraries\GradeAudit;
use CodeIgniter\Database\Config;
use PHPUnit\Framework\TestCase;

final class LatestGradeMetadataTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        if (getenv('GRADE_AUDIT_TEST_DB') !== 'grade_audit_test') {
            self::markTestSkipped('Requires the isolated grade audit test database.');
        }
        $this->db = Config::connect([
            'hostname' => '127.0.0.1', 'username' => 'root', 'password' => '',
            'database' => 'grade_audit_test', 'DBDriver' => 'MySQLi',
            'DBDebug' => true, 'charset' => 'utf8mb4', 'port' => 3306,
        ], false);
        $this->db->query('DROP TABLE IF EXISTS tb_register');
        $this->db->query('DROP TABLE IF EXISTS tb_grade_audit');
        $this->db->query('CREATE TABLE tb_register (StudentID VARCHAR(17), SubjectID INT, RegisterYear VARCHAR(6), Grade VARCHAR(10), Grade_UpdateTime DATETIME, Grade_UserUpdate VARCHAR(55), PRIMARY KEY (StudentID, SubjectID, RegisterYear)) ENGINE=InnoDB');
        $this->db->query('CREATE TABLE tb_grade_audit (id BIGINT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(17), subject_id INT, register_year VARCHAR(6), old_grade VARCHAR(10), new_grade VARCHAR(10), actor_id VARCHAR(55), changed_at DATETIME) ENGINE=InnoDB');
        $this->db->query("INSERT INTO tb_register (StudentID, SubjectID, RegisterYear, Grade) VALUES ('1', 2, '1/2568', '0')");
    }

    public function testLatestGradeEditorAndTimestampAreStoredWithGrade(): void
    {
        $key = ['StudentID' => '1', 'SubjectID' => 2, 'RegisterYear' => '1/2568'];
        self::assertTrue(GradeAudit::update($this->db, $key, ['Grade' => '2'], 'pers_021'));
        self::assertSame('2', $this->db->table('tb_register')->get()->getRow()->Grade);
        $saved = $this->db->table('tb_register')->get()->getRow();
        self::assertSame('pers_021', $saved->Grade_UserUpdate);
        self::assertNotEmpty($saved->Grade_UpdateTime);
        $event = $this->db->table('tb_grade_audit')->get()->getRow();
        self::assertSame('0', $event->old_grade);
        self::assertSame('2', $event->new_grade);
        self::assertSame('pers_021', $event->actor_id);
        self::assertTrue(GradeAudit::update($this->db, $key, ['Grade' => '2'], 'pers_021'));
        self::assertSame(1, $this->db->table('tb_grade_audit')->countAllResults());
    }

    public function testMissingGradeDoesNotCreateAnUpdate(): void
    {
        self::assertFalse(GradeAudit::update($this->db, ['StudentID' => '2', 'SubjectID' => 2, 'RegisterYear' => '1/2568'], ['Grade' => '4'], 'pers_021'));
        self::assertSame('0', $this->db->table('tb_register')->get()->getRow()->Grade);
    }
}
