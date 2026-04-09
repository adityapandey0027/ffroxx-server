<?php
namespace App\Models;

use CodeIgniter\Model;
use App\Libraries\RedisCache;

class Result_model extends Model
{

	protected $db;
	protected ?RedisCache $redisCache = null;

	public function __construct()
	{
		parent::__construct();
		$this->db = \Config\Database::connect();

		// Initialize Redis cache for wallet invalidation
		try {
			$this->redisCache = new RedisCache();
		} catch (\Exception $e) {
			log_message('warning', 'RedisCache not available in Result_model: ' . $e->getMessage());
			$this->redisCache = null;
		}
	}

	/**
	 * Set the database connection from controller
	 * Used to ensure all models use the same db connection within a transaction
	 *
	 * @param \CodeIgniter\Database\BaseConnection $db
	 * @return void
	 */
	public function setDb($db)
	{
		$this->db = $db;
	}

	public function getCategory($where)
	{
		$query = $this->db->table('category')
			->select('*')
			->where('id', $where)
			->get();
		return $query->getRow();
	}

	public function getData($where, $admin_id = null)
	{
		// Get admin_id from SESSION if not provided (not from hardcoded CLIENT_ID)
		if ($admin_id === null) {
			$session = \Config\Services::session();
			$user = $session->get('user');
			$admin_id = $user['user_id'] ?? null;
		}

		// Check if category is common or personal
		$category = $this->getCategoryWithIsCommon($where);

		$query = $this->db->table('game')
			->select('game.*,slot.start_time,slot.end_time')
			->join('category', 'category.id = game.cat_id', 'LEFT')
			->join('slot', 'slot.id = game.slot_id', 'LEFT')
			->where('category.id', $where);

		// Only filter by admin for personal games
		if ($category && $category->is_common == 0) {
			// Personal game: Filter by admin's assigned games
			$query->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id', 'LEFT')
				->where('tbl_admin_games.admin_id', $admin_id);
		}
		// For common games (is_common=1), no admin filtering needed

		return $query->where(['game.status' => 'Y', 'slot.status' => 'Y'])
			->orderBy('slot.start_time', 'asc')
			->get()
			->getResult();
	}

	public function getPrice($cat_id, $type, $admin_id)
	{
		$query = $this->db->table('wining_price')
			->select('*')
			->where('cat_id', $cat_id)
			->where('game_type', $type)
			->where('admin_id', $admin_id)
			->get();
			
		return $query->getRow();
	}

	/**
	 * Get winning price with Redis caching
	 * Use this for read-only price lookups
	 */
	public function getPriceCached($cat_id, $type, $admin_id)
	{
		if ($this->redisCache !== null) {
			$cached = $this->redisCache->getWinningPrice((int)$cat_id, $type, (int)$admin_id);
			if ($cached !== null) {
				return $cached;
			}
		}

		$price = $this->getPrice($cat_id, $type, $admin_id);

		if ($price !== null && $this->redisCache !== null) {
			$this->redisCache->setWinningPrice((int)$cat_id, $type, $price, (int)$admin_id);
		}

		return $price;
	}

	public function getbidding($g_code, $type, $digit, $date)
	{
		$query = $this->db->table('bidding')
			->select('*')
			->where('game_code', $g_code)
			->where('type', $type)
			->where('number', $digit)
			->where('DATE(bid_on)', $date)
			->get();
		return $query->getResult();
	}

	public function getbiddingCustomers($g_code, $type, $digit, $date)
	{
		$query = $this->db->table('bidding')
			->select('*')
			->where('game_code', $g_code)
			->where('type', $type)
			->where('DATE(bid_on)', $date)
			->get();
		return $query->getResult();
	}

	/**
	 * Add balance to customer wallet with row locking
	 * Uses SELECT FOR UPDATE to prevent race conditions
	 *
	 * @param float $amount Amount to add
	 * @param string $cust_code Customer code
	 * @param int|null $admin_id Admin ID for multitenancy filtering
	 * @return int Number of affected rows
	 */
	public function add_balance($amount, $cust_code, $admin_id = null)
	{
		// Lock the row for update to prevent race conditions
		// This must be called within a transaction
		$sql = "SELECT * FROM wallet WHERE cust_code = ?";
		$params = [$cust_code];

		if ($admin_id !== null) {
			$sql .= " AND admin_id = ?";
			$params[] = $admin_id;
		}

		$sql .= " FOR UPDATE";
		$this->db->query($sql, $params);

		// Now update the amount (row is locked until transaction commits)
		$builder = $this->db->table('wallet')
			->where('cust_code', $cust_code);

		if ($admin_id !== null) {
			$builder->where('admin_id', $admin_id);
		}

		$builder->set('amount', '`amount`+' . $amount, FALSE)
			->update();

		$affectedRows = $this->db->affectedRows();

		// Invalidate wallet cache after balance update
		if ($affectedRows > 0 && $this->redisCache !== null) {
			$this->redisCache->invalidateWallet($cust_code, $admin_id);
		}

		return $affectedRows;
	}

	/**
	 * Deduct balance from customer wallet with row locking
	 * Uses SELECT FOR UPDATE to prevent race conditions
	 *
	 * @param float $amount Amount to deduct
	 * @param string $cust_code Customer code
	 * @param int|null $admin_id Admin ID for multitenancy filtering
	 * @return int Number of affected rows
	 */
	public function minus_balance($amount, $cust_code, $admin_id = null)
	{
		// Lock the row for update to prevent race conditions
		// This must be called within a transaction
		$sql = "SELECT * FROM wallet WHERE cust_code = ?";
		$params = [$cust_code];

		if ($admin_id !== null) {
			$sql .= " AND admin_id = ?";
			$params[] = $admin_id;
		}

		$sql .= " FOR UPDATE";
		$this->db->query($sql, $params);

		// Now update the amount (row is locked until transaction commits)
		$builder = $this->db->table('wallet')
			->where('cust_code', $cust_code);

		if ($admin_id !== null) {
			$builder->where('admin_id', $admin_id);
		}

		$builder->set('amount', '`amount`-' . $amount, FALSE)
			->update();

		$affectedRows = $this->db->affectedRows();

		// Invalidate wallet cache after balance update
		if ($affectedRows > 0 && $this->redisCache !== null) {
			$this->redisCache->invalidateWallet($cust_code, $admin_id);
		}

		return $affectedRows;
	}

	/**
	 * Update bidding status to Loss (for common games)
	 * @param array $conditions Array of conditions (type, number, game_code, bid_on)
	 * @return int Number of affected rows
	 */
	public function update_status($conditions)
	{
		$builder = $this->db->table('bidding');

		// Apply conditions if provided
		if (isset($conditions['type'])) {
			$builder->where('bidding.type', $conditions['type']);
		}
		if (isset($conditions['number'])) {
			$builder->where('bidding.number !=', $conditions['number']);
		}
		if (isset($conditions['game_code'])) {
			$builder->where('bidding.game_code', $conditions['game_code']);
		}
		if (isset($conditions['bid_on'])) {
			$builder->where("DATE(bidding.bid_on)", $conditions['bid_on']);
		}

		$builder->update(['bidding.status' => 'L']);
		return $this->db->affectedRows();
	}

	public function getGameData($where)
	{
		$query = $this->db->table('game')
			->select('game.*,category.cat_name,slot.start_time,slot.end_time')
			->join('category', 'category.id = game.cat_id')
			->join('slot', 'slot.id = game.slot_id')
			->where($where)
			->get();
		return $query->getRow();
	}

	public function getlog($where)
	{
		$query = $this->db->table('result_log')
			->select('*')
			->where($where)
			->get();
		return $query->getRow();
	}

	public function getAllGame($category_id)
	{
		$sql = "select name from game where status = 'Y' and cat_id = ?";
		$query = $this->db->query($sql, [$category_id]);
		return array_column($query->getResultArray(), 'name');
	}

	/**
	 * Get category with is_common flag
	 * Determines if a category is common (shared) or personal (admin-specific)
	 *
	 * @param int $cat_id Category ID
	 * @return object Category with is_common flag
	 */
	public function getCategoryWithIsCommon($cat_id)
	{
		$query = $this->db->table('category')
			->select('id, cat_name, is_common')
			->where('id', $cat_id)
			->get();
		return $query->getRow();
	}

	/**
	 * Get bidding records scoped by admin_id
	 * Used for PERSONAL games where only the publishing admin's customers should be processed
	 *
	 * @param string $g_code Game code
	 * @param string $type Game type (Single, Patti, Jodi, CP)
	 * @param string $digit Winning digit/number
	 * @param string $date Bid date
	 * @param int $admin_id Admin ID to filter by
	 * @return array Bidding records for this admin only
	 */
	public function getbiddingForAdmin($g_code, $type, $digit, $date, $admin_id)
	{
		$query = $this->db->table('bidding')
			->select('bidding.*')
			->join('customers', 'customers.cust_code = bidding.cust_code')
			->where('bidding.game_code', $g_code)
			->where('bidding.type', $type)
			->where('bidding.number', $digit)
			->where('DATE(bidding.bid_on)', $date)
			->where('customers.admin_id', $admin_id)
			->get();
		return $query->getResult();
	}

	/**
	 * Get all bidding records for common games
	 * Used for COMMON games where all admins' customers should be processed
	 *
	 * @param string $g_code Game code
	 * @param string $type Game type
	 * @param string $digit Winning digit/number
	 * @param string $date Bid date
	 * @return array All bidding records across all admins
	 */
	public function getbiddingForCommonGame($g_code, $type, $digit, $date)
	{
		// Same as current getbidding() - no admin filter for common games
		return $this->getbidding($g_code, $type, $digit, $date);
	}

	/**
	 * Update bidding status to Loss scoped by admin_id
	 * Used for PERSONAL games
	 *
	 * @param array $conditions Array of conditions (type, number, game_code, bid_on)
	 * @param int $admin_id Admin ID to filter by
	 * @return int Number of affected rows
	 */
	public function update_status_for_admin($conditions, $admin_id)
	{
		// Build WHERE conditions
		$where = [];

		if (isset($conditions['type'])) {
			$where[] = "`type` = " . $this->db->escape($conditions['type']);
		}
		if (isset($conditions['number'])) {
			$where[] = "`number` != " . $this->db->escape($conditions['number']);
		}
		if (isset($conditions['game_code'])) {
			$where[] = "`game_code` = " . $this->db->escape($conditions['game_code']);
		}
		if (isset($conditions['bid_on'])) {
			$where[] = "DATE(`bid_on`) = " . $this->db->escape($conditions['bid_on']);
		}

		$whereClause = !empty($where) ? 'AND ' . implode(' AND ', $where) : '';

		// Use raw SQL with subquery to avoid CI4's UPDATE+JOIN bug
		$sql = "
			UPDATE `bidding`
			SET `status` = 'L'
			WHERE `cust_code` IN (
				SELECT `cust_code` FROM `customers` WHERE `admin_id` = " . $this->db->escape($admin_id) . "
			)
			$whereClause
		";

		$this->db->query($sql);
		return $this->db->affectedRows();
	}

	/**
	 * Get bidding customers scoped by admin_id
	 * Used for PERSONAL games notification logic
	 *
	 * @param string $g_code Game code
	 * @param string $type Game type
	 * @param string $digit Winning digit/number
	 * @param string $date Bid date
	 * @param int $admin_id Admin ID to filter by
	 * @return array Customer codes for this admin only
	 */
	public function getbiddingCustomersForAdmin($g_code, $type, $digit, $date, $admin_id)
	{
		$query = $this->db->table('bidding')
			->distinct()
			->select('bidding.cust_code')
			->join('customers', 'customers.cust_code = bidding.cust_code')
			->where('bidding.game_code', $g_code)
			->where('bidding.type', $type)
			->where('DATE(bidding.bid_on)', $date)
			->where('customers.admin_id', $admin_id)
			->get();
		return $query->getResult();
	}

	/**
	 * Filter winning_data JSON by admin_id
	 * Used during result edit to only reverse winnings for specific admin's customers
	 *
	 * @param string $winning_data_json JSON string of winning data
	 * @param int $admin_id Admin ID to filter by
	 * @return string Filtered JSON string
	 */
	public function filterWinningDataByAdmin($winning_data_json, $admin_id)
	{
		$winning_data = json_decode($winning_data_json, true);
		if (!$winning_data) {
			return '{}';
		}

		$filtered = [];

		foreach ($winning_data as $key => $amount) {
			// Key format: "bid_id_cust_code"
			$parts = explode('_', $key);
			$cust_code = $parts[1] ?? '';

			if (empty($cust_code)) {
				continue;
			}

			// Check if customer belongs to this admin
			$customer = $this->db->table('customers')
				->where('cust_code', $cust_code)
				->where('admin_id', $admin_id)
				->get()
				->getRow();

			if ($customer) {
				$filtered[$key] = $amount;
			}
		}

		return json_encode($filtered);
	}
}