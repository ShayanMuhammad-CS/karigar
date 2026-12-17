<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UsersAndProvidersSeeder extends Seeder
{
    public function run(): void
    {
        $now          = date('Y-m-d H:i:s');
        $passwordHash = password_hash('Karigar@1234', PASSWORD_DEFAULT);

        $users = [
            [
                'name'  => 'Karigar Admin',
                'email' => 'admin@karigar.local',
                'phone' => '+92-300-0000001',
                'role'  => 'admin',
            ],
            [
                'name'  => 'Ayesha Khan',
                'email' => 'ayesha.khan@karigar.local',
                'phone' => '+92-300-1112233',
                'role'  => 'customer',
            ],
            [
                'name'  => 'Bilal Ahmed',
                'email' => 'bilal.ahmed@karigar.local',
                'phone' => '+92-321-4445566',
                'role'  => 'customer',
            ],
            [
                'name'  => 'Usman Raza',
                'email' => 'usman.electric@karigar.local',
                'phone' => '+92-333-7778899',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Tariq Mahmood',
                'email' => 'tariq.plumbing@karigar.local',
                'phone' => '+92-345-2223344',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Kamran Siddiqui',
                'email' => 'kamran.hvac@karigar.local',
                'phone' => '+92-312-9990011',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Fawad Khan',
                'email' => 'fawad.electric.mardan@karigar.local',
                'phone' => '+92-313-9101122',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Sajid Ullah',
                'email' => 'sajid.plumbing.mardan@karigar.local',
                'phone' => '+92-344-9203344',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Noman Afridi',
                'email' => 'noman.hvac.mardan@karigar.local',
                'phone' => '+92-301-9305566',
                'role'  => 'provider',
            ],
            [
                'name'  => 'Irfanullah',
                'email' => 'irfan.carpentry.mardan@karigar.local',
                'phone' => '+92-332-9407788',
                'role'  => 'provider',
            ],
        ];

        $userIds = [];
        foreach ($users as $u) {
            $existing = $this->db->table('users')->select('id')->where('email', $u['email'])->get()->getRowArray();
            if (is_array($existing)) {
                $userIds[$u['email']] = (int) $existing['id'];
                continue;
            }

            $this->db->table('users')->insert([
                'name'       => $u['name'],
                'email'      => $u['email'],
                'phone'      => $u['phone'],
                'password'   => $passwordHash,
                'role'       => $u['role'],
                'created_at' => $now,
            ]);
            $userIds[$u['email']] = (int) $this->db->insertID();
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
            [
                'email'               => 'fawad.electric.mardan@karigar.local',
                'experience'          => 6,
                'description'         => 'Mardan-based residential and commercial electrician for DB panels, UPS/inverter wiring, and lighting.',
                'city'                => 'Mardan',
                'service_areas'       => 'Sheikh Maltoon Town, Baghdada, Cantt',
                'availability'        => 'Mon-Sat, 9:00 AM - 8:00 PM',
                'verification_status' => 'verified',
                'services'            => ['Wiring & Short-Circuit Repair', 'Fan & Lighting Installation', 'UPS & Inverter Setup'],
            ],
            [
                'email'               => 'sajid.plumbing.mardan@karigar.local',
                'experience'          => 8,
                'description'         => 'Trusted Mardan plumber for pipe leaks, bathroom sanitary fittings, and water bore motor servicing.',
                'city'                => 'Mardan',
                'service_areas'       => 'Par Hoti, Mardan Khas, Charsadda Road',
                'availability'        => 'Daily, 8:00 AM - 7:00 PM',
                'verification_status' => 'verified',
                'services'            => ['Leak & Pipe Repair', 'Bathroom & Kitchen Fittings', 'Water Motor & Tank Service'],
            ],
            [
                'email'               => 'noman.hvac.mardan@karigar.local',
                'experience'          => 5,
                'description'         => 'AC installation, gas recharge, and home appliance repair specialist across Mardan.',
                'city'                => 'Mardan',
                'service_areas'       => 'Sheikh Maltoon Town, Takht Bhai, Cantt',
                'availability'        => 'Mon-Sat, 9:30 AM - 7:30 PM',
                'verification_status' => 'verified',
                'services'            => ['AC General Servicing', 'AC Installation & Uninstallation', 'Gas Refill & Compressor Repair', 'Washing Machine Repair', 'Refrigerator & Deep Freezer Repair'],
            ],
            [
                'email'               => 'irfan.carpentry.mardan@karigar.local',
                'experience'          => 10,
                'description'         => 'Master carpenter and interior painter serving homes and offices in Mardan.',
                'city'                => 'Mardan',
                'service_areas'       => 'Baghdada, Gujrat, Par Hoti',
                'availability'        => 'Mon-Sat, 8:30 AM - 6:30 PM',
                'verification_status' => 'verified',
                'services'            => ['Door & Lock Repair', 'Furniture Assembly & Repair', 'Interior Room Painting', 'Dampness & Seepage Treatment'],
            ],
        ];

        foreach ($profiles as $profile) {
            $userId = $userIds[$profile['email']];
            $existingProfile = $this->db->table('provider_profiles')->select('id')->where('user_id', $userId)->get()->getRowArray();

            if (is_array($existingProfile)) {
                continue;
            }

            $this->db->table('provider_profiles')->insert([
                'user_id'               => $userId,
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
