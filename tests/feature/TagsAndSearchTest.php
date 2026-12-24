<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\SearchService;
use App\Models\TagModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class TagsAndSearchTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testTagTablesAndSeoColumnsAreMigratedAndSeeded(): void
    {
        $tables = $this->db->listTables();
        foreach (['tags', 'provider_tags', 'service_tags'] as $table) {
            $this->assertContains($table, $tables);
            $this->assertGreaterThan(0, $this->db->table($table)->countAllResults());
        }

        $serviceCols = array_column($this->db->getFieldData('services'), 'name');
        $psCols      = array_column($this->db->getFieldData('provider_services'), 'name');
        $this->assertContains('slug', $serviceCols);
        $this->assertContains('starting_price', $psCols);

        $upsService = $this->db->table('services')->where('name', 'UPS & Inverter Setup')->get()->getRowArray();
        $this->assertNotEmpty($upsService['slug']);
        $this->assertSame('ups-and-inverter-setup', $upsService['slug']);
    }

    public function testUnifiedSearchFindsByKeywordTagLocationAndFilters(): void
    {
        $all = $this->get('search');
        $all->assertOK();
        $all->assertSee('Discover Providers');
        $all->assertSee('Popular Tags');

        // Search by tag slug
        $byTag = $this->get('search?tag=leak-detection');
        $byTag->assertOK();
        $byTag->assertSee('Tariq Mahmood');
        $byTag->assertSee('Leak &amp; Pipe Repair');
        $byTag->assertDontSee('Usman Raza');

        // Search by keyword matching tag/skill
        $byKeyword = $this->get('search?q=Inverter');
        $byKeyword->assertOK();
        $byKeyword->assertSee('Kamran Siddiqui');
        $byKeyword->assertSee('AC General Servicing');

        // Filter by city + verified_only + max_price
        $filtered = $this->get('search?type=providers&city=Mardan&verified_only=1&max_price=1500');
        $filtered->assertOK();
        $filtered->assertSee('Fawad Khan');
        $filtered->assertSee('Sajid Ullah');
        $filtered->assertDontSee('Usman Raza');

        // Availability filter
        $daily = $this->get('search?type=providers&availability=daily');
        $daily->assertOK();
        $daily->assertSee('Tariq Mahmood');
        $daily->assertSee('Sajid Ullah');
    }

    public function testSearchServiceRelevanceSortingPriceSortingAndPagination(): void
    {
        $search = new SearchService();

        $res = $search->searchProviders(['sort' => 'price_asc'], 1, 3);
        $this->assertSame(3, count($res['items']));
        $this->assertSame(1, $res['page']);
        $this->assertGreaterThanOrEqual(3, $res['total_pages']);
        $this->assertNotEmpty($res['related_tags']);

        $page2 = $search->searchProviders(['sort' => 'price_asc'], 2, 3);
        $this->assertSame(2, $page2['page']);
        $this->assertNotSame($res['items'][0]['id'], $page2['items'][0]['id']);

        // Ensure ascending price ordering
        $this->assertLessThanOrEqual(
            (float) $res['items'][1]['min_price'],
            (float) $res['items'][0]['min_price']
        );

        // Exact provider name should rank first on relevance
        $exact = $search->searchProviders(['q' => 'Tariq Mahmood', 'sort' => 'relevance'], 1, 5);
        $this->assertNotEmpty($exact['items']);
        $this->assertSame('Tariq Mahmood', $exact['items'][0]['name']);

        // Related tags lookup
        $tagModel = new TagModel();
        $leakTag  = $tagModel->findBySlug('leak-detection');
        $this->assertNotNull($leakTag);
        $related = $tagModel->getRelatedTags([(int) $leakTag['id']], 5);
        $this->assertNotEmpty($related);
    }

    public function testSearchSuggestEndpointReturnsGroupedJson(): void
    {
        $empty = $this->get('search/suggest?q=');
        $empty->assertOK();
        $emptyData = json_decode($empty->getJSON(), true);
        $this->assertArrayHasKey('tags', $emptyData);
        $this->assertNotEmpty($emptyData['tags']);

        $res = $this->get('search/suggest?q=AC');
        $res->assertOK();
        $data = json_decode($res->getJSON(), true);
        $this->assertArrayHasKey('services', $data);
        $this->assertArrayHasKey('providers', $data);
        $this->assertArrayHasKey('categories', $data);
        $this->assertArrayHasKey('locations', $data);
        $this->assertNotEmpty($data['services']);
    }

    public function testSeoServiceDetailPageAndSitemap(): void
    {
        $res = $this->get('services/ups-and-inverter-setup');
        $res->assertOK();
        $res->assertSee('UPS &amp; Inverter Setup');
        $body = $res->getBody();
        $this->assertStringContainsString('application/ld+json', $body);
        $this->assertStringContainsString('rel="canonical"', $body);
        $res->assertSee('Usman Raza');
        $res->assertSee('Related Tags');

        $sitemap = $this->get('sitemap.xml');
        $sitemap->assertOK();
        $sitemapBody = $sitemap->response()->getBody();
        $this->assertStringContainsString('application/xml', $sitemap->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('<urlset', $sitemapBody);
        $this->assertStringContainsString('services/ups-and-inverter-setup', $sitemapBody);
        libxml_use_internal_errors(true);
        $parsedXml = simplexml_load_string($sitemapBody);
        $xmlErrors = array_map(static fn ($e): string => trim($e->message), libxml_get_errors());
        libxml_clear_errors();
        $this->assertNotFalse($parsedXml, 'Sitemap XML must be valid XML. Errors: ' . implode('; ', $xmlErrors));

        // Verify JSON-LD parses cleanly
        $this->assertSame(
            1,
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $body, $matches)
        );
        $decodedSchema = json_decode($matches[1], true);
        $this->assertIsArray($decodedSchema);
        $this->assertSame('Service', $decodedSchema['@type'] ?? null);

        // Verify TagsSeeder is idempotent when run again
        $tagCountBefore = $this->db->table('tags')->countAllResults();
        $this->seed(\App\Database\Seeds\TagsSeeder::class);
        $this->assertSame($tagCountBefore, $this->db->table('tags')->countAllResults());

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('services/non-existent-service-slug');
    }

    public function testProviderCanSelectTagsUpdatePricesAndSuggestNewTag(): void
    {
        $user    = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $profile = $this->db->table('provider_profiles')->where('user_id', $user['id'])->get()->getRowArray();
        $ups     = $this->db->table('services')->where('name', 'UPS & Inverter Setup')->get()->getRowArray();
        $ecoTag  = $this->db->table('tags')->where('slug', 'eco-friendly')->get()->getRowArray();

        $session = [
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'user_role'  => 'provider',
            'isLoggedIn' => true,
        ];

        // Update profile with starting price & selected tag
        $update = $this->withSession($session)->post('provider/profile/update', [
            csrf_token()     => csrf_hash(),
            'city'           => 'Islamabad',
            'experience'     => '8',
            'service_areas'  => 'F-6, F-7, F-8',
            'availability'   => 'Mon-Sat, 9:00 AM - 8:00 PM',
            'description'    => 'Solar-ready UPS and eco wiring expert.',
            'service_ids'    => [$ups['id']],
            'starting_prices' => [$ups['id'] => '4200'],
            'tags_submitted' => '1',
            'tag_ids'        => [$ecoTag['id']],
        ]);
        $update->assertRedirectTo('/provider/profile/edit');

        $this->seeInDatabase('provider_services', [
            'provider_id'    => $profile['id'],
            'service_id'     => $ups['id'],
            'starting_price' => 4200.00,
        ]);
        $this->seeInDatabase('provider_tags', [
            'provider_id' => $profile['id'],
            'tag_id'      => $ecoTag['id'],
        ]);

        // Suggest a new tag
        $suggest = $this->withSession($session)->post('provider/tags/suggest', [
            csrf_token()      => csrf_hash(),
            'tag_name'        => 'Smart Home Automation',
            'tag_type'        => 'specialty',
            'tag_description' => 'Wi-Fi switches and smart home wiring.',
        ]);
        $suggest->assertRedirectTo('/provider/profile/edit#suggest-tag');

        $this->seeInDatabase('tags', [
            'slug'         => 'smart-home-automation',
            'status'       => 'pending',
            'suggested_by' => $user['id'],
        ]);

        // Duplicate suggestion does not create another row
        $this->withSession($session)->post('provider/tags/suggest', [
            csrf_token() => csrf_hash(),
            'tag_name'   => 'Smart Home Automation',
            'tag_type'   => 'specialty',
        ])->assertRedirectTo('/provider/profile/edit#suggest-tag');

        $this->assertSame(
            1,
            $this->db->table('tags')->where('slug', 'smart-home-automation')->countAllResults()
        );
    }

    public function testAdminTagApprovalRejectionAndRoleProtection(): void
    {
        $customer = $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRowArray();
        $provider = $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        $admin    = $this->db->table('users')->where('email', 'admin@karigar.local')->get()->getRowArray();
        $profile  = $this->db->table('provider_profiles')->where('user_id', $provider['id'])->get()->getRowArray();

        // Guest redirected, customer forbidden
        $this->get('admin/tags')->assertRedirectTo('/login');
        $this->withSession([
            'user_id'    => (int) $customer['id'],
            'user_role'  => 'customer',
            'isLoggedIn' => true,
        ])->get('admin/tags')->assertStatus(403);

        $adminSession = [
            'user_id'    => (int) $admin['id'],
            'user_name'  => $admin['name'],
            'user_email' => $admin['email'],
            'user_role'  => 'admin',
            'isLoggedIn' => true,
        ];

        $page = $this->withSession($adminSession)->get('admin/tags');
        $page->assertOK();
        $page->assertSee('Solar Inverter Setup');

        // Approve pending tag seeded for Usman
        $pendingTag = $this->db->table('tags')->where('slug', 'solar-inverter-setup')->get()->getRowArray();
        $this->withSession($adminSession)->post('admin/tags/' . $pendingTag['id'] . '/approve', [
            csrf_token() => csrf_hash(),
        ])->assertRedirect();

        $this->seeInDatabase('tags', [
            'id'     => $pendingTag['id'],
            'status' => 'approved',
        ]);
        // Auto-attached to suggesting provider
        $this->seeInDatabase('provider_tags', [
            'provider_id' => $profile['id'],
            'tag_id'      => $pendingTag['id'],
        ]);
        // Notification created for provider
        $this->seeInDatabase('notifications', [
            'user_id' => $provider['id'],
            'title'   => 'Tag Suggestion Approved',
        ]);

        // Admin creates a new tag and deletes it
        $this->withSession($adminSession)->post('admin/tags', [
            csrf_token()  => csrf_hash(),
            'name'        => 'Pool Maintenance',
            'type'        => 'service',
            'description' => 'Swimming pool cleaning and pump servicing.',
        ])->assertRedirectTo('/admin/tags');

        $created = $this->db->table('tags')->where('slug', 'pool-maintenance')->get()->getRowArray();
        $this->assertNotNull($created);
        $this->assertSame('approved', $created['status']);

        $this->withSession($adminSession)->post('admin/tags/' . $created['id'] . '/delete', [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo('/admin/tags');

        $this->dontSeeInDatabase('tags', ['slug' => 'pool-maintenance']);
    }
}
