<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAccountStatusToUsers extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('users', [
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
                'after'      => 'role',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('users', 'is_active');
    }
}
