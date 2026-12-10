<?php

use App\Database\Seeds\BookingPortalSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class ApprovalListTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = BookingPortalSeeder::class;

    public function testApprovalViewsFilterBeforePaginating(): void
    {
        $this->db->table('fms_users')->where('id', 3)->update(['is_demo' => false]);
        $bookings = $this->db->table('fms_facility_bookings');
        $approved = $bookings->where('id', 4102)->get()->getRowArray();
        for ($day = 1; $day <= 10; $day++) {
            $bookings->insert(array_replace($approved, [
                'id' => 4106 + $day,
                'booking_date' => sprintf('2026-12-%02d', $day),
            ]));
        }

        $this->withSession(['portal_user_id' => 3]);
        $queue = $this->get('approvals');
        $queue->assertStatus(200);
        $queue->assertSee('#BK-4101', 'td');
        $queue->assertDontSee('#BK-4102', 'td');
        $queue->assertDontSee('#BK-4103', 'td');

        $history = $this->get('approvals?view=history&q=Haikal&faculty=FSKIK&status=Approved&sort=date-asc&page=2');
        $history->assertStatus(200);
        $history->assertSee('Showing 11–11 of 11 requests');
        $history->assertSee('#BK-4116', 'td');
        $history->assertDontSee('#BK-4115', 'td');
        $history->assertSeeLink('Previous');
        $history->assertDontSeeElement('button[name=decision]');
    }
}
