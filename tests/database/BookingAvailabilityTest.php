<?php

use App\Database\Seeds\BookingPortalSeeder;
use App\Libraries\Schedule;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class BookingAvailabilityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = BookingPortalSeeder::class;

    public function testBookingsInsideTheNoticePeriodAreRejectedAndOnlyLaterCalendarDaysHaveBookingLinks(): void
    {
        $this->db->table('fms_users')->where('id', 1)->update(['is_demo' => false]);
        $today = new DateTimeImmutable('today');
        $earliest = Schedule::earliestBookingDate($today);
        $facility = 'FSKIK-MKP1';
        $this->withSession(['portal_user_id' => 1]);
        for ($offset = 0; $offset <= 2; $offset++) {
            $date = $today->modify("+{$offset} days")->format('Y-m-d');
            $result = $this->post('bookings', [
                csrf_token() => csrf_hash(),
                'facility' => $facility,
                'date' => $date,
                'start' => '10:00',
                'end' => '10:15',
                'purpose' => 'Notice period check',
            ]);

            $result->assertRedirectTo(site_url('bookings/new'));
            $result->assertSessionHas('error', 'Leave two full days before your booking. The earliest date you can book is ' . $earliest->format('j M Y') . '.');
        }

        $tooSoon = $this->get("calendar?facility={$facility}&date={$date}");
        $tooSoon->assertStatus(200);
        $tooSoon->assertDontSee('Available · select range', 'a');
        $bookableDate = $earliest->format('Y-m-d');
        $bookable = $this->get("calendar?facility={$facility}&date={$bookableDate}");
        $bookable->assertSeeLink('Available · select range');
        $this->get('bookings/new')->assertSeeElement("input[min={$bookableDate}]");
    }

    public function testMonthlyAvailabilityOnlyExcludesTheUsersOwnPendingBooking(): void
    {
        $this->db->table('fms_users')->whereIn('id', [1, 2])->update(['is_demo' => false]);
        $availability = 'bookings/availability?month=2026-11&facility=FSKIK-MKP1&edit=4101';

        $otherUser = $this->withSession(['portal_user_id' => 2])->get($availability);
        $otherUser->assertStatus(200);
        $days = json_decode($otherUser->getJSON(), true, flags: JSON_THROW_ON_ERROR)['days'];
        $this->assertCount(30, $days);
        $this->assertSame(8, $days['2026-11-12']['counts']['Pending']);
        $this->assertSame(40, $days['2026-11-13']['counts']['Available']);

        $owner = $this->withSession(['portal_user_id' => 1])->get($availability);
        $owner->assertStatus(200);
        $days = json_decode($owner->getJSON(), true, flags: JSON_THROW_ON_ERROR)['days'];
        $this->assertSame(40, $days['2026-11-12']['counts']['Available']);
        $this->get('bookings/availability?month=2026-13&facility=FSKIK-MKP1')->assertStatus(422);
    }
}
