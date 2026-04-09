<?php
namespace App\Models;

use CodeIgniter\Model;

class Notification_model extends Model
{
	/**
	 * Get all device tokens with optional admin_id filtering
	 *
	 * @param int|null $admin_id Admin ID for multi-tenant filtering
	 * @return array
	 */
	public function getAllDeviceToken($admin_id = null)
	{
		$builder = $this->db->table('device_token')->select('device_token.cust_code, device_token.token');

		// Filter by admin_id for multi-tenant isolation
		if ($admin_id !== null) {
			$builder->join('customers', 'customers.cust_code = device_token.cust_code')
					->where('customers.admin_id', $admin_id);
		}

		return $builder->get()->getResult();
	}

	/**
	 * Get device token for a specific customer with admin_id filtering
	 *
	 * @param string $cust_code Customer code
	 * @param int|null $admin_id Admin ID for multi-tenant filtering
	 * @return object|null
	 */
	public function getUserDeviceToken($cust_code, $admin_id = null)
	{
		$query = $this->db->table('device_token')
			->select('token')
			->where('cust_code', $cust_code)
			->where('token is NOT NULL', NULL, FALSE)
			->where('token !=', '');

		// Filter by admin_id for multi-tenant isolation
		// Note: $admin_id = 0 means common game (no filtering, get token regardless of admin)
		if ($admin_id !== null && $admin_id !== 0) {
			$query->where('admin_id', $admin_id);
		}

		return $query->get()->getRow();
	}
}
