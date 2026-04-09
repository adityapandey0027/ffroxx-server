<?php
namespace App\Models;

use CodeIgniter\Model;
use App\DTO\AuthUser;
use App\Policies\AdminPolicy;

class Game_model extends Model
{
	/**
	 * Get games based on user
	 *
	 * @param AuthUser $user
	 * @return array
	 */
	public function getGames(AuthUser $user): array
	{
		$builder = $this->db->table('game')
			->select('
				game.*,
				category.cat_name,
				category.label,
				slot.start_time,
				slot.end_time
			')
			->join('category', 'category.id = game.cat_id')
			->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id', 'left')
			->join('slot', 'slot.id = game.slot_id', 'left')
			->orderBy('tbl_admin_games.display_order', 'ASC');

		$result = AdminPolicy::scope(
			$builder,
			$user,
			'tbl_admin_games.admin_id'
		)->get()->getResult();

		return $result;
	}

	/**
	 * Get all active categories
	 */
	public function getCategory()
    {
        $builder = $this->db->table('category');
        $builder->select('*')->where(['category.status' => 'Y']);

        $query = $builder->get();
        return $query->getResult();
    }

	/**
	 * Get categories for a specific admin
	 *
	 * @param int $admin_id
	 * @return array
	 */
	public function getCategoryByAdmin(int $admin_id)
	{
		$sql = "SELECT c.*
				FROM category c
				INNER JOIN tbl_admin_games ag ON ag.game_category_id = c.id
				WHERE ag.admin_id = ? AND c.status = 'Y'
				ORDER BY ag.display_order ASC";

		$query = $this->db->query($sql, [$admin_id]);
		return $query->getResult();
	}

	/**
	 * Get game category
	 *
	 * @return array
	 */
	public function getAllCategory()
	{
		$sql = "SELECT * FROM category WHERE is_common = 0";
		return $this->db->query($sql)->getResult();
	}

	/**
	 * Get all slots
	 *
	 * @return array
	 */
	public function getSlot(): array
	{
		$query = $this->db->table('slot')
			->select('slot.*, c.label AS game_category')
			->join('category AS c', 'c.id = slot.cat_id')
			->where(['slot.status' => 'Y'])
			->groupBy('slot.id')
			->get();

		return $query->getResult();
	}

	/**
	 * Get portal games id for admin
	 *
	 * @param int $admin_id
	 * @return array
	 */
	public function getPortalGamesId($admin_id)
	{
		$sql = "SELECT
			ag.game_category_id,
			category.cat_name
		FROM tbl_admin_games ag
		INNER JOIN category ON category.id = ag.game_category_id
		WHERE ag.admin_id = ?";
		$query = $this->db->query($sql, [$admin_id]);

		return $query->getResultArray();
	}

	/**
	 * Save portal games
	 *
	 * @param array $data
	 * @param int $user_id
	 * @return void
	 */
	public function savePortalGames(array $data, int $user_id)
	{
		$sql = "DELETE FROM tbl_admin_games WHERE admin_id = ?";
		$this->db->query($sql, [$user_id]);

		foreach ($data as $game_cat_id) {
			$insert_sql = "INSERT INTO tbl_admin_games (admin_id, game_category_id) VALUES (?, ?)";
			$this->db->query($insert_sql, [$user_id, $game_cat_id]);
		}

		// now insert common game
		$common_sql = "INSERT INTO tbl_admin_games (admin_id, game_category_id)
			SELECT ?, id FROM category WHERE is_common = 1";
		$this->db->query($common_sql, [$user_id]);
	}

}