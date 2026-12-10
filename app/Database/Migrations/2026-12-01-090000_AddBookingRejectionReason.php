<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBookingRejectionReason extends Migration
{
    public function up()
    {
        $this->forge->addColumn('fms_facility_bookings', [
            'rejection_reason' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('fms_facility_bookings', 'rejection_reason');
    }
}
