<?php

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class KarigarSchemaTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testAllThirteenKarigarTablesExistWithExpectedSeedData(): void
    {
        $expectedTables = [
            'users',
            'provider_profiles',
            'categories',
            'services',
            'provider_services',
            'job_requests',
            'job_photos',
            'quotations',
            'bookings',
            'notifications',
            'messages',
            'reviews',
            'complaints',
        ];

        $tables = $this->db->listTables();

        foreach ($expectedTables as $table) {
            $this->assertContains($table, $tables, "Expected table '{$table}' to exist.");
            $this->assertGreaterThan(0, $this->db->table($table)->countAllResults(), "Expected seeded rows in '{$table}'.");
        }
    }

    public function testUniqueIndexesArePresent(): void
    {
        $uniqueChecks = [
            'users'             => 'uq_users_email',
            'provider_profiles' => 'uq_provider_profiles_user',
            'provider_services' => 'uq_provider_services_pair',
            'quotations'        => 'uq_quotations_request_provider',
            'bookings'          => 'uq_bookings_quotation',
            'reviews'           => 'uq_reviews_booking',
        ];

        foreach ($uniqueChecks as $table => $indexName) {
            $indexes = $this->db->getIndexData($table);
            $this->assertArrayHasKey($indexName, $indexes, "Expected index '{$indexName}' on '{$table}'.");
            $this->assertSame('UNIQUE', $indexes[$indexName]->type, "Expected '{$indexName}' on '{$table}' to be UNIQUE.");
        }
    }
}
