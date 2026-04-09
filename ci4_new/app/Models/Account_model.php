<?php namespace App\Models;

use CodeIgniter\Model;
use App\Policies\AdminPolicy;
use App\DTO\AuthUser;

class Account_model extends Model
{
	/**
	 * Get games based on user
	 *
	 * @param AuthUser $user
	 * @return array
	 */
	public function getActiveAccountList(AuthUser $user)
	{
		$builder = $this->db->table('customers');
		$builder->select('customers.*, wallet.amount as wallet_balance,
			COALESCE(deposits.total_deposit, 0) as total_deposit,
			COALESCE(withdrawals.total_withdrawal, 0) as total_withdrawal,
			COALESCE(profits.total_profit, 0) as profit_now,
			COALESCE(losses.total_loss, 0) as loss_now')
			->join('wallet', 'customers.cust_code = wallet.cust_code')
			->join("(SELECT cust_code, SUM(amount) as total_deposit FROM add_money WHERE status='S' GROUP BY cust_code) deposits", 'customers.cust_code = deposits.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_withdrawal FROM withdraw_money WHERE status='S' GROUP BY cust_code) withdrawals", 'customers.cust_code = withdrawals.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_profit FROM bidding WHERE status='W' GROUP BY cust_code) profits", 'customers.cust_code = profits.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_loss FROM bidding WHERE status IN ('P','L') GROUP BY cust_code) losses", 'customers.cust_code = losses.cust_code', 'left')
			->where('customers.is_deleted', '0')
			->orderBy('customers.created_on', 'DESC');

		$result = AdminPolicy::scope(
			$builder,
			$user,
			'customers.admin_id'
		)->get()->getResult();

		return $result;
	}

	public function getInactiveAccountList($admin_id){
		$builder = $this->db->table('customers');
		$builder->select('customers.*,wallet.amount as wallet_balance')
			->join('wallet','customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
			->where('customers.is_deleted','1')
			->where('customers.admin_id', $admin_id)
			->orderBy('customers.created_on','DESC');
		$query = $builder->get();
		return $query->getResult();
	}

	/**
	 * Get total user
	 *
	 * @param AuthUser $user
	 * @param string $acc_status
	 * @return void
	 */
	public function getTotalUser($user, $acc_status = '0')
	{
		$builder = $this->db->table('customers');
		$builder->select('count(id) as customers')
			->where('customers.is_deleted', $acc_status);
		
		$result = AdminPolicy::scope(
			$builder,
			$user,
			'customers.admin_id'
		)->get()->getRow();

		return $result;
	}

	/**
	 * Get total amount
	 *
	 * @param AuthUser $user
	 * @param string $acc_status
	 * @return void
	 */
	public function getTotalAmount($user, $acc_status = '0')
	{
		$builder = $this->db->table('wallet');
		$builder->select('SUM(amount) as balance')
			->join('customers','customers.cust_code = wallet.cust_code')
			->where('customers.is_deleted', $acc_status);

		$result = AdminPolicy::scope(
			$builder,
			$user,
			'customers.admin_id'
		)->get()->getRow();
			
		return $result;
	}

	public function getDetail($mobile, $admin_id){
		$builder = $this->db->table('customers');
		$builder->select('customers.full_name,customers.cust_code as id, wallet.amount as current_amount')
			->join('wallet','customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
			->where('customers.mobile',$mobile)
			->where('customers.admin_id', $admin_id);

		return $builder->get()?->getRow();
	}
}
