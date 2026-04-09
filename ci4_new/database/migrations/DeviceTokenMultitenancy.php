<?php

/**
 * Device Token Multi-Tenancy Migration
 *
 * Purpose: Add admin_id column to device_token table for proper tenant isolation
 * Date: 2026-01-08
 *
 * Description:
 * This migration adds admin_id to the device_token table to ensure proper
 * multi-tenant isolation. Previously, device tokens were only associated
 * with cust_code, which could cause cross-tenant data leakage if customer
 * codes overlap across tenants.
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DeviceTokenMultitenancy extends Migration
{
	public function up()
	{
		// Add admin_id column to device_token table
		$this->db->query("
			ALTER TABLE `device_token`
			ADD COLUMN `admin_id` INT(11) UNSIGNED NULL DEFAULT NULL COMMENT 'Admin ID for multi-tenant isolation'
			AFTER `id`
		");

		// Add index for performance
		$this->db->query("
			ALTER TABLE `device_token`
			ADD INDEX `idx_admin_id` (`admin_id`)
		");

		// Add composite index for common queries (admin_id + cust_code)
		$this->db->query("
			ALTER TABLE `device_token`
			ADD INDEX `idx_admin_cust_code` (`admin_id`, `cust_code`)
		");

		// Backfill existing data - associate tokens with their admin_id from customers table
		$this->db->query("
			UPDATE device_token dt
			INNER JOIN customers c ON c.cust_code = dt.cust_code
			SET dt.admin_id = c.admin_id
			WHERE dt.admin_id IS NULL
		");

		// Now make the column NOT NULL after backfill
		$this->db->query("
			ALTER TABLE `device_token`
			MODIFY COLUMN `admin_id` INT(11) UNSIGNED NOT NULL COMMENT 'Admin ID for multi-tenant isolation'
		");

		echo "Device token multi-tenancy migration completed successfully.\n";
		echo "Added:\n";
		echo "- admin_id column to device_token table\n";
		echo "- Performance indexes for admin_id lookups\n";
		echo "- Backfilled existing records with admin_id from customers table\n";
	}

	public function down()
	{
		// Rollback - remove admin_id column
		$this->db->query("ALTER TABLE `device_token` DROP INDEX `idx_admin_cust_code`");
		$this->db->query("ALTER TABLE `device_token` DROP INDEX `idx_admin_id`");
		$this->db->query("ALTER TABLE `device_token` DROP COLUMN `admin_id`");

		echo "Device token multi-tenancy migration rolled back successfully.\n";
	}
}
