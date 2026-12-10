<?php

namespace App\Controllers;

use App\Libraries\Schedule;
use App\Models\BookingModel;
use App\Models\FacilityModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

class Calendar extends BaseController
{
    public function index(): string
    {
        $today = new DateTimeImmutable('today');
        $earliest = Schedule::earliestBookingDate($today);
        $selected = Schedule::day($this->queryString('date')) ?? $today;
        $month = $selected->modify('first day of this month');
        $first = $month->modify('-' . $month->format('w') . ' days');
        $monthEnd = $month->modify('last day of this month');
        $last = $monthEnd->modify('+' . (6 - (int) $monthEnd->format('w')) . ' days');

        $allRooms = model(FacilityModel::class)->orderBy('faculty_code')->orderBy('name')->findAll();
        $faculties = array_column($allRooms, 'faculty_name', 'faculty_code');
        $faculty = $this->queryString('faculty');
        $faculty = isset($faculties[$faculty]) ? $faculty : '';
        $rooms = $faculty === '' ? $allRooms : array_filter($allRooms, static fn ($room) => $room['faculty_code'] === $faculty);
        $roomOptions = array_column($rooms, null, 'code');
        $facility = $this->queryString('facility');
        $facility = isset($roomOptions[$facility]) ? $facility : '';
        if ($facility !== '') {
            $rooms = [$roomOptions[$facility]];
        }

        $occupancy = model(BookingModel::class)->occupancy(
            array_column($rooms, 'code'),
            $first->format('Y-m-d'),
            $last->format('Y-m-d')
        );
        $byDateAndRoom = [];
        foreach ($occupancy as $booking) {
            $byDateAndRoom[$booking['booking_date']][$booking['facility_code']][] = $booking;
        }

        $days = [];
        $selectedPeriods = [];
        $openDay = Schedule::timeline([]);
        for ($day = $first; $day <= $last; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $counts = ['Available' => 0, 'Booked' => 0, 'Pending' => 0];
            foreach ($rooms as $room) {
                $code = $room['code'];
                $timeline = isset($byDateAndRoom[$date][$code])
                    ? Schedule::timeline($byDateAndRoom[$date][$code])
                    : $openDay;
                foreach ($timeline['counts'] as $state => $count) {
                    $counts[$state] += $count;
                }
                if ($day == $selected) {
                    $selectedPeriods[$code] = $timeline;
                }
            }
            $days[$date] = ['day' => $day, 'counts' => $counts];
        }

        return $this->workspace('workspace/calendar', 'Availability calendar', compact(
            'today', 'earliest', 'selected', 'month', 'days', 'selectedPeriods', 'faculties', 'faculty', 'facility', 'rooms', 'roomOptions'
        ));
    }

    public function availability(): ResponseInterface
    {
        $month = Schedule::day($this->queryString('month') . '-01');
        $code = $this->queryString('facility');
        $facility = $code !== '' && strlen($code) <= 24 ? model(FacilityModel::class)->find($code) : null;
        if ($month === null || $facility === null) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid facility and month.']);
        }

        $bookings = model(BookingModel::class);
        $last = $month->modify('last day of this month');
        $byDate = [];
        foreach ($bookings->occupancy(
            [$facility['code']], $month->format('Y-m-d'), $last->format('Y-m-d'), $this->excludedBooking($bookings)
        ) as $booking) {
            $byDate[$booking['booking_date']][] = $booking;
        }

        $days = [];
        $openDay = Schedule::timeline([]);
        for ($day = $month; $day <= $last; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $days[$date] = isset($byDate[$date]) ? Schedule::timeline($byDate[$date]) : $openDay;
        }

        return $this->response->setJSON(['days' => $days]);
    }

    public function slots(): ResponseInterface
    {
        $date = Schedule::day($this->queryString('date'));
        $hasFacility = $this->request->getGet('facility') !== null;
        $code = $this->queryString('facility');
        $facilities = model(FacilityModel::class);
        $facility = $code !== '' && strlen($code) <= 24 ? $facilities->find($code) : null;
        if ($date === null || ($hasFacility && $facility === null)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Select a valid date and facility.']);
        }

        $bookings = model(BookingModel::class);
        $exclude = $this->excludedBooking($bookings);
        $day = $date->format('Y-m-d');

        if ($facility !== null) {
            return $this->response->setJSON([
                'slots' => Schedule::states($bookings->occupancy([$facility['code']], $day, $day, $exclude)),
            ]);
        }

        $codes = $facilities->findColumn('code') ?? [];
        $byFacility = [];
        foreach ($bookings->occupancy($codes, $day, $day, $exclude) as $booking) {
            $byFacility[$booking['facility_code']][] = $booking;
        }
        $states = [];
        foreach ($codes as $facilityCode) {
            $states[$facilityCode] = Schedule::states($byFacility[$facilityCode] ?? []);
        }

        return $this->response->setJSON(['facilities' => (object) $states]);
    }

    private function excludedBooking(BookingModel $bookings): ?int
    {
        $id = filter_var($this->queryString('edit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id && $bookings->pendingFor($id, (int) $this->portalUser()['id']) !== null ? $id : null;
    }
}
