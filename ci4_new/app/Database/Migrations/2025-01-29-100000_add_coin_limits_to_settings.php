<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCoinLimitsToSettings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('settings', [
            'single_min_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '5.00',
                'after'      => 'phonepe_number',
                'comment'    => 'Minimum coin for Single type bidding'
            ],
            'single_max_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '99999.00',
                'after'      => 'single_min_coin',
                'comment'    => 'Maximum coin for Single type bidding'
            ],
            'patti_min_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '5.00',
                'after'      => 'single_max_coin',
                'comment'    => 'Minimum coin for Patti type bidding'
            ],
            'patti_max_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '99999.00',
                'after'      => 'patti_min_coin',
                'comment'    => 'Maximum coin for Patti type bidding'
            ],
            'jodi_min_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '5.00',
                'after'      => 'patti_max_coin',
                'comment'    => 'Minimum coin for Jodi type bidding'
            ],
            'jodi_max_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '99999.00',
                'after'      => 'jodi_min_coin',
                'comment'    => 'Maximum coin for Jodi type bidding'
            ],
            'cp_min_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '5.00',
                'after'      => 'jodi_max_coin',
                'comment'    => 'Minimum coin for CP type bidding'
            ],
            'cp_max_coin' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '99999.00',
                'after'      => 'cp_min_coin',
                'comment'    => 'Maximum coin for CP type bidding'
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('settings', [
            'single_min_coin', 'single_max_coin',
            'patti_min_coin', 'patti_max_coin',
            'jodi_min_coin', 'jodi_max_coin',
            'cp_min_coin', 'cp_max_coin'
        ]);
    }
}
