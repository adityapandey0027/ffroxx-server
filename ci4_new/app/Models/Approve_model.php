<?php
namespace App\Models;

use App\DTO\AuthUser;
use App\Policies\AdminPolicy;
use CodeIgniter\Model;


class Approve_model extends Model
{

	protected $db;
	public function __construct()
	{
		// parent::__construct(); // Not needed in CI4 Model
		parent::__construct(); 
    $this->db = \Config\Database::connect();
		date_default_timezone_set('Asia/Kolkata');
	}

	/**
	 * Get transfer request
	 * 
	 * @param AuthUser $user
	 * @param string $table_name
	 * @param string $id
	 * @return void
	 */
	public function getTransferRequest(AuthUser $user, $table_name, $id = '')
	{
		$start_date = date('Y-m-d', strtotime(date('Y-m-d') . ' +1 day'));
		$end_date = date('Y-m-d', strtotime(date('Y-m-d') . ' -5 day'));

		$builder = $this->db->table($table_name);

		if ($id != '') {
			$builder->where("$table_name.id", $id);
		}

		$builder->select("customers.full_name, customers.mobile, customers.acc_number, customers.bank_name, customers.ifsc_code, customers.branch, customers.ac_holder, customers.paytm_number, customers.gpay_number, customers.phonepay_number, customers.upi, $table_name.*, wallet.amount as wallet_balance,
			COALESCE(deposits.total_deposit, 0) as total_deposit,
			COALESCE(withdrawals.total_withdrawal, 0) as total_withdrawal,
			COALESCE(profits.total_profit, 0) as profit_now,
			COALESCE(losses.total_loss, 0) as loss_now")
			->join('customers', "$table_name.cust_code = customers.cust_code")
			->join('wallet', "customers.cust_code = wallet.cust_code")
			->join("(SELECT cust_code, SUM(amount) as total_deposit FROM add_money WHERE status='S' GROUP BY cust_code) deposits", 'customers.cust_code = deposits.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_withdrawal FROM withdraw_money WHERE status='S' GROUP BY cust_code) withdrawals", 'customers.cust_code = withdrawals.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_profit FROM bidding WHERE status='W' GROUP BY cust_code) profits", 'customers.cust_code = profits.cust_code', 'left')
			->join("(SELECT cust_code, SUM(amount) as total_loss FROM bidding WHERE status IN ('P','L') GROUP BY cust_code) losses", 'customers.cust_code = losses.cust_code', 'left')
			->orderBy("$table_name.id", "desc")
			->where("$table_name.status !=", 'F')
			->where("$table_name.requested_on >=", $end_date)
			->where("$table_name.requested_on <=", $start_date);

		$builder = AdminPolicy::scope(
			$builder,
			$user,
			'customers.admin_id'
		);
		
		$query = $builder->get();
		if ($id != '') {
			return $query->getRow();
		} else {
			return $query->getResult();
		}
	}

	/**
	 * @Desc: Approve Deposit Request
	 */
	public function approve_deposit_request($id, $admin_id)
	{
		$sql = "SELECT am.*, c.admin_id
				FROM add_money am
				INNER JOIN customers c ON c.cust_code = am.cust_code
				WHERE am.id = ? AND c.admin_id = ?";
		$row = $this->db->query($sql, [$id, $admin_id])->getRow();

		if (!$row) {
			return false;
		}

		$data = array(
			'approved_by' => authUserId(),
			'approved_on' => date('Y-m-d H:i:s'),
			'status' => 'S'
		);

		$this->db->table('add_money')->update($data, ['id' => $id]);

		$wallet = new Wallet();
		$txn_data = array(
			'cust_code' => $row->cust_code,
			'amount' => $row->amount,
			'type' => 'CR',
			'purpose' => 'Deposit Request Approved',
			'source_type' => 'w',
			'admin_id' => $admin_id
		);
		$wallet->add_transaction($txn_data);
		// Note: add_transaction() already calls sync_wallet_balance() internally
		// No need to call add_balance() separately - it would cause double credit

		return true;
	}

	/**
	 * @Desc: Approve Withdraw Request
	 */
	public function approve_withdraw_request($id, $txn_ref_id = NULL)
	{
		$conditions = array('id' => $id);
		$data = array(
			'txn_ref_id' => !empty($txn_ref_id) ? $txn_ref_id : get_transaction_code(), // Helper function
			'approved_by' => get_user(), // Helper function
			'approved_on' => date('Y-m-d H:i:s'),
			'status' => 'S'
		);

		$this->db->table('withdraw_money')->where($conditions)->update($data);
		return $this->db->affectedRows();
	}
}