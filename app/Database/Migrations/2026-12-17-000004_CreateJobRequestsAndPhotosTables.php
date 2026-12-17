<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateJobRequestsAndPhotosTables extends Migration
{
    public function up(): void
    {
        // job_requests
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'customer_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'service_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'description' => [
                'type' => 'TEXT',
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'area' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'address' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'preferred_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'service_method' => [
                'type'       => 'ENUM',
                'constraint' => ['on_site', 'remote', 'pickup'],
                'default'    => 'on_site',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['open', 'pending_booking', 'booked', 'closed', 'expired'],
                'default'    => 'open',
            ],
            'expires_at' => [
                'type' => 'DATETIME',
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['service_id', 'city', 'area', 'status'], false, false, 'idx_job_requests_match');
        $this->forge->addKey(['customer_id', 'status'], false, false, 'idx_job_requests_customer_status');
        $this->forge->addKey('expires_at', false, false, 'idx_job_requests_expires');
        $this->forge->addForeignKey('customer_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_job_requests_customer');
        $this->forge->addForeignKey('service_id', 'services', 'id', 'CASCADE', 'RESTRICT', 'fk_job_requests_service');
        $this->forge->createTable('job_requests', true, ['ENGINE' => 'InnoDB']);

        // job_photos
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'job_request_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'image_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('job_request_id', false, false, 'idx_job_photos_request');
        $this->forge->addForeignKey('job_request_id', 'job_requests', 'id', 'CASCADE', 'CASCADE', 'fk_job_photos_request');
        $this->forge->createTable('job_photos', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('job_photos', true);
        $this->forge->dropTable('job_requests', true);
    }
}
