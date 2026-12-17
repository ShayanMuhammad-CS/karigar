<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MarketplaceSampleSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('job_requests')->countAllResults() > 0) {
            return;
        }

        $now       = date('Y-m-d H:i:s');
        $inFiveDay = date('Y-m-d H:i:s', strtotime('+5 days'));
        $inSixDay  = date('Y-m-d H:i:s', strtotime('+6 days'));

        $ayeshaId = (int) $this->db->table('users')->where('email', 'ayesha.khan@karigar.local')->get()->getRow('id');
        $bilalId  = (int) $this->db->table('users')->where('email', 'bilal.ahmed@karigar.local')->get()->getRow('id');

        $usmanUserId = (int) $this->db->table('users')->where('email', 'usman.electric@karigar.local')->get()->getRow('id');
        $usmanProfId = (int) $this->db->table('provider_profiles')->where('user_id', $usmanUserId)->get()->getRow('id');

        $tariqUserId = (int) $this->db->table('users')->where('email', 'tariq.plumbing@karigar.local')->get()->getRow('id');
        $tariqProfId = (int) $this->db->table('provider_profiles')->where('user_id', $tariqUserId)->get()->getRow('id');

        $leakServiceId = (int) $this->db->table('services')->where('name', 'Leak & Pipe Repair')->get()->getRow('id');
        $upsServiceId  = (int) $this->db->table('services')->where('name', 'UPS & Inverter Setup')->get()->getRow('id');

        // 1. Open job request with quotation awaiting customer selection
        $this->db->table('job_requests')->insert([
            'customer_id'    => $ayeshaId,
            'service_id'     => $leakServiceId,
            'title'          => 'Kitchen sink P-trap leaking under cabinet',
            'description'    => 'Water drips continuously from the PVC joint whenever the sink drains.',
            'city'           => 'Islamabad',
            'area'           => 'F-7',
            'address'        => 'House 14, Street 22, Sector F-7/2, Islamabad',
            'preferred_date' => date('Y-m-d', strtotime('+2 days')),
            'service_method' => 'on_site',
            'status'         => 'open',
            'expires_at'     => $inSixDay,
            'created_at'     => $now,
        ]);
        $openJobId = (int) $this->db->insertID();

        $this->db->table('job_photos')->insert([
            'job_request_id' => $openJobId,
            'image_path'     => 'uploads/jobs/sample_sink_leak.jpg',
            'created_at'     => $now,
        ]);

        $this->db->table('quotations')->insert([
            'job_request_id' => $openJobId,
            'provider_id'    => $tariqProfId,
            'price'          => 2500.00,
            'estimated_time' => '1-2 hours',
            'availability'   => 'Tomorrow 11:00 AM - 2:00 PM',
            'description'    => 'Includes replacement PVC seal and thread tape.',
            'expires_at'     => $inFiveDay,
            'status'         => 'pending',
            'created_at'     => $now,
        ]);

        // 2. Completed job request -> quotation -> booking -> messages -> review -> complaint
        $this->db->table('job_requests')->insert([
            'customer_id'    => $bilalId,
            'service_id'     => $upsServiceId,
            'title'          => 'Install 1200VA inverter UPS with changeover switch',
            'description'    => 'Need clean wiring to main DB box for 3 fans and 6 LED lights.',
            'city'           => 'Islamabad',
            'area'           => 'G-9',
            'address'        => 'Flat 4B, Block 12, Sector G-9/3, Islamabad',
            'preferred_date' => date('Y-m-d', strtotime('-2 days')),
            'service_method' => 'on_site',
            'status'         => 'booked',
            'expires_at'     => $inSixDay,
            'created_at'     => $now,
        ]);
        $bookedJobId = (int) $this->db->insertID();

        $this->db->table('quotations')->insert([
            'job_request_id' => $bookedJobId,
            'provider_id'    => $usmanProfId,
            'price'          => 4500.00,
            'estimated_time' => '2-3 hours',
            'availability'   => 'Same day evening',
            'description'    => 'Full changeover wiring and load testing included.',
            'expires_at'     => $inFiveDay,
            'status'         => 'accepted',
            'created_at'     => $now,
        ]);
        $acceptedQuotationId = (int) $this->db->insertID();

        $this->db->table('bookings')->insert([
            'job_request_id' => $bookedJobId,
            'quotation_id'   => $acceptedQuotationId,
            'customer_id'    => $bilalId,
            'provider_id'    => $usmanProfId,
            'status'         => 'completed',
            'created_at'     => $now,
        ]);
        $bookingId = (int) $this->db->insertID();

        $this->db->table('messages')->insertBatch([
            [
                'booking_id' => $bookingId,
                'sender_id'  => $bilalId,
                'message'    => 'Hi Usman, please bring 7/29 copper wire if needed.',
                'created_at' => $now,
            ],
            [
                'booking_id' => $bookingId,
                'sender_id'  => $usmanUserId,
                'message'    => 'Noted, I will arrive at 5:00 PM with the required materials.',
                'created_at' => $now,
            ],
        ]);

        $this->db->table('reviews')->insert([
            'booking_id'  => $bookingId,
            'customer_id' => $bilalId,
            'provider_id' => $usmanProfId,
            'rating'      => 5,
            'comment'     => 'Punctual, neat DB wiring, and tested backup load thoroughly.',
            'created_at'  => $now,
        ]);

        $this->db->table('notifications')->insertBatch([
            [
                'user_id'    => $ayeshaId,
                'title'      => 'New Quotation Received',
                'message'    => 'Tariq Mahmood submitted a quotation of PKR 2,500 for your plumbing request.',
                'is_read'    => 0,
                'created_at' => $now,
            ],
            [
                'user_id'    => $usmanUserId,
                'title'      => 'Booking Completed & Reviewed',
                'message'    => 'Bilal Ahmed marked your booking completed and left a 5-star review.',
                'is_read'    => 1,
                'created_at' => $now,
            ],
        ]);

        $this->db->table('complaints')->insert([
            'booking_id'       => $bookingId,
            'submitted_by'     => $bilalId,
            'category'         => 'Pricing Clarification',
            'description'      => 'Sample moderation record: extra wire length billed separately.',
            'evidence_image'   => null,
            'status'           => 'open',
            'resolution_notes' => null,
            'created_at'       => $now,
        ]);
    }
}
