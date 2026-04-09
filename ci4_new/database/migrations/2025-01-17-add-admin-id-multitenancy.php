<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminIdMultitenancy extends Migration
{
    public function up()
    {
        // 1. Add admin_id to wallet table
        $this->db->query("ALTER TABLE wallet ADD COLUMN admin_id INT NULL AFTER cust_code");
        $this->db->query("UPDATE wallet w SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = w.cust_code)");
        $this->db->query("ALTER TABLE wallet MODIFY COLUMN admin_id INT NOT NULL");
        $this->db->query("ALTER TABLE wallet ADD FOREIGN KEY (admin_id) REFERENCES tbl_admin_login(id) ON DELETE CASCADE");

        // 2. Add admin_id to add_money table
        $this->db->query("ALTER TABLE add_money ADD COLUMN admin_id INT NULL AFTER cust_code");
        $this->db->query("UPDATE add_money am SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = am.cust_code)");
        $this->db->query("ALTER TABLE add_money MODIFY COLUMN admin_id INT NOT NULL");

        // 3. Add admin_id to withdraw_money table
        $this->db->query("ALTER TABLE withdraw_money ADD COLUMN admin_id INT NULL AFTER cust_code");
        $this->db->query("UPDATE withdraw_money wm SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = wm.cust_code)");
        $this->db->query("ALTER TABLE withdraw_money MODIFY COLUMN admin_id INT NOT NULL");

        // 4. Add admin_id to bidding table
        $this->db->query("ALTER TABLE bidding ADD COLUMN admin_id INT NULL AFTER cust_code");
        $this->db->query("UPDATE bidding b SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = b.cust_code)");
        $this->db->query("ALTER TABLE bidding MODIFY COLUMN admin_id INT NOT NULL");

        // 5. Add FK to wallet_trans.admin_id (missing in current schema)
        $this->db->query("ALTER TABLE wallet_trans ADD CONSTRAINT fk_wallet_trans_admin FOREIGN KEY (admin_id) REFERENCES tbl_admin_login(id) ON DELETE SET NULL");
    }

    public function down()
    {
        $this->db->query("ALTER TABLE wallet DROP FOREIGN KEY wallet_ibfk_2");
        $this->db->query("ALTER TABLE wallet DROP COLUMN admin_id");
        $this->db->query("ALTER TABLE add_money DROP COLUMN admin_id");
        $this->db->query("ALTER TABLE withdraw_money DROP COLUMN admin_id");
        $this->db->query("ALTER TABLE bidding DROP COLUMN admin_id");
        $this->db->query("ALTER TABLE wallet_trans DROP FOREIGN KEY fk_wallet_trans_admin");
    }
}
