<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AdminDashboardTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private function adminSession(): array
    {
        $admin = $this->db->table('users')->where('email', 'admin@karigar.local')->get()->getRowArray();

        return [
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'user_role'  => 'admin',
            'isLoggedIn' => true,
        ];
    }

    public function testAdminDashboardDisplaysStatsAndEnforcesRole(): void
    {
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $this->withSession([
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ])->get('admin/dashboard')->assertStatus(403);

        $dash = $this->withSession($this->adminSession())->get('admin/dashboard');
        $dash->assertOK();
        $dash->assertSee('Admin Dashboard');
        $dash->assertSee('Pending Provider Verifications');
    }

    public function testAdminCanVerifyProviderAndSuspendUser(): void
    {
        $session = $this->adminSession();
        $kamran  = $this->db->table('users')->where('email', 'kamran.hvac@karigar.local')->get()->getRowArray();
        $profile = $this->db->table('provider_profiles')->where('user_id', $kamran['id'])->get()->getRowArray();

        $this->withSession($session)->get('admin/users?role=provider&verification=pending')->assertOK();

        $verify = $this->withSession($session)->post('admin/providers/' . $profile['id'] . '/verify', [
            csrf_token()          => csrf_hash(),
            'verification_status' => 'verified',
        ]);
        $verify->assertRedirect();

        $this->seeInDatabase('provider_profiles', [
            'id'                  => $profile['id'],
            'verification_status' => 'verified',
        ]);
        $this->seeInDatabase('notifications', [
            'user_id' => $kamran['id'],
            'title'   => 'Provider Verification Updated',
        ]);

        // Suspend customer and verify login is blocked
        $ayesha = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $this->withSession($session)->post('admin/users/' . $ayesha['id'] . '/toggle-status', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $this->seeInDatabase('users', [
            'id'        => $ayesha['id'],
            'is_active' => 0,
        ]);

        $suspendedLogin = $this->withSession([])->post('login', [
            csrf_token() => csrf_hash(),
            'email'      => 'ayesha.khan@karigar.local',
            'password'   => 'Karigar@1234',
        ]);
        $suspendedLogin->assertRedirect();
        $suspendedLogin->assertSessionHas('error', 'Your account is currently suspended. Please contact support.');
        $this->assertNull(session()->get('isLoggedIn'));
    }

    public function testAdminCanCreateAndEditCategoriesAndServices(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->get('admin/catalog')->assertOK();

        $this->withSession($session)->post('admin/categories', [
            csrf_token()  => csrf_hash(),
            'name'        => 'Solar & Backup',
            'description' => 'Solar panel and inverter services.',
        ])->assertRedirectTo('/admin/catalog');

        $cat = $this->db->table('categories')->where('name', 'Solar & Backup')->get()->getRowArray();
        $this->assertNotNull($cat);

        $this->withSession($session)->post('admin/categories/' . $cat['id'] . '/update', [
            csrf_token()  => csrf_hash(),
            'name'        => 'Solar Energy',
            'description' => 'Updated description.',
        ])->assertRedirectTo('/admin/catalog');

        $this->seeInDatabase('categories', ['id' => $cat['id'], 'name' => 'Solar Energy']);

        $this->withSession($session)->post('admin/services', [
            csrf_token()  => csrf_hash(),
            'category_id' => $cat['id'],
            'name'        => 'Solar Panel Cleaning',
            'description' => 'Wash and inspect rooftop panels.',
        ])->assertRedirectTo('/admin/catalog');

        $srv = $this->db->table('services')->where('name', 'Solar Panel Cleaning')->get()->getRowArray();
        $this->assertNotNull($srv);

        $this->withSession($session)->post('admin/services/' . $srv['id'] . '/update', [
            csrf_token()  => csrf_hash(),
            'category_id' => $cat['id'],
            'name'        => 'Solar Panel Maintenance',
            'description' => 'Cleaning and inverter check.',
        ])->assertRedirectTo('/admin/catalog');

        $this->seeInDatabase('services', ['id' => $srv['id'], 'name' => 'Solar Panel Maintenance']);
    }

    public function testAdminCanMonitorAndManageJobsAndBookings(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->get('admin/jobs')->assertOK();
        $this->withSession($session)->get('admin/bookings')->assertOK();

        $openJob = $this->db->table('job_requests')->where('status', 'open')->get()->getRowArray();
        $this->withSession($session)->post('admin/jobs/' . $openJob['id'] . '/close', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/admin/jobs');

        $this->seeInDatabase('job_requests', ['id' => $openJob['id'], 'status' => 'closed']);

        // Create an active booking and cancel it as admin
        $customer  = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $tariq     = $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRowArray();
        $tariqProf = $this->db->table('provider_profiles')->where('user_id', $tariq['id'])->get()->getRowArray();
        $quote     = $this->db->table('quotations')->where('job_request_id', $openJob['id'])->get()->getRowArray();

        $this->db->table('bookings')->insert([
            'job_request_id' => $openJob['id'],
            'quotation_id'   => $quote['id'],
            'customer_id'    => $customer['id'],
            'provider_id'    => $tariqProf['id'],
            'status'         => 'accepted',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $bookingId = (int) $this->db->insertID();

        $this->withSession($session)->post('admin/bookings/' . $bookingId . '/cancel', [
            csrf_token()          => csrf_hash(),
            'cancellation_reason' => 'Policy violation review',
        ])->assertRedirectTo('/admin/bookings');

        $this->seeInDatabase('bookings', [
            'id'     => $bookingId,
            'status' => 'cancelled',
        ]);
    }
}
