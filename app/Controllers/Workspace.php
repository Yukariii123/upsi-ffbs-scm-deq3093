<?php

namespace App\Controllers;

use App\Libraries\Schedule;
use App\Models\BookingModel;
use App\Models\FacilityModel;

class Workspace extends BaseController
{
    public function overview(): string
    {
        $user = $this->portalUser();
        $bookings = model(BookingModel::class);
        $recent = $bookings->records($user)
            ->orderBy('fms_facility_bookings.created_at', 'DESC')
            ->orderBy('fms_facility_bookings.id', 'DESC')->get(5)->getResultArray();
        $decisions = $bookings->records($user)
            ->whereIn('fms_facility_bookings.status', ['Approved', 'Rejected'])
            ->orderBy('fms_facility_bookings.decided_at', 'DESC')
            ->orderBy('fms_facility_bookings.id', 'DESC')->get(5)->getResultArray();

        $today = date('Y-m-d');
        $codes = array_column(model(FacilityModel::class)->select('code')->findAll(), 'code');
        $byFacility = [];
        foreach ($bookings->occupancy($codes, $today, $today) as $booking) {
            $byFacility[$booking['facility_code']][] = $booking;
        }
        $availability = ['Available' => 0, 'Booked' => 0, 'Pending' => 0];
        $openDay = Schedule::timeline([]);
        foreach ($codes as $code) {
            $timeline = isset($byFacility[$code]) ? Schedule::timeline($byFacility[$code]) : $openDay;
            foreach ($timeline['counts'] as $state => $count) {
                $availability[$state] += $count;
            }
        }

        return $this->workspace('workspace/overview', 'Overview', compact('recent', 'decisions', 'availability'));
    }

    public function facilities(): string
    {
        $facilities = model(FacilityModel::class)->orderBy('faculty_code')->orderBy('name')->findAll();

        return $this->workspace('workspace/facilities', 'Facility directory', compact('facilities'));
    }

    public function policies(): string
    {
        return $this->workspace('workspace/policies', 'Policies & rules');
    }
}
