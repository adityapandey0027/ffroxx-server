<?php
namespace App\Models;

use CodeIgniter\Model;

class Dashboard_model extends Model
{
	public function getAllDeviceToken()
	{
		$query = $this->db->table('device_token')->select('token')->get();
		return $query->getResult();
	}

	/**
	 * Get total active users
	 *
	 * @param int $admin_id
	 * @return object
	 */
	public function getTotalActiveUsers($admin_id)
	{
		$query = $this->db->table('customers')
		->selectCount('id', 'total_user')
		->where(['admin_id' => $admin_id, 'is_active' => '1', 'is_deleted' => '0'])
		->get();

		return $query->getRow();
	}

	/**
	 * Get total withdraw request
	 *
	 * @param int $admin_id
	 * @return object
	 */
	public function getTotalWithdrawRequest($admin_id)
	{
		$sql = "SELECT
			SUM(w.amount) AS total_amount
		FROM withdraw_money w
		INNER JOIN customers c ON c.cust_code = w.cust_code
		WHERE c.admin_id = ? AND w.status = 'P'";

		return $this->db->query($sql, [$admin_id])->getRow();
	}

	/**
	 * Get total withdrawal today for current admin
	 *
	 * @param int $admin_id
	 * @return object
	 */
	public function getTotalWithdrawalToday($admin_id)
	{
		$sql = "SELECT SUM(w.amount) AS total_amount
				FROM withdraw_money w
				INNER JOIN customers c ON c.cust_code = w.cust_code
				WHERE c.admin_id = ? AND w.status = 'S' AND DATE(w.approved_on) = CURDATE()";
		return $this->db->query($sql, [$admin_id])->getRow();
	}

	/**
	 * Get total balance request
	 *
	 * @param int $admin_id
	 * @return void
	 */
	public function getTotalBalanceRequest($admin_id)
	{
		$sql = "SELECT
			SUM(w.amount) AS total_amount
		FROM add_money w
		INNER JOIN customers c ON c.cust_code = w.cust_code
		WHERE c.admin_id = ? AND w.status = 'P'";

		return $this->db->query($sql, [$admin_id])->getRow();
	}

	/**
	 * Get total deposit today
	 *
	 * @param int $admin_id
	 * @return object
	 */
	public function getTotalDepositToday($admin_id)
	{
		$sql = "SELECT
			SUM(w.amount) AS total_amount
		FROM add_money w
		INNER JOIN customers c ON c.cust_code = w.cust_code
		WHERE c.admin_id = ? AND w.status = 'S' AND DATE(w.approved_on) = CURDATE()";

		return $this->db->query($sql, [$admin_id])->getRow();
	}

	/**
	 * Get total wallet balance
	 * 
	 * @param int $admin_id
	 * @return object
	 */
	public function getTotalWalletBalance($admin_id)
	{
		$query = $this->db->table('wallet')
			->selectSum('amount', 'total_amount')
			->join('customers', 'customers.cust_code = wallet.cust_code', 'left')
			->where('customers.is_active', '1')
			->where('customers.is_deleted', '0')
			->where('customers.admin_id', $admin_id)
			->get();

		return $query->getRow();
	}
}
