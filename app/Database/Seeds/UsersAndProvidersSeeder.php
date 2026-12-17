<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UsersAndProvidersSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('users')->countAllResults() > 0) {
            return;
        }

        $now          = date('Y-m-d H:i:s');
        $passwordHash = password_hash('Karigar@1234', PASSWORD_DEFAULT);

        $users = [
            [
                'name'       => 'Karigar Admin',
                'email'      => 'admin@karigar.local',
                'phone'      => '+92-300-0000001',
                'password'   => $passwordHash,
                'role'       => 'admin',
                'created_at' => $now,
            ],
            [
                'name'       => 'Ayesha Khan',
                'email'      => 'ayesha.khan@karigar.local',
                'phone'      => '+92-300-1112233',
                'password'   => $passwordHash,
                'role'       => 'customer',
                'created_at' => $now,
            ],
            [
                'name'       => 'Bilal Ahmed',
                'email'      => 'bilal.ahmed@karigar.local',
                'phone'      => '+92-321-4445566',
                'password'   => $passwordHash,
                'role'       => 'customer',
                'created_at' => $now,
            ],
            [
                'name'       => 'Usman Raza',
                'email'      => 'usman.electric@karigar.local',
                'phone'      => '+92-333-7778899',
                'password'   => $passwordHash,
                'role'       => 'provider',
                'created_at' => $now,
            ],
            [
                'name'       => 'Tariq Mahmood',
                'email'      => 'tariq.plumbing@karigar.local',
                'phone'      => '+92-345-2223344',
                'password'   => $passwordHash,
                'role'       => 'provider',
                'created_at' => $now,
            ],
            [
                'name'       => 'Kamran Siddiqui',
                'email'      => 'kamran.hvac@karigar.local',
                'phone'      => '+92-312-9990011',
                'password'   => $passwordHash,
                'role'       => 'provider',
                'created_at' => $now,
            ],
        ];

        $this->db->table('users')->insertBatch($users);

        $userIds = [];
        foreach ($this->db->table('users')->select('id, email')->get()->getResultArray() as $row) {
            $userIds[$row['email']] = (int) $row['id'];
        }

        $serviceIds = [];
        foreach ($this->db->table('services')->select('id, name')->get()->getResultArray() as $row) {
            $serviceIds[$row['name']] = (int) $row['id'];
        }

        $profiles = [
            [
                'email'               => 'usman.electric@karigar.local',
                'experience'          => 7,
                'description'         => 'Licensed residential electrician specializing in UPS setups and fault diagnostics.',
                'city'                => 'Islamabad',
                'service_areas'       => 'F-6, F-7, F-8, G-9, G-10',
                'availability'        => 'Mon-Sat, 9:00 AM - 8:00 PM',
                'verification_status' => 'verified',
                'services'            => ['Wiring & Short-Circuit Repair', 'Fan & Lighting Installation', 'UPS & Inverter Setup'],
            ],
            [
                'email'               => 'tariq.plumbing@karigar.local',
                'experience'          => 9,
                'description'         => 'Experienced plumber for concealed leaks, bathroom fittings, and water motor repairs.',
                'city'                => 'Islamabad',
                'service_areas'       => 'F-7, F-8, F-10, G-11, E-11',
                'availability'        => 'Daily, 8:00 AM - 7:00 PM',
                'verification_status' => 'verified',
                'services'            => ['Leak & Pipe Repair', 'Bathroom & Kitchen Fittings', 'Water Motor & Tank Service'],
            ],
            [
                'email'               => 'kamran.hvac@karigar.local',
                'experience'          => 4,
                'description'         => 'Inverter AC technician offering seasonal servicing and refrigerant refilling.',
                'city'                => 'Rawalpindi',
                'service_areas'       => 'Bahria Town, DHA, Saddar, Chaklala Scheme 3',
                'availability'        => 'Mon-Sat, 10:00 AM - 7:00 PM',
                'verification_status' => 'pending',
                'services'            => ['AC General Servicing', 'AC Installation & Uninstallation', 'Gas Refill & Compressor Repair'],
            ],
        ];

        foreach ($profiles as $profile) {
            $this->db->table('provider_profiles')->insert([
                'user_id'               => $userIds[$profile['email']],
                'experience'            => $profile['experience'],
                'description'           => $profile['description'],
                'city'                  => $profile['city'],
                'service_areas'         => $profile['service_areas'],
                'availability'          => $profile['availability'],
                'verification_status'   => $profile['verification_status'],
                'verification_document' => $profile['verification_status'] === 'verified' ? 'uploads/verifications/sample_cnic.pdf' : null,
                'created_at'            => $now,
            ]);

            $providerId = (int) $this->db->insertID();

            foreach ($profile['services'] as $serviceName) {
                if (isset($serviceIds[$serviceName])) {
                    $this->db->table('provider_services')->insert([
                        'provider_id' => $providerId,
                        'service_id'  => $serviceIds[$serviceName],
                        'created_at'  => $now,
                    ]);
                }
            }
        }
    }
}
