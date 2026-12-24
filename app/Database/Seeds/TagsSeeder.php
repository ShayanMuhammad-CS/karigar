<?php

namespace App\Database\Seeds;

use App\Libraries\SlugHelper;
use CodeIgniter\Database\Seeder;

class TagsSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // Ensure all services have SEO slugs
        $services = $this->db->table('services')->select('id, name, slug')->get()->getResultArray();
        $serviceMap = [];
        foreach ($services as $srv) {
            if (empty($srv['slug'])) {
                $slug = SlugHelper::uniqueSlug($this->db, 'services', (string) $srv['name'], (int) $srv['id']);
                $this->db->table('services')->where('id', (int) $srv['id'])->update(['slug' => $slug]);
            }
            $serviceMap[$srv['name']] = (int) $srv['id'];
        }

        $admin = $this->db->table('users')->select('id')->where('role', 'admin')->get()->getRowArray();
        $adminId = $admin ? (int) $admin['id'] : null;

        $tagDefinitions = [
            // Skills
            ['name' => 'Emergency Repair', 'type' => 'specialty', 'description' => 'Fast response for urgent household or commercial repairs.'],
            ['name' => 'Same-Day Service', 'type' => 'specialty', 'description' => 'Available for bookings completed within the same day.'],
            ['name' => 'Licensed & Certified', 'type' => 'specialty', 'description' => 'Verified trade skills and certified workmanship.'],
            ['name' => 'Residential', 'type' => 'general', 'description' => 'Services tailored for houses, apartments, and villas.'],
            ['name' => 'Commercial', 'type' => 'general', 'description' => 'Services suitable for offices, shops, and commercial sites.'],
            ['name' => 'Leak Detection', 'type' => 'skill', 'description' => 'Locating concealed water leaks without unnecessary wall damage.'],
            ['name' => 'Pipe Fitting', 'type' => 'skill', 'description' => 'UPVC, PPR, and GI water line installation and repairs.'],
            ['name' => 'Sanitary Installation', 'type' => 'skill', 'description' => 'Fitting basins, mixers, commodes, and shower panels.'],
            ['name' => 'Water Pump Repair', 'type' => 'skill', 'description' => 'Motor rewinding, seal replacement, and pressure pump setup.'],
            ['name' => 'House Wiring', 'type' => 'skill', 'description' => 'New construction and renovation electrical wiring.'],
            ['name' => 'DB Panel Setup', 'type' => 'skill', 'description' => 'Circuit breaker distribution board setup and balancing.'],
            ['name' => 'UPS & Battery', 'type' => 'service', 'description' => 'Backup power inverters, solar-ready UPS, and battery setup.'],
            ['name' => 'LED & Lighting', 'type' => 'service', 'description' => 'Ceiling fans, LED panels, chandeliers, and outdoor lighting.'],
            ['name' => 'Inverter AC', 'type' => 'specialty', 'description' => 'Specialized servicing and diagnostics for DC inverter ACs.'],
            ['name' => 'Gas Charging', 'type' => 'skill', 'description' => 'R410a/R32 refrigerant leak test and vacuum recharge.'],
            ['name' => 'AC Ducting & Piping', 'type' => 'skill', 'description' => 'Copper piping, drain line routing, and outdoor mounting.'],
            ['name' => 'Furniture Polish', 'type' => 'skill', 'description' => 'Refinishing, lacquering, and restoring wooden furniture.'],
            ['name' => 'Locksmith', 'type' => 'skill', 'description' => 'Door alignment, hinges, smart locks, and deadbolt fitting.'],
            ['name' => 'Waterproofing', 'type' => 'service', 'description' => 'Seepage barriers, roof coating, and damp wall treatment.'],
            ['name' => 'Interior Painting', 'type' => 'service', 'description' => 'Putty, primer, emulsion, and textured wall finishes.'],
            ['name' => 'PCB Diagnostics', 'type' => 'skill', 'description' => 'Electronic control board troubleshooting for appliances.'],
            ['name' => 'Freezer Cooling', 'type' => 'service', 'description' => 'Thermostat, relay, and cooling coil repair for refrigerators.'],
            ['name' => 'Eco-Friendly', 'type' => 'specialty', 'description' => 'Low-VOC materials and energy-efficient installations.'],
            ['name' => 'Free Inspection', 'type' => 'specialty', 'description' => 'Initial site visit and quote assessment included.'],
        ];

        $tagMap = [];
        foreach ($tagDefinitions as $def) {
            $slug = SlugHelper::slugify($def['name']);
            $existing = $this->db->table('tags')->select('id')->where('slug', $slug)->get()->getRowArray();
            if ($existing) {
                $tagMap[$def['name']] = (int) $existing['id'];
                continue;
            }

            $this->db->table('tags')->insert([
                'name'        => $def['name'],
                'slug'        => $slug,
                'type'        => $def['type'],
                'description' => $def['description'],
                'status'      => 'approved',
                'approved_by' => $adminId,
                'approved_at' => $now,
                'usage_count' => 0,
                'created_at'  => $now,
            ]);
            $tagMap[$def['name']] = (int) $this->db->insertID();
        }

        // Seed 1 pending tag suggestion from a provider for admin review queue demo
        $usmanUser = $this->db->table('users')->select('id')->where('email', 'usman.electric@karigar.local')->get()->getRowArray();
        if ($usmanUser) {
            $pendingSlug = SlugHelper::slugify('Solar Inverter Setup');
            $existsPending = $this->db->table('tags')->select('id')->where('slug', $pendingSlug)->get()->getRowArray();
            if (! $existsPending) {
                $this->db->table('tags')->insert([
                    'name'         => 'Solar Inverter Setup',
                    'slug'         => $pendingSlug,
                    'type'         => 'specialty',
                    'description'  => 'Hybrid solar inverter configuration and net metering readiness.',
                    'status'       => 'pending',
                    'suggested_by' => (int) $usmanUser['id'],
                    'usage_count'  => 0,
                    'created_at'   => $now,
                ]);
            }
        }

        // Attach tags to services
        $serviceTags = [
            'Leak & Pipe Repair'                  => ['Leak Detection', 'Pipe Fitting', 'Emergency Repair', 'Residential'],
            'Bathroom & Kitchen Fittings'         => ['Sanitary Installation', 'Pipe Fitting', 'Residential', 'Commercial'],
            'Water Motor & Tank Service'          => ['Water Pump Repair', 'Emergency Repair', 'Residential'],
            'Wiring & Short-Circuit Repair'       => ['House Wiring', 'DB Panel Setup', 'Emergency Repair', 'Licensed & Certified', 'Commercial'],
            'Fan & Lighting Installation'         => ['LED & Lighting', 'House Wiring', 'Residential', 'Same-Day Service'],
            'UPS & Inverter Setup'                => ['UPS & Battery', 'DB Panel Setup', 'Licensed & Certified', 'Residential'],
            'AC General Servicing'                => ['Inverter AC', 'Same-Day Service', 'Residential', 'Commercial'],
            'AC Installation & Uninstallation'    => ['Inverter AC', 'AC Ducting & Piping', 'Licensed & Certified', 'Residential'],
            'Gas Refill & Compressor Repair'      => ['Gas Charging', 'Inverter AC', 'Emergency Repair', 'Free Inspection'],
            'Door & Lock Repair'                  => ['Locksmith', 'Same-Day Service', 'Residential'],
            'Furniture Assembly & Repair'         => ['Furniture Polish', 'Residential', 'Commercial'],
            'Interior Room Painting'              => ['Interior Painting', 'Eco-Friendly', 'Residential', 'Commercial'],
            'Dampness & Seepage Treatment'        => ['Waterproofing', 'Interior Painting', 'Free Inspection'],
            'Washing Machine Repair'              => ['PCB Diagnostics', 'Emergency Repair', 'Same-Day Service'],
            'Refrigerator & Deep Freezer Repair'  => ['Freezer Cooling', 'PCB Diagnostics', 'Emergency Repair'],
        ];

        foreach ($serviceTags as $serviceName => $tags) {
            if (! isset($serviceMap[$serviceName])) {
                continue;
            }
            $sid = $serviceMap[$serviceName];
            foreach ($tags as $tagName) {
                if (! isset($tagMap[$tagName])) {
                    continue;
                }
                $tid = $tagMap[$tagName];
                $exists = $this->db->table('service_tags')
                    ->where('service_id', $sid)
                    ->where('tag_id', $tid)
                    ->get()->getRowArray();
                if (! $exists) {
                    $this->db->table('service_tags')->insert([
                        'service_id' => $sid,
                        'tag_id'     => $tid,
                        'created_at' => $now,
                    ]);
                }
            }
        }

        // Attach tags to seeded providers & set optional starting prices on provider_services
        $providerTagsByEmail = [
            'usman.electric@karigar.local'        => ['House Wiring', 'DB Panel Setup', 'UPS & Battery', 'LED & Lighting', 'Emergency Repair', 'Licensed & Certified', 'Same-Day Service'],
            'tariq.plumbing@karigar.local'        => ['Leak Detection', 'Pipe Fitting', 'Sanitary Installation', 'Water Pump Repair', 'Emergency Repair', 'Residential'],
            'kamran.hvac@karigar.local'           => ['Inverter AC', 'Gas Charging', 'AC Ducting & Piping', 'Free Inspection'],
            'fawad.electric.mardan@karigar.local' => ['House Wiring', 'DB Panel Setup', 'UPS & Battery', 'Commercial', 'Residential', 'Licensed & Certified'],
            'sajid.plumbing.mardan@karigar.local' => ['Leak Detection', 'Pipe Fitting', 'Sanitary Installation', 'Water Pump Repair', 'Same-Day Service'],
            'noman.hvac.mardan@karigar.local'     => ['Inverter AC', 'Gas Charging', 'PCB Diagnostics', 'Freezer Cooling', 'Emergency Repair', 'Commercial'],
            'irfan.carpentry.mardan@karigar.local'=> ['Locksmith', 'Furniture Polish', 'Interior Painting', 'Waterproofing', 'Eco-Friendly', 'Residential'],
        ];

        $startingPricesByEmail = [
            'usman.electric@karigar.local' => [
                'Wiring & Short-Circuit Repair' => 1500.00,
                'Fan & Lighting Installation'   => 1000.00,
                'UPS & Inverter Setup'          => 3500.00,
            ],
            'tariq.plumbing@karigar.local' => [
                'Leak & Pipe Repair'          => 1200.00,
                'Bathroom & Kitchen Fittings' => 2500.00,
                'Water Motor & Tank Service'  => 2000.00,
            ],
            'kamran.hvac@karigar.local' => [
                'AC General Servicing'             => 1800.00,
                'AC Installation & Uninstallation' => 4500.00,
                'Gas Refill & Compressor Repair'   => 5000.00,
            ],
            'fawad.electric.mardan@karigar.local' => [
                'Wiring & Short-Circuit Repair' => 1200.00,
                'Fan & Lighting Installation'   => 800.00,
                'UPS & Inverter Setup'          => 3000.00,
            ],
            'sajid.plumbing.mardan@karigar.local' => [
                'Leak & Pipe Repair'          => 900.00,
                'Bathroom & Kitchen Fittings' => 2000.00,
                'Water Motor & Tank Service'  => 1800.00,
            ],
            'noman.hvac.mardan@karigar.local' => [
                'AC General Servicing'               => 1500.00,
                'AC Installation & Uninstallation'   => 4000.00,
                'Gas Refill & Compressor Repair'     => 4500.00,
                'Washing Machine Repair'             => 1600.00,
                'Refrigerator & Deep Freezer Repair' => 2200.00,
            ],
            'irfan.carpentry.mardan@karigar.local' => [
                'Door & Lock Repair'           => 1000.00,
                'Furniture Assembly & Repair'  => 2500.00,
                'Interior Room Painting'       => 8000.00,
                'Dampness & Seepage Treatment' => 6000.00,
            ],
        ];

        foreach ($providerTagsByEmail as $email => $tags) {
            $user = $this->db->table('users')->select('id')->where('email', $email)->get()->getRowArray();
            if (! $user) {
                continue;
            }
            $profile = $this->db->table('provider_profiles')->select('id')->where('user_id', (int) $user['id'])->get()->getRowArray();
            if (! $profile) {
                continue;
            }
            $pid = (int) $profile['id'];

            foreach ($tags as $tagName) {
                if (! isset($tagMap[$tagName])) {
                    continue;
                }
                $tid = $tagMap[$tagName];
                $exists = $this->db->table('provider_tags')
                    ->where('provider_id', $pid)
                    ->where('tag_id', $tid)
                    ->get()->getRowArray();
                if (! $exists) {
                    $this->db->table('provider_tags')->insert([
                        'provider_id' => $pid,
                        'tag_id'      => $tid,
                        'created_at'  => $now,
                    ]);
                }
            }

            if (isset($startingPricesByEmail[$email])) {
                foreach ($startingPricesByEmail[$email] as $serviceName => $price) {
                    if (! isset($serviceMap[$serviceName])) {
                        continue;
                    }
                    $this->db->table('provider_services')
                        ->where('provider_id', $pid)
                        ->where('service_id', $serviceMap[$serviceName])
                        ->where('starting_price IS NULL', null, false)
                        ->update(['starting_price' => $price]);
                }
            }
        }

        // Recalculate usage_count for all tags
        $allTagIds = array_column($this->db->table('tags')->select('id')->get()->getResultArray(), 'id');
        foreach ($allTagIds as $tagId) {
            $tid = (int) $tagId;
            $providerCount = $this->db->table('provider_tags')->where('tag_id', $tid)->countAllResults();
            $serviceCount  = $this->db->table('service_tags')->where('tag_id', $tid)->countAllResults();
            $this->db->table('tags')->where('id', $tid)->update([
                'usage_count' => $providerCount + $serviceCount,
            ]);
        }
    }
}
