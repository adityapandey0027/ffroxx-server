<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWithdrawalLimitsToSettings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('settings', [
            'max_withdraw_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '99999.99',
                'after'      => 'min_withdraw_amount',
                'comment'    => 'Maximum amount per single withdrawal'
            ],
            'daily_withdraw_count' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 3,
                'after'      => 'max_withdraw_amount',
                'comment'    => 'Maximum number of successful withdrawals per day per customer'
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('settings', ['max_withdraw_amount', 'daily_withdraw_count']);
    }
}
