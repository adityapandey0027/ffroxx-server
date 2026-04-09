<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBiddingSingleValidationIndex extends Migration
{
    public function up()
    {
        // Add composite index for optimized Single type bid limit validation
        // This index covers all WHERE conditions in the bid validation query
        // and improves performance significantly with large datasets
        // (lakhs of records with thousands of daily bids)
        $this->db->query("
            CREATE INDEX idx_bidding_single_validation
            ON bidding(cust_code, game_code, type, admin_id, bid_on, number)
        ");
    }

    public function down()
    {
        $this->db->query("DROP INDEX idx_bidding_single_validation ON bidding");
    }
}
