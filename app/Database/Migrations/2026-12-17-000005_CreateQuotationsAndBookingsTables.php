<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateQuotationsAndBookingsTables extends Migration
{
    public function up(): void
    {
        // quotations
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
            'provider_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'price' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
            ],
            'estimated_time' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'availability' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'selected', 'accepted', 'declined', 'closed', 'expired'],
                'default'    => 'pending',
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
        $this->forge->addUniqueKey(['job_request_id', 'provider_id'], 'uq_quotations_request_provider');
        $this->forge->addKey(['provider_id', 'status'], false, false, 'idx_quotations_provider_status');
        $this->forge->addKey(['job_request_id', 'status'], false, false, 'idx_quotations_request_status');
        $this->forge->addForeignKey('job_request_id', 'job_requests', 'id', 'CASCADE', 'CASCADE', 'fk_quotations_request');
        $this->forge->addForeignKey('provider_id', 'provider_profiles', 'id', 'CASCADE', 'CASCADE', 'fk_quotations_provider');
        $this->forge->createTable('quotations', true, ['ENGINE' => 'InnoDB']);

        // bookings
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
            'quotation_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'customer_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'provider_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'accepted', 'declined', 'in_progress', 'completed', 'cancelled'],
                'default'    => 'pending',
            ],
            'cancellation_reason' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addUniqueKey('quotation_id', 'uq_bookings_quotation');
        $this->forge->addKey(['job_request_id', 'status'], false, false, 'idx_bookings_request_status');
        $this->forge->addKey(['customer_id', 'status'], false, false, 'idx_bookings_customer_status');
        $this->forge->addKey(['provider_id', 'status'], false, false, 'idx_bookings_provider_status');
        $this->forge->addForeignKey('job_request_id', 'job_requests', 'id', 'CASCADE', 'CASCADE', 'fk_bookings_request');
        $this->forge->addForeignKey('quotation_id', 'quotations', 'id', 'CASCADE', 'RESTRICT', 'fk_bookings_quotation');
        $this->forge->addForeignKey('customer_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_bookings_customer');
        $this->forge->addForeignKey('provider_id', 'provider_profiles', 'id', 'CASCADE', 'RESTRICT', 'fk_bookings_provider');
        $this->forge->createTable('bookings', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('bookings', true);
        $this->forge->dropTable('quotations', true);
    }
}
