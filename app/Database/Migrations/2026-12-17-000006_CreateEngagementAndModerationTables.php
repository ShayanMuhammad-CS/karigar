<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateEngagementAndModerationTables extends Migration
{
    public function up(): void
    {
        // notifications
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
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'message' => [
                'type' => 'TEXT',
            ],
            'is_read' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read', 'created_at'], false, false, 'idx_notifications_user_read');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_notifications_user');
        $this->forge->createTable('notifications', true, ['ENGINE' => 'InnoDB']);

        // messages
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'booking_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'sender_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'message' => [
                'type' => 'TEXT',
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['booking_id', 'created_at'], false, false, 'idx_messages_booking_created');
        $this->forge->addKey('sender_id', false, false, 'idx_messages_sender');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE', 'fk_messages_booking');
        $this->forge->addForeignKey('sender_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_messages_sender');
        $this->forge->createTable('messages', true, ['ENGINE' => 'InnoDB']);

        // reviews
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'booking_id' => [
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
            'rating' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
            ],
            'comment' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_id', 'uq_reviews_booking');
        $this->forge->addKey(['provider_id', 'rating'], false, false, 'idx_reviews_provider_rating');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE', 'fk_reviews_booking');
        $this->forge->addForeignKey('customer_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_reviews_customer');
        $this->forge->addForeignKey('provider_id', 'provider_profiles', 'id', 'CASCADE', 'RESTRICT', 'fk_reviews_provider');
        $this->forge->createTable('reviews', true, ['ENGINE' => 'InnoDB']);

        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query('ALTER TABLE reviews ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)');
        }

        // complaints
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'booking_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'submitted_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'description' => [
                'type' => 'TEXT',
            ],
            'evidence_image' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['open', 'under_review', 'resolved', 'dismissed'],
                'default'    => 'open',
            ],
            'resolution_notes' => [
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
        $this->forge->addKey(['booking_id', 'status'], false, false, 'idx_complaints_booking_status');
        $this->forge->addKey(['submitted_by', 'status'], false, false, 'idx_complaints_submitter_status');
        $this->forge->addKey('status', false, false, 'idx_complaints_status');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE', 'fk_complaints_booking');
        $this->forge->addForeignKey('submitted_by', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_complaints_submitter');
        $this->forge->createTable('complaints', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('complaints', true);
        $this->forge->dropTable('reviews', true);
        $this->forge->dropTable('messages', true);
        $this->forge->dropTable('notifications', true);
    }
}
