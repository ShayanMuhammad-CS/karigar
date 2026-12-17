<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\JobRequestModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class JobRequestsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testCustomerCanPostViewEditAndCloseJobRequest(): void
    {
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $service  = $this->db->table('services')->where('name', 'Leak & Pipe Repair')->get()->getRowArray();

        $session = [
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];

        $createPage = $this->withSession($session)->get('customer/jobs/create');
        $createPage->assertOK();
        $createPage->assertSee('Post a Job Request');

        $post = $this->withSession($session)->post('customer/jobs', [
            csrf_token()     => csrf_hash(),
            'service_id'     => $service['id'],
            'title'          => 'Bathroom mixer tap dripping',
            'description'    => 'Hot water mixer tap in main bathroom needs cartridge replacement.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'House 9, Street 4, F-7/1',
            'preferred_date' => date('Y-m-d', strtotime('+2 days')),
            'service_method' => 'on_site',
        ]);

        $post->assertRedirect();
        $this->seeInDatabase('job_requests', [
            'customer_id' => $customer['id'],
            'title'       => 'Bathroom mixer tap dripping',
            'status'      => 'open',
        ]);

        $job = $this->db->table('job_requests')->where('title', 'Bathroom mixer tap dripping')->get()->getRowArray();
        $daysUntilExpiry = (strtotime($job['expires_at']) - time()) / 86400;
        $this->assertGreaterThan(6.9, $daysUntilExpiry);
        $this->assertLessThanOrEqual(7.1, $daysUntilExpiry);

        // Edit while open
        $this->withSession($session)->get('customer/jobs/' . $job['id'] . '/edit')->assertOK();
        $update = $this->withSession($session)->post('customer/jobs/' . $job['id'] . '/update', [
            csrf_token()     => csrf_hash(),
            'service_id'     => $service['id'],
            'title'          => 'Bathroom mixer tap dripping urgently',
            'description'    => 'Updated description with cartridge details.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'House 9, Street 4, F-7/1',
            'service_method' => 'on_site',
        ]);
        $update->assertRedirectTo('/customer/jobs/' . $job['id']);
        $this->seeInDatabase('job_requests', [
            'id'    => $job['id'],
            'title' => 'Bathroom mixer tap dripping urgently',
        ]);

        // Close manually
        $close = $this->withSession($session)->post('customer/jobs/' . $job['id'] . '/close', [
            csrf_token() => csrf_hash(),
        ]);
        $close->assertRedirectTo('/customer/jobs/' . $job['id']);
        $this->seeInDatabase('job_requests', [
            'id'     => $job['id'],
            'status' => 'closed',
        ]);

        // Editing closed request is blocked
        $editClosed = $this->withSession($session)->get('customer/jobs/' . $job['id'] . '/edit');
        $editClosed->assertRedirectTo('/customer/jobs/' . $job['id']);
    }

    public function testAutomaticSevenDayExpirationTransitionsOverdueRequests(): void
    {
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $service  = $this->db->table('services')->where('name', 'Leak & Pipe Repair')->get()->getRowArray();

        $this->db->table('job_requests')->insert([
            'customer_id'    => $customer['id'],
            'service_id'     => $service['id'],
            'title'          => 'Overdue pipe request',
            'description'    => 'Should auto-expire when checked.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'Street 1, F-7',
            'service_method' => 'on_site',
            'status'         => 'open',
            'expires_at'     => date('Y-m-d H:i:s', strtotime('-1 hour')),
            'created_at'     => date('Y-m-d H:i:s', strtotime('-8 days')),
        ]);
        $overdueId = (int) $this->db->insertID();

        $model   = new JobRequestModel();
        $expired = $model->expireOverdueRequests();

        $this->assertGreaterThanOrEqual(1, $expired);
        $this->seeInDatabase('job_requests', [
            'id'     => $overdueId,
            'status' => 'expired',
        ]);
    }

    public function testProviderSeesOnlyMatchingOpenJobsByServiceAndArea(): void
    {
        $tariq = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $usman = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();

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

        // Seeded open plumbing request in Islamabad F-7 matches Tariq, not Usman (electrical)
        $tariqJobs = $this->withSession($tariqSession)->get('provider/jobs');
        $tariqJobs->assertOK();
        $tariqJobs->assertSee('Kitchen sink P-trap leaking under cabinet');

        $usmanJobs = $this->withSession($usmanSession)->get('provider/jobs');
        $usmanJobs->assertOK();
        $usmanJobs->assertDontSee('Kitchen sink P-trap leaking under cabinet');

        // Tariq can view matching job detail
        $openPlumbingJob = $this->db->table('job_requests')
            ->where('title', 'Kitchen sink P-trap leaking under cabinet')
            ->get()
            ->getRowArray();

        $this->withSession($tariqSession)->get('provider/jobs/' . $openPlumbingJob['id'])->assertOK();
        // Usman is redirected away from non-matching job
        $this->withSession($usmanSession)->get('provider/jobs/' . $openPlumbingJob['id'])->assertRedirectTo('/provider/jobs');
    }

    public function testRoleProtectionOnJobRoutes(): void
    {
        $provider = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();

        $this->withSession([
            'user_id'    => (int) $provider['id'],
            'user_name'  => $provider['name'],
            'user_email' => $provider['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ])->get('customer/jobs')->assertStatus(403);

        $this->withSession([
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ])->get('provider/jobs')->assertStatus(403);
    }
}
