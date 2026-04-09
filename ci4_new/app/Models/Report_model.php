<?php
namespace App\Models;

use CodeIgniter\Model;

class Report_model extends Model
{
	protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }
	
	// public function getCategory($cat_id = '')
	// {
	// 	$builder = $this->db->table('category');
	// 	$builder->select('id,label')
	// 		->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id')
    //         ->where('tbl_admin_games.admin_id', $admin_id)
	// 		->where(['status' => 'Y']);
	// 	if ($cat_id != '') {
	// 		$builder->where('id', $cat_id);
	// 	}

	// 	$query = $builder->get();
	// 	return $query->getResult();
	// }
	public function getCategory($admin_id, $cat_id = '')
	{
		$builder = $this->db->table('category');

		$builder->select('category.id, category.label')
				->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id')
				->where('tbl_admin_games.admin_id', $admin_id)
				->where(['category.status' => 'Y']);

		if ($cat_id != '') {
			$builder->where('category.id', $cat_id);
		}

		$builder->orderBy('tbl_admin_games.display_order', 'ASC');
		$query = $builder->get();
		return $query->getResult();
	}


	/**
	 * Get games by category with admin_id filtering
	 *
	 * @param int $cat_id Category ID
	 * @param int|null $admin_id Admin ID for multi-tenant filtering
	 * @return array
	 */
	public function getGame($cat_id, $admin_id = null)
	{
		$builder = $this->db->table('game')
			->select('id,name,gcode')
			->where(['status' => 'Y', 'cat_id' => $cat_id]);

		// Filter by admin_id for multi-tenant isolation
		if ($admin_id !== null) {
			$builder->join('tbl_admin_games', 'tbl_admin_games.game_category_id = game.cat_id')
					->where('tbl_admin_games.admin_id', $admin_id);
		}

		return $builder->get()->getResult();
	}

	public function getTotalBidingAmount($game_code, $from_date = '', $to_date = '', $admin_id = null)
	{
		$builder = $this->db->table('bidding');
		$builder->selectSum('amount', 'total_bid');
		$builder->select('type');
		$builder->where('game_code', $game_code);

		if ($from_date != '' && $to_date != '') {
			$builder->where('DATE(bid_on) >=', $from_date);
			$builder->where('DATE(bid_on) <=', $to_date);
		}

		// Filter by admin_id for multi-tenant isolation
		if ($admin_id !== null) {
			$builder->join('customers', 'customers.cust_code = bidding.cust_code');
			$builder->where('customers.admin_id', $admin_id);
		}

		$builder->groupBy('type');
		$query = $builder->get();
		// echo $this->db->getLastQuery();
		return $query->getResult();
	}

	public function getSumOfWinAmount($game_code, $from_date = '', $to_date = '', $admin_id = null)
	{
		$builder = $this->db->table('bidding');
		$builder->selectSum('amount', 'total_win');
		$builder->select('type');
		$builder->where('game_code', $game_code);
		$builder->where('status', 'W');

		if ($from_date != '' && $to_date != '') {
			$builder->where('DATE(bid_on) >=', $from_date);
			$builder->where('DATE(bid_on) <=', $to_date);
		}

		// Filter by admin_id for multi-tenant isolation
		if ($admin_id !== null) {
			$builder->join('customers', 'customers.cust_code = bidding.cust_code');
			$builder->where('customers.admin_id', $admin_id);
		}

		$builder->groupBy('type');
		$query = $builder->get();
		// echo $this->db->getLastQuery();exit;
		return $query->getResult();
	}


	public function getWiningPrice($cat_id)
	{
		$query = $this->db->table('wining_price')
			->select('game_type,type,value')
			->where(['cat_id' => $cat_id])
			->get();
		
		return $query->getResult();
	}

	public function getWalletTransactions($mobile, $from_date, $to_date, $admin_id)
	{
		$builder = $this->db->table('wallet_trans')
			->select('wallet_trans.amount,wallet_trans.purpose,wallet_trans.type,wallet_trans.created_on')
			->join('customers', 'customers.cust_code = wallet_trans.cust_code AND customers.admin_id = ' . $this->db->escape($admin_id), 'inner')
			->where('customers.mobile', $mobile)
			->where('customers.admin_id', $admin_id)
			->where('DATE(wallet_trans.created_on) >=', $from_date)
			->where('DATE(wallet_trans.created_on) <=', $to_date);

		$query = $builder->get();
		return $query->getResult();
	}

	/**
	 * Get Customer Financial Report
	 * Returns customers with deposit, withdrawal, balance and profit/loss
	 *
	 * @param int $admin_id Admin ID for multi-tenant filtering
	 * @return array Customer financial data
	 */
	public function getCustomerFinancialReport($admin_id)
	{
		$sql = "
			SELECT
				c.id as customer_id,
				c.cust_code,
				c.mobile,
				COALESCE(w.amount, 0) as current_balance,
				COALESCE(d.total_deposit, 0) as total_deposit,
				COALESCE(wdr.total_withdrawal, 0) as total_withdrawal,
				(COALESCE(wdr.total_withdrawal, 0) + COALESCE(w.amount, 0)) - COALESCE(d.total_deposit, 0) as profit_loss
			FROM customers c
			LEFT JOIN wallet w ON w.cust_code = c.cust_code AND w.admin_id = c.admin_id
			LEFT JOIN (
				SELECT cust_code, SUM(amount) as total_deposit
				FROM add_money
				WHERE status = 'S'
				GROUP BY cust_code
			) d ON d.cust_code = c.cust_code
			LEFT JOIN (
				SELECT cust_code, SUM(amount) as total_withdrawal
				FROM withdraw_money
				WHERE status = 'S'
				GROUP BY cust_code
			) wdr ON wdr.cust_code = c.cust_code
			WHERE c.admin_id = ?
			AND c.is_active = '1'
			AND c.is_deleted = '0'
			ORDER BY profit_loss DESC, c.cust_code ASC
		";

		return $this->db->query($sql, [$admin_id])->getResult();
	}

	/**
	 * Get Customer Financial Report with AJAX support for DataTables
	 * Supports search, pagination, and sorting
	 *
	 * @param int $admin_id Admin ID for multi-tenant filtering
	 * @param string $searchValue Search value for filtering
	 * @param int $start Offset for pagination
	 * @param int $length Number of records to fetch
	 * @param string $orderBy Column to order by
	 * @param string $orderDir Sort direction (ASC/DESC)
	 * @return array Contains 'data', 'totalRecords', 'filteredRecords'
	 */
	public function getCustomerFinancialReportAjax($admin_id, $searchValue = '', $start = 0, $length = 10, $orderBy = 'cust_code', $orderDir = 'ASC')
	{
		// Base query with LEFT JOINs
		$sql = "
			SELECT
				c.id as customer_id,
				c.cust_code,
				c.full_name,
				c.mobile,
				COALESCE(w.amount, 0) as current_balance,
				COALESCE(d.total_deposit, 0) as total_deposit,
				COALESCE(wdr.total_withdrawal, 0) as total_withdrawal,
				(COALESCE(wdr.total_withdrawal, 0) + COALESCE(w.amount, 0)) - COALESCE(d.total_deposit, 0) as profit_loss
			FROM customers c
			LEFT JOIN wallet w ON w.cust_code = c.cust_code AND w.admin_id = c.admin_id
			LEFT JOIN (
				SELECT cust_code, SUM(amount) as total_deposit
				FROM add_money
				WHERE status = 'S'
				GROUP BY cust_code
			) d ON d.cust_code = c.cust_code
			LEFT JOIN (
				SELECT cust_code, SUM(amount) as total_withdrawal
				FROM withdraw_money
				WHERE status = 'S'
				GROUP BY cust_code
			) wdr ON wdr.cust_code = c.cust_code
			WHERE c.admin_id = ?
			AND c.is_active = '1'
			AND c.is_deleted = '0'
		";

		// Add search condition if provided
		$searchCondition = '';
		$params = [$admin_id];
		if (!empty($searchValue)) {
			$searchCondition = " AND (c.full_name LIKE ? OR c.mobile LIKE ? OR c.cust_code LIKE ?)";
			$searchParam = '%' . $searchValue . '%';
			$params[] = $searchParam;
			$params[] = $searchParam;
			$params[] = $searchParam;
		}
		$sql .= $searchCondition;

		// Get total records without search filter
		$countSql = "
			SELECT COUNT(*) as total
			FROM customers c
			WHERE c.admin_id = ?
			AND c.is_active = '1'
			AND c.is_deleted = '0'
		";
		$totalRecords = (int)$this->db->query($countSql, [$admin_id])->getRow()->total;

		// Get filtered records count
		$countSqlWithSearch = "
			SELECT COUNT(*) as total
			FROM customers c
			WHERE c.admin_id = ?
			AND c.is_active = '1'
			AND c.is_deleted = '0'
			$searchCondition
		";
		$filteredRecords = (int)$this->db->query($countSqlWithSearch, $params)->getRow()->total;

		// Add ordering and pagination
		$allowedColumns = ['customer_id', 'cust_code', 'full_name', 'mobile', 'current_balance', 'total_deposit', 'total_withdrawal', 'profit_loss'];
		if (!in_array($orderBy, $allowedColumns)) {
			$orderBy = 'cust_code';
		}
		$orderDir = strtoupper($orderDir) === 'DESC' ? 'DESC' : 'ASC';

		$sql .= " ORDER BY $orderBy $orderDir";
		$sql .= " LIMIT " . (int)$start . ", " . (int)$length;

		// Execute main query
		$data = $this->db->query($sql, $params)->getResult();

		return [
			'data' => $data,
			'totalRecords' => $totalRecords,
			'filteredRecords' => $filteredRecords
		];
	}

}