<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\QuotationModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class QuotationsAndBookingsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testProviderQuotationSubmitEditAndSingleQuoteRule(): void
    {
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $tariq    = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $service  = $this->db->table('services')->where('name', 'Leak & Pipe Repair')->get()->getRowArray();

        $this->db->table('job_requests')->insert([
            'customer_id'    => $customer['id'],
            'service_id'     => $service['id'],
            'title'          => 'Replace kitchen sink trap',
            'description'    => 'Need PVC trap replacement.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'House 5, F-7/1',
            'service_method' => 'on_site',
            'status'         => 'open',
            'expires_at'     => date('Y-m-d H:i:s', strtotime('+7 days')),
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $jobId = (int) $this->db->insertID();

        $tariqSession = [
            'user_id'    => (int) $tariq['id'],
            'user_name'  => $tariq['name'],
            'user_email' => $tariq['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        $submit = $this->withSession($tariqSession)->post('provider/jobs/' . $jobId . '/quote', [
            csrf_token()     => csrf_hash(),
            'price'          => '3000.00',
            'estimated_time' => '2 hours',
            'availability'   => 'Tomorrow morning',
            'description'    => 'Includes PVC trap.',
        ]);
        $submit->assertRedirectTo('/provider/jobs/' . $jobId);

        $this->seeInDatabase('quotations', [
            'job_request_id' => $jobId,
            'price'          => '3000.00',
            'status'         => 'pending',
        ]);

        // Duplicate quote by same provider is blocked
        $dup = $this->withSession($tariqSession)->post('provider/jobs/' . $jobId . '/quote', [
            csrf_token()     => csrf_hash(),
            'price'          => '2500.00',
            'estimated_time' => '1 hour',
        ]);
        $dup->assertRedirectTo('/provider/jobs/' . $jobId);
        $this->assertSame(1, $this->db->table('quotations')->where('job_request_id', $jobId)->countAllResults());

        // Edit while open and pending
        $quote = $this->db->table('quotations')->where('job_request_id', $jobId)->get()->getRowArray();
        $this->withSession($tariqSession)->get('provider/quotations/' . $quote['id'] . '/edit')->assertOK();

        $update = $this->withSession($tariqSession)->post('provider/quotations/' . $quote['id'] . '/update', [
            csrf_token()     => csrf_hash(),
            'price'          => '2800.00',
            'estimated_time' => '90 mins',
            'availability'   => 'Today 5 PM',
            'description'    => 'Updated scope.',
        ]);
        $update->assertRedirectTo('/provider/quotations');
        $this->seeInDatabase('quotations', [
            'id'    => $quote['id'],
            'price' => '2800.00',
        ]);
    }

    public function testQuotationSelectionDeclineReselectionAcceptAndCompletionFlow(): void
    {
        $customer    = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $tariq       = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $tariqProf   = $this->db->table('provider_profiles')->where('user_id', $tariq['id'])->get()->getRowArray();
        $usman       = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $usmanProf   = $this->db->table('provider_profiles')->where('user_id', $usman['id'])->get()->getRowArray();

        $openJob = $this->db->table('job_requests')
            ->where('title', 'Kitchen sink P-trap leaking under cabinet')
            ->get()
            ->getRowArray();

        // Add a second competing quotation from Usman for comparison/reselection testing
        $this->db->table('quotations')->insert([
            'job_request_id' => $openJob['id'],
            'provider_id'    => $usmanProf['id'],
            'price'          => 2700.00,
            'estimated_time' => '2 hours',
            'availability'   => 'Tomorrow 3 PM',
            'description'    => 'Second quote.',
            'expires_at'     => date('Y-m-d H:i:s', strtotime('+5 days')),
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $usmanQuoteId = (int) $this->db->insertID();

        $tariqQuote = $this->db->table('quotations')
            ->where('job_request_id', $openJob['id'])
            ->where('provider_id', $tariqProf['id'])
            ->get()
            ->getRowArray();

        $customerSession = [
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];
        $tariqSession = [
            'user_id'    => (int) $tariq['id'],
            'user_name'  => $tariq['name'],
            'user_email' => $tariq['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];
        $usmanSession = [
            'user_id'    => (int) $usman['id'],
            'user_name'  => $usman['name'],
            'user_email' => $usman['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        // 1. Customer selects Tariq's quote -> creates Pending booking
        $select1 = $this->withSession($customerSession)->post('customer/quotations/' . $tariqQuote['id'] . '/select', [
            csrf_token() => csrf_hash(),
        ]);
        $select1->assertRedirect();

        $booking1 = $this->db->table('bookings')->where('quotation_id', $tariqQuote['id'])->get()->getRowArray();
        $this->assertSame('pending', $booking1['status']);
        $this->seeInDatabase('job_requests', ['id' => $openJob['id'], 'status' => 'pending_booking']);

        // Selecting another quote while active booking exists is blocked
        $this->withSession($customerSession)->post('customer/quotations/' . $usmanQuoteId . '/select', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/customer/jobs/' . $openJob['id']);

        // 2. Tariq declines -> job re-opens so customer can select Usman's quote
        $this->withSession($tariqSession)->post('provider/bookings/' . $booking1['id'] . '/decline', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/provider/bookings/' . $booking1['id']);

        $this->seeInDatabase('bookings', ['id' => $booking1['id'], 'status' => 'declined']);
        $this->seeInDatabase('quotations', ['id' => $tariqQuote['id'], 'status' => 'declined']);
        $this->seeInDatabase('job_requests', ['id' => $openJob['id'], 'status' => 'open']);

        // 3. Customer selects Usman's quote -> Usman accepts -> competing quotes closed -> start -> complete
        $this->withSession($customerSession)->post('customer/quotations/' . $usmanQuoteId . '/select', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $booking2 = $this->db->table('bookings')->where('quotation_id', $usmanQuoteId)->get()->getRowArray();
        $this->assertSame('pending', $booking2['status']);

        $this->withSession($usmanSession)->post('provider/bookings/' . $booking2['id'] . '/accept', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/provider/bookings/' . $booking2['id']);

        $this->seeInDatabase('bookings', ['id' => $booking2['id'], 'status' => 'accepted']);
        $this->seeInDatabase('quotations', ['id' => $usmanQuoteId, 'status' => 'accepted']);
        $this->seeInDatabase('job_requests', ['id' => $openJob['id'], 'status' => 'booked']);

        $this->withSession($usmanSession)->post('provider/bookings/' . $booking2['id'] . '/start', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/provider/bookings/' . $booking2['id']);
        $this->seeInDatabase('bookings', ['id' => $booking2['id'], 'status' => 'in_progress']);

        $this->withSession($usmanSession)->post('provider/bookings/' . $booking2['id'] . '/complete', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/provider/bookings/' . $booking2['id']);
        $this->seeInDatabase('bookings', ['id' => $booking2['id'], 'status' => 'completed']);
    }

    public function testCustomerCancellationRequiresReasonAndRestoresPendingJob(): void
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

        $customerSession = [
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];

        $this->withSession($customerSession)->post('customer/quotations/' . $quote['id'] . '/select', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $booking = $this->db->table('bookings')->where('quotation_id', $quote['id'])->get()->getRowArray();

        // Missing reason fails validation
        $this->withSession($customerSession)->post('customer/bookings/' . $booking['id'] . '/cancel', [
            csrf_token()          => csrf_hash(),
            'cancellation_reason' => 'no',
        ])->assertRedirect();
        $this->seeInDatabase('bookings', ['id' => $booking['id'], 'status' => 'pending']);

        // Valid reason cancels booking and re-opens job
        $this->withSession($customerSession)->post('customer/bookings/' . $booking['id'] . '/cancel', [
            csrf_token()          => csrf_hash(),
            'cancellation_reason' => 'Schedule changed, will rebook for next week.',
        ])->assertRedirectTo('/customer/bookings/' . $booking['id']);

        $this->seeInDatabase('bookings', [
            'id'                  => $booking['id'],
            'status'              => 'cancelled',
            'cancellation_reason' => 'Schedule changed, will rebook for next week.',
        ]);
        $this->seeInDatabase('job_requests', ['id' => $openJob['id'], 'status' => 'open']);
    }

    public function testQuotationSevenDayExpiration(): void
    {
        $openJob   = $this->db->table('job_requests')->where('title', 'Kitchen sink P-trap leaking under cabinet')->get()->getRowArray();
        $usman     = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $usmanProf = $this->db->table('provider_profiles')->where('user_id', $usman['id'])->get()->getRowArray();

        $this->db->table('quotations')->insert([
            'job_request_id' => $openJob['id'],
            'provider_id'    => $usmanProf['id'],
            'price'          => 1800.00,
            'estimated_time' => '1 hour',
            'expires_at'     => date('Y-m-d H:i:s', strtotime('-2 hours')),
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s', strtotime('-8 days')),
        ]);
        $expiredQuoteId = (int) $this->db->insertID();

        $count = (new QuotationModel())->expireOverdueQuotations();
        $this->assertGreaterThanOrEqual(1, $count);
        $this->seeInDatabase('quotations', [
            'id'     => $expiredQuoteId,
            'status' => 'expired',
        ]);
    }
}
