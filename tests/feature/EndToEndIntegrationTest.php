<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class EndToEndIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testHomeLandingPageShowsKarigarMarketplaceAndCategories(): void
    {
        $home = $this->get('/');
        $home->assertOK();
        $home->assertSee('How Karigar Works');
        $home->assertSee('Plumbing');
        $home->assertDontSee('Welcome to CodeIgniter');
    }

    public function testSuspendedUserActiveSessionIsInvalidatedByFilters(): void
    {
        $ayesha = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $this->db->table('users')->where('id', $ayesha['id'])->update(['is_active' => 0]);

        $session = [
            'user_id'    => (int) $ayesha['id'],
            'user_name'  => $ayesha['name'],
            'user_email' => $ayesha['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];

        $this->withSession($session)->get('profile')->assertRedirectTo('/login');
        $this->withSession($session)->get('customer/dashboard')->assertRedirectTo('/login');
    }

    public function testCompleteCustomerProviderAdminLifecycle(): void
    {
        $customer  = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $tariq     = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $tariqProf = $this->db->table('provider_profiles')->where('user_id', $tariq['id'])->get()->getRowArray();
        $admin     = $this->db->table('users')->where('email', 'admin@karigar.local')->get()->getRowArray();
        $service   = $this->db->table('services')->where('name', 'Bathroom & Kitchen Fittings')->get()->getRowArray();

        $custSess = [
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];
        $provSess = [
            'user_id'    => (int) $tariq['id'],
            'user_name'  => $tariq['name'],
            'user_email' => $tariq['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];
        $adminSess = [
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'user_role'  => 'admin',
            'isLoggedIn' => true,
        ];

        // 1. Customer posts job
        $this->withSession($custSess)->post('customer/jobs', [
            csrf_token()     => csrf_hash(),
            'service_id'     => $service['id'],
            'title'          => 'Install new kitchen mixer',
            'description'    => 'Replace old kitchen sink mixer with new brass unit.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'House 12, F-7/2',
            'service_method' => 'on_site',
        ])->assertRedirect();

        $job = $this->db->table('job_requests')->where('title', 'Install new kitchen mixer')->get()->getRowArray();
        $this->assertSame('open', $job['status']);

        // 2. Provider sees matching job and submits quotation
        $this->withSession($provSess)->get('provider/jobs')->assertSee('Install new kitchen mixer');
        $this->withSession($provSess)->post('provider/jobs/' . $job['id'] . '/quote', [
            csrf_token()     => csrf_hash(),
            'price'          => '3500.00',
            'estimated_time' => '2 hours',
        ])->assertRedirect();

        $quote = $this->db->table('quotations')->where('job_request_id', $job['id'])->get()->getRowArray();

        // 3. Customer selects quotation -> Provider accepts -> starts -> completes
        $this->withSession($custSess)->post('customer/quotations/' . $quote['id'] . '/select', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $booking = $this->db->table('bookings')->where('quotation_id', $quote['id'])->get()->getRowArray();

        $this->withSession($provSess)->post('provider/bookings/' . $booking['id'] . '/accept', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();
        $this->withSession($provSess)->post('provider/bookings/' . $booking['id'] . '/start', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();
        $this->withSession($provSess)->post('provider/bookings/' . $booking['id'] . '/complete', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'completed']);
        $this->seeInDatabase('notifications', ['user_id' => $customer['id'], 'title' => 'Booking #' . $booking['id'] . ' In Progress']);

        // 4. Messaging, Review, Complaint, and Admin Resolution
        $this->withSession($custSess)->post('bookings/' . $booking['id'] . '/messages', [
            csrf_token() => csrf_hash(),
            'message'    => 'Great installation, thank you!',
        ])->assertRedirect();

        $this->withSession($custSess)->post('customer/bookings/' . $booking['id'] . '/review', [
            csrf_token() => csrf_hash(),
            'rating'     => '5',
            'comment'    => 'E2E verified 5-star plumbing service.',
        ])->assertRedirect();

        $this->get('providers/' . $tariqProf['id'])->assertSee('E2E verified 5-star plumbing service.');

        $this->withSession($custSess)->post('bookings/' . $booking['id'] . '/complaints', [
            csrf_token()  => csrf_hash(),
            'category'    => 'Other',
            'description' => 'Minor follow-up check requested on under-sink seal.',
        ])->assertRedirect();

        $complaint = $this->db->table('complaints')
            ->where('booking_id', $booking['id'])
            ->get()
            ->getRowArray();

        $this->withSession($adminSess)->post('admin/complaints/' . $complaint['id'] . '/update', [
            csrf_token()       => csrf_hash(),
            'status'           => 'resolved',
            'resolution_notes' => 'Seal verified leak-free.',
        ])->assertRedirect();

        $this->seeInDatabase('complaints', ['id' => $complaint['id'], 'status' => 'resolved']);
    }
}
