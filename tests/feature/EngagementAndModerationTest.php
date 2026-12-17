<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class EngagementAndModerationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testBookingMessagingAndNotificationsWorkflow(): void
    {
        $bilal = $this->db->table('users')->where('email', 'bilal.ahmed@karigar.local')->get()->getRowArray();
        $usman = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();

        $booking = $this->db->table('bookings')->where('customer_id', $bilal['id'])->get()->getRowArray();

        $bilalSession = [
            'user_id'    => (int) $bilal['id'],
            'user_name'  => $bilal['name'],
            'user_email' => $bilal['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];
        $usmanSession = [
            'user_id'    => (int) $usman['id'],
            'user_name'  => $usman['name'],
            'user_email' => $usman['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        $send = $this->withSession($bilalSession)->post('bookings/' . $booking['id'] . '/messages', [
            csrf_token() => csrf_hash(),
            'message'    => 'Thanks for completing the DB wiring!',
        ]);
        $send->assertRedirectTo('/customer/bookings/' . $booking['id']);

        $this->seeInDatabase('messages', [
            'booking_id' => $booking['id'],
            'sender_id'  => $bilal['id'],
            'message'    => 'Thanks for completing the DB wiring!',
        ]);

        // Provider receives unread notification and can view/mark read
        $this->seeInDatabase('notifications', [
            'user_id' => $usman['id'],
            'title'   => 'New Message on Booking #' . $booking['id'],
            'is_read' => 0,
        ]);

        $notifPage = $this->withSession($usmanSession)->get('notifications?filter=unread');
        $notifPage->assertOK();
        $notifPage->assertSee('New Message on Booking #' . $booking['id']);

        $this->withSession($usmanSession)->post('notifications/read-all', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/notifications');

        $this->assertSame(
            0,
            $this->db->table('notifications')->where('user_id', $usman['id'])->where('is_read', 0)->countAllResults()
        );
    }

    public function testReviewSubmissionOnCompletedBookingAndPublicDisplay(): void
    {
        $customer  = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $tariq     = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $tariqProf = $this->db->table('provider_profiles')->where('user_id', $tariq['id'])->get()->getRowArray();
        $openJob   = $this->db->table('job_requests')->where('title', 'Kitchen sink P-trap leaking under cabinet')->get()->getRowArray();
        $quote     = $this->db->table('quotations')
            ->where('job_request_id', $openJob['id'])
            ->where('provider_id', $tariqProf['id'])
            ->get()
            ->getRowArray();

        $this->db->table('bookings')->insert([
            'job_request_id' => $openJob['id'],
            'quotation_id'   => $quote['id'],
            'customer_id'    => $customer['id'],
            'provider_id'    => $tariqProf['id'],
            'status'         => 'completed',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $bookingId = (int) $this->db->insertID();

        $customerSession = [
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];

        $submit = $this->withSession($customerSession)->post('customer/bookings/' . $bookingId . '/review', [
            csrf_token() => csrf_hash(),
            'rating'     => '5',
            'comment'    => 'Fast leak fix and very clean work.',
        ]);
        $submit->assertRedirectTo('/customer/bookings/' . $bookingId);

        $this->seeInDatabase('reviews', [
            'booking_id'  => $bookingId,
            'provider_id' => $tariqProf['id'],
            'rating'      => 5,
        ]);

        // Duplicate review on same booking is rejected
        $this->withSession($customerSession)->post('customer/bookings/' . $bookingId . '/review', [
            csrf_token() => csrf_hash(),
            'rating'     => '1',
            'comment'    => 'Duplicate attempt',
        ])->assertRedirectTo('/customer/bookings/' . $bookingId);

        $this->assertSame(1, $this->db->table('reviews')->where('booking_id', $bookingId)->countAllResults());

        // Public provider profile displays review
        $profilePage = $this->get('providers/' . $tariqProf['id']);
        $profilePage->assertOK();
        $profilePage->assertSee('Fast leak fix and very clean work.');
    }

    public function testComplaintSubmissionAndAdminModerationWorkflow(): void
    {
        $bilal = $this->db->table('users')->where('email', 'bilal.ahmed@karigar.local')->get()->getRowArray();
        $admin = $this->db->table('users')->where('email', 'admin@karigar.local')->get()->getRowArray();
        $booking = $this->db->table('bookings')->where('customer_id', $bilal['id'])->get()->getRowArray();

        $bilalSession = [
            'user_id'    => (int) $bilal['id'],
            'user_name'  => $bilal['name'],
            'user_email' => $bilal['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];
        $adminSession = [
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'user_role'  => 'admin',
            'isLoggedIn' => true,
        ];

        // Non-admin blocked from admin moderation routes
        $this->withSession($bilalSession)->get('admin/complaints')->assertStatus(403);
        $this->withSession($bilalSession)->get('admin/reviews')->assertStatus(403);

        // Customer submits complaint
        $submitComp = $this->withSession($bilalSession)->post('bookings/' . $booking['id'] . '/complaints', [
            csrf_token()  => csrf_hash(),
            'category'    => 'Service Quality',
            'description' => 'One switch cover was left loose after installation.',
        ]);
        $submitComp->assertRedirectTo('/customer/bookings/' . $booking['id']);

        $complaint = $this->db->table('complaints')
            ->where('description', 'One switch cover was left loose after installation.')
            ->get()
            ->getRowArray();
        $this->assertNotNull($complaint);
        $this->assertSame('open', $complaint['status']);

        // Admin reviews and resolves complaint
        $this->withSession($adminSession)->get('admin/complaints/' . $complaint['id'])->assertOK();
        $resolve = $this->withSession($adminSession)->post('admin/complaints/' . $complaint['id'] . '/update', [
            csrf_token()       => csrf_hash(),
            'status'           => 'resolved',
            'resolution_notes' => 'Provider revisited and tightened the switch cover.',
        ]);
        $resolve->assertRedirectTo('/admin/complaints/' . $complaint['id']);

        $this->seeInDatabase('complaints', [
            'id'     => $complaint['id'],
            'status' => 'resolved',
        ]);
        $this->seeInDatabase('notifications', [
            'user_id' => $bilal['id'],
            'title'   => 'Complaint #' . $complaint['id'] . ' Updated',
        ]);

        // Admin moderates/deletes a review
        $review = $this->db->table('reviews')->get()->getRowArray();
        $this->withSession($adminSession)->get('admin/reviews')->assertOK();
        $this->withSession($adminSession)->post('admin/reviews/' . $review['id'] . '/delete', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/admin/reviews');

        $this->dontSeeInDatabase('reviews', ['id' => $review['id']]);
    }
}
