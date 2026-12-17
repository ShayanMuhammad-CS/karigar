<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateProviderProfilesAndServicesTables extends Migration
{
    public function up(): void
    {
        // provider_profiles
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'experience' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'service_areas' => [
                'type' => 'TEXT',
            ],
            'availability' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'verification_status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'verified', 'rejected'],
                'default'    => 'pending',
            ],
            'verification_document' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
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
        $this->forge->addUniqueKey('user_id', 'uq_provider_profiles_user');
        $this->forge->addKey(['city', 'verification_status'], false, false, 'idx_provider_city_status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_provider_profiles_user');
        $this->forge->createTable('provider_profiles', true, ['ENGINE' => 'InnoDB']);

        // provider_services
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'provider_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'service_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['provider_id', 'service_id'], 'uq_provider_services_pair');
        $this->forge->addKey('service_id', false, false, 'idx_provider_services_service');
        $this->forge->addForeignKey('provider_id', 'provider_profiles', 'id', 'CASCADE', 'CASCADE', 'fk_provider_services_provider');
        $this->forge->addForeignKey('service_id', 'services', 'id', 'CASCADE', 'CASCADE', 'fk_provider_services_service');
        $this->forge->createTable('provider_services', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('provider_services', true);
        $this->forge->dropTable('provider_profiles', true);
    }
}
