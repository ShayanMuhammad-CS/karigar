<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class CatalogAndProvidersTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testServiceCatalogBrowsingAndFiltering(): void
    {
        $all = $this->get('services');
        $all->assertOK();
        $all->assertSee('Plumbing');
        $all->assertSee('Leak &amp; Pipe Repair');

        $plumbing = $this->db->table('categories')->where('name', 'Plumbing')->get()->getRowArray();
        $filtered = $this->get('services?category=' . $plumbing['id']);
        $filtered->assertOK();
        $filtered->assertSee('Leak &amp; Pipe Repair');
        $filtered->assertDontSee('AC General Servicing');

        $searched = $this->get('services?q=Inverter');
        $searched->assertOK();
        $searched->assertSee('UPS &amp; Inverter Setup');
    }

    public function testProviderDiscoveryFiltersByServiceCityAreaAndVerified(): void
    {
        $all = $this->get('providers');
        $all->assertOK();
        $all->assertSee('Usman Raza');
        $all->assertSee('Tariq Mahmood');
        $all->assertSee('Kamran Siddiqui');

        $byArea = $this->get('providers?city=Islamabad&area=F-7&verified_only=1');
        $byArea->assertOK();
        $byArea->assertSee('Usman Raza');
        $byArea->assertSee('Tariq Mahmood');
        $byArea->assertDontSee('Kamran Siddiqui');

        $leakService = $this->db->table('services')->where('name', 'Leak & Pipe Repair')->get()->getRowArray();
        $byService   = $this->get('providers?service_id=' . $leakService['id']);
        $byService->assertOK();
        $byService->assertSee('Tariq Mahmood');
        $byService->assertDontSee('Usman Raza');
    }

    public function testProviderDetailShowsServicesAndHandlesMissingId(): void
    {
        $usmanUser = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $profile   = $this->db->table('provider_profiles')->where('user_id', $usmanUser['id'])->get()->getRowArray();

        $detail = $this->get('providers/' . $profile['id']);
        $detail->assertOK();
        $detail->assertSee('Usman Raza');
        $detail->assertSee('UPS &amp; Inverter Setup');
        $detail->assertSee('F-6, F-7, F-8, G-9, G-10');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('providers/999999');
    }

    public function testProviderProfileManagementIsRoleProtected(): void
    {
        $this->get('provider/profile/edit')->assertRedirectTo('/login');

        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $this->withSession([
            'user_id'    => (int) $customer['id'],
            'user_name'  => $customer['name'],
            'user_email' => $customer['email'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ])->get('provider/profile/edit')->assertStatus(403);
    }

    public function testProviderCanUpdateProfileAreasAvailabilityAndServices(): void
    {
        $providerUser = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $profile      = $this->db->table('provider_profiles')->where('user_id', $providerUser['id'])->get()->getRowArray();
        $acService    = $this->db->table('services')->where('name', 'AC General Servicing')->get()->getRowArray();
        $upsService   = $this->db->table('services')->where('name', 'UPS & Inverter Setup')->get()->getRowArray();

        $session = [
            'user_id'    => (int) $providerUser['id'],
            'user_name'  => $providerUser['name'],
            'user_email' => $providerUser['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        $editPage = $this->withSession($session)->get('provider/profile/edit');
        $editPage->assertOK();
        $editPage->assertSee('Manage Provider Profile');

        $update = $this->withSession($session)->post('provider/profile/update', [
            csrf_token()    => csrf_hash(),
            'city'          => 'Islamabad',
            'experience'    => '8',
            'service_areas' => 'F-6, F-7, E-7',
            'availability'  => 'Daily, 8:00 AM - 8:00 PM',
            'description'   => 'Updated bio with AC and UPS expertise.',
            'service_ids'   => [$acService['id'], $upsService['id']],
        ]);

        $update->assertRedirectTo('/provider/profile/edit');

        $this->seeInDatabase('provider_profiles', [
            'id'            => $profile['id'],
            'experience'    => 8,
            'service_areas' => 'F-6, F-7, E-7',
            'availability'  => 'Daily, 8:00 AM - 8:00 PM',
        ]);

        $this->seeInDatabase('provider_services', [
            'provider_id' => $profile['id'],
            'service_id'  => $acService['id'],
        ]);
        $this->seeInDatabase('provider_services', [
            'provider_id' => $profile['id'],
            'service_id'  => $upsService['id'],
        ]);
    }
}
