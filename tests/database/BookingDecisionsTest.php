<?php

use App\Database\Seeds\BookingPortalSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class BookingDecisionsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = BookingPortalSeeder::class;

    public function testAdminMustProvideAReasonThatTheRequesterCanReadOnTheBookingDetailsPage(): void
    {
        $this->db->table('fms_users')->whereIn('id', [1, 2, 3])->update(['is_demo' => false]);
        $query = '?q=Haikal&page=1';
        $queue = 'approvals' . $query;
        $form = 'approvals/4101/reject' . $query;
        $decision = 'approvals/4101/decision' . $query;
        $this->withSession(['portal_user_id' => 3]);

        $queuePage = $this->get($queue);
        $queuePage->assertStatus(200);
        $queuePage->assertSeeLink('Reject');
        $confirmation = $this->get($form);
        $confirmation->assertSee('Reject booking #BK-4101', 'h1');
        $confirmation->assertSeeElement('textarea[name=rejection_reason]');

        $post = ['decision' => 'Rejected'];
        foreach ([[], ['rejection_reason' => " \t\u{00A0}"], ['rejection_reason' => str_repeat('a', 501)]] as $input) {
            $invalid = $this->post($decision, [csrf_token() => csrf_hash()] + $input + $post);
            $invalid->assertRedirectTo(site_url($form));
            $invalid->assertSessionHas('error', 'Enter a rejection reason of up to 500 characters.');
        }
        $this->seeInDatabase('fms_facility_bookings', ['id' => 4101, 'status' => 'Pending', 'rejection_reason' => null]);

        $reason = "Facility closed for repairs.\nUse room A & B instead.";
        $rejected = $this->post($decision, $post + [
            csrf_token() => csrf_hash(),
            'rejection_reason' => "  " . str_replace("\n", "\r\n", $reason) . "  ",
        ]);
        $rejected->assertRedirectTo(site_url($queue));
        $rejected->assertSessionHas('success', 'Booking #BK-4101 marked as Rejected.');
        $retry = $this->post($decision, $post + [csrf_token() => csrf_hash(), 'rejection_reason' => 'A different reason']);
        $retry->assertSessionHas('error', 'This pending request is no longer available for that action.');
        $this->seeInDatabase('fms_facility_bookings', ['id' => 4101, 'status' => 'Rejected', 'rejection_reason' => $reason]);
        $this->get($form)->assertRedirectTo(site_url($queue));

        $details = $this->withSession(['portal_user_id' => 1])->get('bookings/4101');
        $details->assertStatus(200);
        $details->assertSee('Rejection reason', 'h2');
        $this->assertStringContainsString(esc($reason), $details->response()->getBody());
        $this->get('bookings/4101/slip')->assertRedirectTo(site_url('bookings/4101'));
        $this->get($form)->assertStatus(403);
        $this->expectException(PageNotFoundException::class);
        $this->withSession(['portal_user_id' => 2])->get('bookings/4101');
    }

    public function testDashboardListsOnlyTheUsersDecisionsWithLinksAndDates(): void
    {
        $this->db->table('fms_users')->where('id', 1)->update(['is_demo' => false]);
        $bookings = $this->db->table('fms_facility_bookings');
        $bookings->where('id', 4103)->update(['decided_at' => '2026-11-02 14:30:00']);
        $bookings->where('id', 4106)->update(['decided_at' => '2026-11-03 15:30:00']);

        $dashboard = $this->withSession(['portal_user_id' => 1])->get('overview');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Rejected', 'li.decision-item');
        $dashboard->assertSee('Approved', 'li.decision-item');
        $dashboard->assertSee('2 Nov 2026, 2:30 pm', 'li.decision-item');
        $dashboard->assertSee('Decision date unavailable', 'li.decision-item');

        $html = new DOMDocument();
        $html->loadHTML($dashboard->response()->getBody(), LIBXML_NOERROR);
        $links = (new DOMXPath($html))->query('//li[@class="decision-item"]/a/@href');
        $destinations = [];
        foreach ($links as $link) {
            $destinations[] = $link->value;
        }
        $this->assertSame([
            site_url('bookings/4209'),
            site_url('bookings/4207'),
            site_url('bookings/4203'),
            site_url('bookings/4103'),
            site_url('bookings/4102'),
        ], $destinations);

        $details = $this->get('bookings/4103');
        $details->assertStatus(200);
        $details->assertSee('Rejected', 'span.status-badge rejected');
        $details->assertSee('2 Nov 2026, 2:30 pm', 'time');
        $details->assertSee('No reason was recorded for this booking.');
        $details->assertDontSee('View booking slip', 'a');
        $this->get('bookings/4103/slip')->assertRedirectTo(site_url('bookings/4103'));
    }

    public function testPendingAndApprovedTicketsOpenDetailsButOnlyApprovedBookingsHaveSlips(): void
    {
        $this->db->table('fms_users')->where('id', 1)->update(['is_demo' => false]);
        $this->withSession(['portal_user_id' => 1]);

        $history = $this->get('bookings');
        $history->assertStatus(200);
        $history->assertSeeLink('#BK-4212', '[href=' . site_url('bookings/4212') . ']');
        $history->assertSeeLink('#BK-4209', '[href=' . site_url('bookings/4209') . ']');
        $history->assertSeeLink('Slip', '[href=' . site_url('bookings/4209/slip') . ']');
        $this->assertStringNotContainsString(site_url('bookings/4212/slip'), $history->response()->getBody());
        $this->assertStringNotContainsString(site_url('bookings/4103/slip'), $history->response()->getBody());

        $pending = $this->get('bookings/4212');
        $pending->assertStatus(200);
        $pending->assertSee('Booking #BK-4212', 'h1');
        $pending->assertSee('Sesi Ujian Interaksi Pengguna dalam Realiti Maya');
        $pending->assertSee('Pending', 'span.status-badge pending');
        $pending->assertDontSee('View booking slip', 'a');
        $this->get('bookings/4212/slip')->assertRedirectTo(site_url('bookings/4212'));

        $approved = $this->get('bookings/4209');
        $approved->assertStatus(200);
        $approved->assertSee('Approved', 'span.status-badge approved');
        $approved->assertSeeLink('View booking slip', '[href=' . site_url('bookings/4209/slip') . ']');
        $slip = $this->get('bookings/4209/slip');
        $slip->assertStatus(200);
        $slip->assertSee('Diluluskan / Approved');
        $slip->assertSeeLink('Butiran tempahan / Booking details', '[href=' . site_url('bookings/4209') . ']');
    }

    public function testBookingDetailsRemainScopedToTheRequesterAndAdministrators(): void
    {
        $this->db->table('fms_users')->whereIn('id', [2, 3])->update(['is_demo' => false]);
        $this->get('bookings/4212')->assertRedirectTo(site_url('login'));

        $admin = $this->withSession(['portal_user_id' => 3])->get('bookings/4212');
        $admin->assertStatus(200);
        $admin->assertSeeLink('Approval queue', '[href=' . site_url('approvals') . ']');

        $this->expectException(PageNotFoundException::class);
        $this->withSession(['portal_user_id' => 2])->get('bookings/4212');
    }
}
