<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookingPortal extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $engine = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];

        $this->forge->addField([
            'id'            => $id,
            'username'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'department'    => ['type' => 'VARCHAR', 'constraint' => 160],
            'role'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'is_demo'       => ['type' => 'BOOLEAN', 'default' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('username');
        $this->forge->createTable('fms_users', false, $engine);

        $this->forge->addField([
            'code'         => ['type' => 'VARCHAR', 'constraint' => 24],
            'faculty_code' => ['type' => 'VARCHAR', 'constraint' => 16],
            'faculty_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 180],
            'campus'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'capacity'     => ['type' => 'VARCHAR', 'constraint' => 48],
            'equipment'    => ['type' => 'VARCHAR', 'constraint' => 255],
        ]);
        $this->forge->addPrimaryKey('code');
        $this->forge->createTable('fms_facilities', false, $engine);

        $this->forge->addField([
            'id'            => $id,
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            'facility_code' => ['type' => 'VARCHAR', 'constraint' => 24],
            'booking_date'  => ['type' => 'DATE'],
            'starts_at'     => ['type' => 'TIME'],
            'ends_at'       => ['type' => 'TIME'],
            'purpose'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'Pending'],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['facility_code', 'booking_date', 'status', 'starts_at']);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addForeignKey('user_id', 'fms_users', 'id');
        $this->forge->addForeignKey('facility_code', 'fms_facilities', 'code');
        $this->forge->createTable('fms_facility_bookings', false, $engine);
    }

    public function down()
    {
        $this->forge->dropTable('fms_facility_bookings', true);
        $this->forge->dropTable('fms_facilities', true);
        $this->forge->dropTable('fms_users', true);
    }
}
