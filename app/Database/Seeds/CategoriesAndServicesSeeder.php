<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategoriesAndServicesSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('categories')->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $categories = [
            [
                'name'        => 'Plumbing',
                'description' => 'Pipe repairs, leak detection, bathroom fittings, and water tank maintenance.',
                'services'    => [
                    ['Leak & Pipe Repair', 'Diagnose and fix leaking taps, joints, and concealed pipes.'],
                    ['Bathroom & Kitchen Fittings', 'Install sinks, mixers, showers, and sanitary fixtures.'],
                    ['Water Motor & Tank Service', 'Install or repair domestic water pumps and clean overhead tanks.'],
                ],
            ],
            [
                'name'        => 'Electrical',
                'description' => 'Wiring, breaker panels, lighting, UPS/inverter, and fault troubleshooting.',
                'services'    => [
                    ['Wiring & Short-Circuit Repair', 'Trace electrical faults, replace damaged wiring, and fix breakers.'],
                    ['Fan & Lighting Installation', 'Mount ceiling fans, LED panels, and outdoor fixtures.'],
                    ['UPS & Inverter Setup', 'Install and configure home backup UPS and battery systems.'],
                ],
            ],
            [
                'name'        => 'AC & HVAC',
                'description' => 'Split/inverter AC installation, gas refilling, and seasonal servicing.',
                'services'    => [
                    ['AC General Servicing', 'Deep coil cleaning, drain flushing, and airflow check.'],
                    ['AC Installation & Uninstallation', 'Mount indoor/outdoor units with copper piping and vacuum testing.'],
                    ['Gas Refill & Compressor Repair', 'Leak testing and refrigerant recharge for split and inverter ACs.'],
                ],
            ],
            [
                'name'        => 'Carpentry',
                'description' => 'Custom woodwork, door/lock repairs, and furniture assembly.',
                'services'    => [
                    ['Door & Lock Repair', 'Align doors, replace hinges, and install deadbolts or handles.'],
                    ['Furniture Assembly & Repair', 'Assemble flat-pack furniture and reinforce wooden frames.'],
                ],
            ],
            [
                'name'        => 'Painting & Renovation',
                'description' => 'Interior/exterior painting, dampness treatment, and wall finishing.',
                'services'    => [
                    ['Interior Room Painting', 'Surface preparation, putty, primer, and two-coat emulsion finish.'],
                    ['Dampness & Seepage Treatment', 'Waterproof exterior/interior walls and repair flaking plaster.'],
                ],
            ],
            [
                'name'        => 'Appliance Repair',
                'description' => 'Home appliance diagnostics and repair for refrigerators, washing machines, and geysers.',
                'services'    => [
                    ['Washing Machine Repair', 'Drum, motor, inlet valve, and PCB troubleshooting.'],
                    ['Refrigerator & Deep Freezer Repair', 'Thermostat, relay, and cooling system servicing.'],
                ],
            ],
        ];

        foreach ($categories as $cat) {
            $this->db->table('categories')->insert([
                'name'        => $cat['name'],
                'description' => $cat['description'],
                'created_at'  => $now,
            ]);

            $categoryId = (int) $this->db->insertID();

            foreach ($cat['services'] as [$serviceName, $serviceDesc]) {
                $this->db->table('services')->insert([
                    'category_id' => $categoryId,
                    'name'        => $serviceName,
                    'description' => $serviceDesc,
                    'created_at'  => $now,
                ]);
            }
        }
    }
}
