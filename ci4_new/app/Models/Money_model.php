<?php
namespace App\Models;

use CodeIgniter\Model;

class Money_model extends Model
{
	public function getTransDetails($trans_type, $start_date, $end_date, $admin_id)
	{
		$builder = $this->db->table('wallet_trans')
			->select('customers.full_name,customers.mobile,wallet_trans.*')
			->join('customers', 'customers.cust_code = wallet_trans.cust_code AND customers.admin_id = ' . $this->db->escape($admin_id), 'inner')
			->where('wallet_trans.type', $trans_type)
			->where('customers.admin_id', $admin_id)
			->where("wallet_trans.created_on >= '" . $end_date . "'")
			->where("wallet_trans.created_on <= '" . $start_date . "'");

		$builder->orderBy('wallet_trans.id', 'desc');
		$query = $builder->get();
		//echo $this->db->last_query();exit;
		return $query->getResult();
	}

	public function getCurrentWalletAmount($cust_code)
	{
		$query = $this->db->table('wallet')
			->select('amount')
			->where(['cust_code' => $cust_code])
			->get();

		$result = $query->getRow();
		return !empty($result) ? $result->amount : 0;
	}

	/**
	 * @Desc: Get manual additions by admin with filters
	 */
	public function getManualAdditions($startDate = null, $endDate = null, $adminId = null)
	{
		$builder = $this->db->table('wallet_trans wt')
			->select('wt.*, c.full_name as customer_name, c.mobile, u.full_name as admin_name')
			->join('customers c', 'c.cust_code = wt.cust_code', 'left')
			->join('tbl_admin_login u', 'u.id = wt.admin_id', 'left')
			->where('wt.source_type', 'a')
			->where('wt.type', 'CR')
			->orderBy('wt.created_on', 'DESC');

		if ($startDate) {
			$builder->where('DATE(wt.created_on) >=', $startDate);
		}
		if ($endDate) {
			$builder->where('DATE(wt.created_on) <=', $endDate);
		}
		if ($adminId) {
			$builder->where('wt.admin_id', $adminId);
		}

		return $builder->get()->getResult();
	}

	/**
	 * @Desc: Get manual withdrawals by admin with filters
	 */
	public function getManualWithdrawals($startDate = null, $endDate = null, $adminId = null)
	{
		$builder = $this->db->table('wallet_trans wt')
			->select('wt.*, c.full_name as customer_name, c.mobile, u.full_name as admin_name')
			->join('customers c', 'c.cust_code = wt.cust_code', 'left')
			->join('tbl_admin_login u', 'u.id = wt.admin_id', 'left')
			->where('wt.source_type', 'a')
			->where('wt.type', 'DR')
			->orderBy('wt.created_on', 'DESC');

		if ($startDate) {
			$builder->where('DATE(wt.created_on) >=', $startDate);
		}
		if ($endDate) {
			$builder->where('DATE(wt.created_on) <=', $endDate);
		}
		if ($adminId) {
			$builder->where('wt.admin_id', $adminId);
		}

		return $builder->get()->getResult();
	}

	/**
	 * @Desc: Get all active admins for filter dropdown
	 */
	public function getAllAdmins()
	{
		return $this->db->table('tbl_admin_login')
			->select('id, full_name')
			->where('is_active', '1')
			->where('is_deleted', '0')
			->orderBy('full_name', 'ASC')
			->get()
			->getResult();
	}
}