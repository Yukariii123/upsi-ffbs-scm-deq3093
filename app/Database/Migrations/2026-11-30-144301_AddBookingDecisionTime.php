<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBookingDecisionTime extends Migration
{
    public function up()
    {
        $this->forge->addColumn('fms_facility_bookings', [
            'decided_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('fms_facility_bookings', 'decided_at');
    }
}
