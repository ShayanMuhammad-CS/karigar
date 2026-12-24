<?php

namespace App\Database\Migrations;

use App\Libraries\SlugHelper;
use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateTagsAndSearchEnhancements extends Migration
{
    public function up(): void
    {
        // 1. tags table
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['general', 'skill', 'service', 'specialty'],
                'default'    => 'general',
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'default'    => 'approved',
            ],
            'suggested_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'approved_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'approved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'usage_count' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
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
        $this->forge->addUniqueKey('slug', 'uq_tags_slug');
        $this->forge->addKey(['status', 'usage_count'], false, false, 'idx_tags_status_usage');
        $this->forge->addKey(['type', 'status'], false, false, 'idx_tags_type_status');
        $this->forge->addForeignKey('suggested_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_tags_suggested_by');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_tags_approved_by');
        $this->forge->createTable('tags', true, ['ENGINE' => 'InnoDB']);

        // 2. provider_tags pivot table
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
            'tag_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['provider_id', 'tag_id'], 'uq_provider_tags_pair');
        $this->forge->addKey('tag_id', false, false, 'idx_provider_tags_tag');
        $this->forge->addForeignKey('provider_id', 'provider_profiles', 'id', 'CASCADE', 'CASCADE', 'fk_provider_tags_provider');
        $this->forge->addForeignKey('tag_id', 'tags', 'id', 'CASCADE', 'CASCADE', 'fk_provider_tags_tag');
        $this->forge->createTable('provider_tags', true, ['ENGINE' => 'InnoDB']);

        // 3. service_tags pivot table
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'service_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'tag_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['service_id', 'tag_id'], 'uq_service_tags_pair');
        $this->forge->addKey('tag_id', false, false, 'idx_service_tags_tag');
        $this->forge->addForeignKey('service_id', 'services', 'id', 'CASCADE', 'CASCADE', 'fk_service_tags_service');
        $this->forge->addForeignKey('tag_id', 'tags', 'id', 'CASCADE', 'CASCADE', 'fk_service_tags_tag');
        $this->forge->createTable('service_tags', true, ['ENGINE' => 'InnoDB']);

        // 4. Add SEO slug column to services
        $serviceFields = array_column($this->db->getFieldData('services'), 'name');
        if (! in_array('slug', $serviceFields, true)) {
            $this->forge->addColumn('services', [
                'slug' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 140,
                    'null'       => true,
                    'after'      => 'name',
                ],
            ]);

            $services = $this->db->table('services')->select('id, name')->get()->getResultArray();
            foreach ($services as $srv) {
                $slug = SlugHelper::uniqueSlug($this->db, 'services', (string) $srv['name'], (int) $srv['id']);
                $this->db->table('services')->where('id', (int) $srv['id'])->update(['slug' => $slug]);
            }

            $prefix = $this->db->getPrefix();
            if ($this->db->DBDriver === 'SQLite3') {
                $this->db->query("CREATE UNIQUE INDEX IF NOT EXISTS uq_services_slug ON {$prefix}services (slug)");
            } else {
                $this->db->query("CREATE UNIQUE INDEX uq_services_slug ON {$prefix}services (slug)");
            }
        }

        // 5. Add optional starting_price to provider_services for price filtering
        $psFields = array_column($this->db->getFieldData('provider_services'), 'name');
        if (! in_array('starting_price', $psFields, true)) {
            $this->forge->addColumn('provider_services', [
                'starting_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,2',
                    'null'       => true,
                    'after'      => 'service_id',
                ],
            ]);
        }
    }

    public function down(): void
    {
        $psFields = array_column($this->db->getFieldData('provider_services'), 'name');
        if (in_array('starting_price', $psFields, true)) {
            $this->forge->dropColumn('provider_services', 'starting_price');
        }

        $serviceFields = array_column($this->db->getFieldData('services'), 'name');
        if (in_array('slug', $serviceFields, true)) {
            $prefix = $this->db->getPrefix();
            if ($this->db->DBDriver === 'SQLite3') {
                $this->db->query('DROP INDEX IF EXISTS uq_services_slug');
            } else {
                $this->db->query("DROP INDEX uq_services_slug ON {$prefix}services");
            }
            $this->forge->dropColumn('services', 'slug');
        }

        $this->forge->dropTable('service_tags', true);
        $this->forge->dropTable('provider_tags', true);
        $this->forge->dropTable('tags', true);
    }
}
