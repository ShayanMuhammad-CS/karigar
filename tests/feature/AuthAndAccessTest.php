<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthAndAccessTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testGuestCanViewLoginAndRegisterPages(): void
    {
        $login = $this->get('login');
        $login->assertOK();
        $login->assertSee('Sign in to Karigar');

        $register = $this->get('register');
        $register->assertOK();
        $register->assertSee('Create a Karigar Account');
    }

    public function testUnauthenticatedUserIsRedirectedFromProtectedRoutes(): void
    {
        foreach (['customer/dashboard', 'provider/dashboard', 'admin/dashboard', 'profile'] as $route) {
            $result = $this->get($route);
            $result->assertRedirectTo('/login');
        }
    }

    public function testCustomerRegistrationCreatesHashedUserAndLogsIn(): void
    {
        $result = $this->withHeaders(['X-CSRF-TOKEN' => csrf_hash()])
            ->post('register', [
                csrf_token()       => csrf_hash(),
                'role'             => 'customer',
                'name'             => 'Zainab Tariq',
                'email'            => 'zainab.tariq@karigar.local',
                'phone'            => '+92-300-5556677',
                'password'         => 'SecurePass123!',
                'password_confirm' => 'SecurePass123!',
            ]);

        $result->assertRedirectTo('/customer/dashboard');
        $this->seeInDatabase('users', [
            'email' => 'zainab.tariq@karigar.local',
            'role'  => 'customer',
        ]);

        $row = $this->db->table('users')->where('email', 'zainab.tariq@karigar.local')->get()->getRowArray();
        $this->assertNotSame('SecurePass123!', $row['password']);
        $this->assertTrue(password_verify('SecurePass123!', $row['password']));
    }

    public function testProviderRegistrationCreatesProfileAndRedirects(): void
    {
        $services = $this->db->table('services')->select('id')->limit(2)->get()->getResultArray();
        $serviceIds = array_map(static fn (array $row): int => (int) $row['id'], $services);
        $this->assertCount(2, $serviceIds);

        $result = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'provider',
            'name'             => 'Hamza Ali',
            'email'            => 'hamza.ali@karigar.local',
            'phone'            => '+92-333-1231231',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
            'city'             => 'Lahore',
            'service_areas'    => 'Gulberg, DHA',
            'experience'       => '5',
            'service_ids'      => $serviceIds,
        ]);

        $result->assertRedirectTo('/provider/dashboard');
        $user = $this->db->table('users')->where('email', 'hamza.ali@karigar.local')->get()->getRowArray();
        $this->assertSame('provider', $user['role']);
        $this->assertSame('+92-333-1231231', $user['phone']);

        $this->seeInDatabase('provider_profiles', [
            'user_id'             => $user['id'],
            'city'                => 'Lahore',
            'verification_status' => 'pending',
        ]);

        $profile = $this->db->table('provider_profiles')->where('user_id', $user['id'])->get()->getRowArray();
        foreach ($serviceIds as $sid) {
            $this->seeInDatabase('provider_services', [
                'provider_id' => $profile['id'],
                'service_id'  => $sid,
            ]);
        }
    }

    public function testCustomerRegistrationRequiresValidPhoneNumber(): void
    {
        $missingPhone = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'customer',
            'name'             => 'No Phone User',
            'email'            => 'nophone@karigar.local',
            'phone'            => '',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
        ]);
        $missingPhone->assertRedirect();
        $this->dontSeeInDatabase('users', ['email' => 'nophone@karigar.local']);

        $invalidPhone = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'customer',
            'name'             => 'Bad Phone User',
            'email'            => 'badphone@karigar.local',
            'phone'            => 'abc-12',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
        ]);
        $invalidPhone->assertRedirect();
        $this->dontSeeInDatabase('users', ['email' => 'badphone@karigar.local']);
    }

    public function testProviderRegistrationRequiresPhoneCityAndValidServices(): void
    {
        $missingServices = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'provider',
            'name'             => 'No Services Provider',
            'email'            => 'noservices@karigar.local',
            'phone'            => '+92-300-1112233',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
            'city'             => 'Islamabad',
            'service_areas'    => 'F-6, F-7',
            'experience'       => '3',
        ]);
        $missingServices->assertRedirect();
        $this->dontSeeInDatabase('users', ['email' => 'noservices@karigar.local']);

        $invalidServices = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'provider',
            'name'             => 'Invalid Service Provider',
            'email'            => 'invalidservice@karigar.local',
            'phone'            => '+92-300-1112233',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
            'city'             => 'Islamabad',
            'service_areas'    => 'F-6, F-7',
            'experience'       => '3',
            'service_ids'      => [999999],
        ]);
        $invalidServices->assertRedirect();
        $this->dontSeeInDatabase('users', ['email' => 'invalidservice@karigar.local']);
    }

    public function testPublicRegistrationRejectsAdminRole(): void
    {
        $result = $this->post('register', [
            csrf_token()       => csrf_hash(),
            'role'             => 'admin',
            'name'             => 'Fake Admin',
            'email'            => 'fake.admin@karigar.local',
            'password'         => 'SecurePass123!',
            'password_confirm' => 'SecurePass123!',
        ]);

        $result->assertRedirect();
        $this->dontSeeInDatabase('users', ['email' => 'fake.admin@karigar.local']);
    }

    public function testLoginValidatesCredentialsAndRedirectsByRole(): void
    {
        $badLogin = $this->post('login', [
            csrf_token() => csrf_hash(),
            'email'      => 'ayesha.khan@karigar.local',
            'password'   => 'WrongPassword',
        ]);
        $badLogin->assertRedirect();

        $adminLogin = $this->post('login', [
            csrf_token() => csrf_hash(),
            'email'      => 'admin@karigar.local',
            'password'   => 'Karigar@1234',
        ]);
        $adminLogin->assertRedirectTo('/admin/dashboard');
    }

    public function testRoleBasedAccessControlEnforcesPermissions(): void
    {
        $customerSession = [
            'user_id'    => 2,
            'user_name'  => 'Ayesha Khan',
            'user_email' => 'ayesha.khan@karigar.local',
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ];

        $this->withSession($customerSession)->get('customer/dashboard')->assertOK();
        $this->withSession($customerSession)->get('provider/dashboard')->assertStatus(403);
        $this->withSession($customerSession)->get('admin/dashboard')->assertStatus(403);

        $providerSession = [
            'user_id'    => 4,
            'user_name'  => 'Usman Raza',
            'user_email' => 'usman.electric@karigar.local',
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        $this->withSession($providerSession)->get('provider/dashboard')->assertOK();
        $this->withSession($providerSession)->get('customer/dashboard')->assertStatus(403);
        $this->withSession($providerSession)->get('admin/dashboard')->assertStatus(403);

        $adminSession = [
            'user_id'    => 1,
            'user_name'  => 'Karigar Admin',
            'user_email' => 'admin@karigar.local',
            'user_role'  => 'admin',
            'isLoggedIn' => true,
        ];

        $this->withSession($adminSession)->get('admin/dashboard')->assertOK();
        $this->withSession($adminSession)->get('customer/dashboard')->assertStatus(403);
    }

    public function testAuthenticatedProfileAndLogoutDestroySession(): void
    {
        $user = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();

        $sessionData = [
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'user_role'  => $user['role'],
            'isLoggedIn' => true,
        ];

        $profile = $this->withSession($sessionData)->get('profile');
        $profile->assertOK();
        $profile->assertSee('ayesha.khan@karigar.local');

        $logout = $this->withSession($sessionData)->post('logout', [
            csrf_token() => csrf_hash(),
        ]);
        $logout->assertRedirectTo('/login');
        $this->assertNull(session()->get('isLoggedIn'));
    }
}
