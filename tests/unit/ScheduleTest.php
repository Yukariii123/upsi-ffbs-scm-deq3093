<?php

use App\Libraries\Schedule;
use CodeIgniter\Test\CIUnitTestCase;

final class ScheduleTest extends CIUnitTestCase
{
    public function testBookingNoticeLeavesTwoFullDaysAcrossMonthBoundaries(): void
    {
        $this->assertSame('2026-12-03', Schedule::earliestBookingDate(new DateTimeImmutable('2026-11-30'))->format('Y-m-d'));
        $this->assertSame('2027-01-02', Schedule::earliestBookingDate(new DateTimeImmutable('2026-12-30'))->format('Y-m-d'));
    }

    public function testFlexibleRangesMustUseQuarterHoursWithinOperatingHours(): void
    {
        $this->assertTrue(Schedule::validRange('10:45', '12:30'));
        $this->assertTrue(Schedule::validRange('17:45', '18:00'));
        $this->assertFalse(Schedule::validRange('07:45', '08:15'));
        $this->assertFalse(Schedule::validRange('17:45', '18:15'));
        $this->assertFalse(Schedule::validRange('10:05', '10:30'));
        $this->assertFalse(Schedule::validRange('10:15', '10:15'));
        $this->assertFalse(Schedule::validRange('10:30', '10:15'));
        $this->assertFalse(Schedule::validRange(['10:15'], '10:30'));
    }

    public function testTimelineKeepsAdjacentQuarterHoursFreeAndMergesMatchingBlocks(): void
    {
        $timeline = Schedule::timeline([
            ['starts_at' => '11:45:00', 'ends_at' => '12:15:00', 'status' => 'Pending'],
            ['starts_at' => '12:15:00', 'ends_at' => '12:30:00', 'status' => 'Approved'],
            ['starts_at' => '12:30:00', 'ends_at' => '12:45:00', 'status' => 'Rejected'],
        ]);

        $this->assertSame(['Available' => 37, 'Booked' => 1, 'Pending' => 2], $timeline['counts']);
        $this->assertSame([
            ['start' => 480, 'end' => 705, 'state' => 'Available'],
            ['start' => 705, 'end' => 735, 'state' => 'Pending'],
            ['start' => 735, 'end' => 750, 'state' => 'Booked'],
            ['start' => 750, 'end' => 1080, 'state' => 'Available'],
        ], $timeline['periods']);
    }

    public function testHalfDaySpansTwoSlotsAndRejectedRequestsDoNotBlockTime(): void
    {
        $states = Schedule::states([
            ['starts_at' => '08:00:00', 'ends_at' => '12:00:00', 'status' => 'Pending'],
            ['starts_at' => '10:00:00', 'ends_at' => '12:00:00', 'status' => 'Approved'],
            ['starts_at' => '14:00:00', 'ends_at' => '18:00:00', 'status' => 'Rejected'],
        ]);

        $this->assertSame([
            '08-10' => 'Pending',
            '10-12' => 'Booked',
            '14-16' => 'Available',
            '16-18' => 'Available',
            '08-12' => 'Booked',
            '14-18' => 'Available',
        ], $states);
    }
}
