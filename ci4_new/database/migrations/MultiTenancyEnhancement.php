<?php

/**
 * Multi-Tenancy Enhancement Migration
 *
 * Purpose: Add admin tracking fields and performance indexes for multi-admin isolation
 * Date: 2026-01-04
 *
 * Description:
 * This migration adds tracking fields to monitor which admin publishes results,
 * improves auditability, and adds performance indexes for common queries.
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MultiTenancyEnhancement extends Migration
{
	public function up()
	{
		// =================================================================
		// CHANGE 1: Add published_by_admin_id to game_result table
		// Purpose: Track which admin published each result for audit trail
		// =================================================================
		$this->db->query("
			ALTER TABLE `game_result`
			ADD COLUMN `published_by_admin_id` INT(11) NULL DEFAULT NULL COMMENT 'Admin who published this result'
			AFTER `published_on`
		");

		// Add index for performance
		$this->db->query("
			ALTER TABLE `game_result`
			ADD INDEX `idx_game_result_admin` (`published_by_admin_id`)
		");

		// Add foreign key constraint
		$this->db->query("
			ALTER TABLE `game_result`
			ADD CONSTRAINT `fk_game_result_admin`
			FOREIGN KEY (`published_by_admin_id`) REFERENCES `tbl_admin_login` (`id`)
			ON DELETE SET NULL
			ON UPDATE CASCADE
		");

		// =================================================================
		// CHANGE 2: Add admin_id to result_log table
		// Purpose: Track which admin's customers are in the winning_data
		// =================================================================
		$this->db->query("
			ALTER TABLE `result_log`
			ADD COLUMN `admin_id` INT(11) NULL DEFAULT NULL COMMENT 'Admin whose customers are in winning_data'
			AFTER `date`
		");

		// Add index for performance
		$this->db->query("
			ALTER TABLE `result_log`
			ADD INDEX `idx_result_log_admin` (`admin_id`)
		");

		// Add foreign key constraint
		$this->db->query("
			ALTER TABLE `result_log`
			ADD CONSTRAINT `fk_result_log_admin`
			FOREIGN KEY (`admin_id`) REFERENCES `tbl_admin_login` (`id`)
			ON DELETE SET NULL
			ON UPDATE CASCADE
		");

		// =================================================================
		// CHANGE 3: Add performance indexes for common queries
		// Purpose: Improve query performance for multi-tenant operations
		// =================================================================

		// Index for bidding table lookups
		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_bidding_cust_code` ON `bidding` (`cust_code`)
		");

		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_bidding_game_code` ON `bidding` (`game_code`)
		");

		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_bidding_bid_on` ON `bidding` (`bid_on`)
		");

		// Index for wallet_trans table lookups
		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_wallet_trans_cust_code` ON `wallet_trans` (`cust_code`)
		");

		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_wallet_trans_type` ON `wallet_trans` (`type`)
		");

		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_wallet_trans_created_on` ON `wallet_trans` (`created_on`)
		");

		// Index for customers table lookups
		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_customers_admin_id` ON `customers` (`admin_id`)
		");

		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_customers_cust_code` ON `customers` (`cust_code`)
		");

		// Index for tbl_admin_games lookups (important for personal games)
		$this->db->query("
			CREATE INDEX IF NOT EXISTS `idx_admin_games_admin_category` ON `tbl_admin_games` (`admin_id`, `game_category_id`)
		");

		// =================================================================
		// CHANGE 4: Update existing result_log records (optional)
		// Purpose: Attempt to update existing records with admin_id
		// Note: This may not update all records if customer info is not available
		// =================================================================
		$this->db->query("
			UPDATE result_log rl
			SET rl.admin_id = (
				SELECT DISTINCT c.admin_id
				FROM customers c
				WHERE FIND_IN_SET(c.cust_code, REPLACE(REPLACE(rl.winning_data, '\"', ''), ':', ',')) > 0
				LIMIT 1
			)
			WHERE rl.admin_id IS NULL
		");

		echo "Multi-tenancy enhancement migration completed successfully.\n";
		echo "Added:\n";
		echo "- published_by_admin_id to game_result table\n";
		echo "- admin_id to result_log table\n";
		echo "- Performance indexes for multi-tenant queries\n";
	}

	public function down()
	{
		// =================================================================
		// ROLLBACK: Remove all changes made by this migration
		// =================================================================

		// Drop foreign keys first
		$this->db->query("ALTER TABLE `game_result` DROP FOREIGN KEY `fk_game_result_admin`");
		$this->db->query("ALTER TABLE `result_log` DROP FOREIGN KEY `fk_result_log_admin`");

		// Drop columns
		$this->db->query("ALTER TABLE `game_result` DROP COLUMN `published_by_admin_id`");
		$this->db->query("ALTER TABLE `result_log` DROP COLUMN `admin_id`");

		// Drop indexes
		$this->db->query("DROP INDEX IF EXISTS `idx_bidding_cust_code` ON `bidding`");
		$this->db->query("DROP INDEX IF EXISTS `idx_bidding_game_code` ON `bidding`");
		$this->db->query("DROP INDEX IF EXISTS `idx_bidding_bid_on` ON `bidding`");
		$this->db->query("DROP INDEX IF EXISTS `idx_wallet_trans_cust_code` ON `wallet_trans`");
		$this->db->query("DROP INDEX IF EXISTS `idx_wallet_trans_type` ON `wallet_trans`");
		$this->db->query("DROP INDEX IF EXISTS `idx_wallet_trans_created_on` ON `wallet_trans`");
		$this->db->query("DROP INDEX IF EXISTS `idx_customers_admin_id` ON `customers`");
		$this->db->query("DROP INDEX IF EXISTS `idx_customers_cust_code` ON `customers`");
		$this->db->query("DROP INDEX IF EXISTS `idx_admin_games_admin_category` ON `tbl_admin_games`");
		$this->db->query("DROP INDEX IF EXISTS `idx_game_result_admin` ON `game_result`");
		$this->db->query("DROP INDEX IF EXISTS `idx_result_log_admin` ON `result_log`");

		echo "Multi-tenancy enhancement migration rolled back successfully.\n";
	}
}
