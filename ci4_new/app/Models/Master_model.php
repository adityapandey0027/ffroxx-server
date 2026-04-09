<?php
namespace App\Models;

use CodeIgniter\Model;

class Master_model extends Model
{
	public function getNews($admin_id)
	{
		$query = $this->db->table('news_update')
			->select('*')
			->where('admin_id', $admin_id)
			->get();

		return $query->getResult();
	}

	public function getSlider($admin_id)
	{
		$query = $this->db->table('slider')
			->select('*')
			->where('admin_id', $admin_id)
			->get();

		return $query->getResult();
	}

	public function getCategory($admin_id)
	{
		$query = $this->db->table('category')
			->select('category.id, category.cat_name, category.label, category.image, category.status, category.is_common')
			->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id')
			->where('tbl_admin_games.admin_id', $admin_id)
			->orderBy('tbl_admin_games.display_order', 'ASC')
			->get();

		return $query->getResult();
	}

	public function getSlots($admin_id)
	{
		$query = $this->db->table('slot')
			->select('slot.*, category.label AS game_category')
			->join('category', 'category.id = slot.cat_id')
			->join('tbl_admin_games', 'tbl_admin_games.game_category_id = slot.cat_id')
			->where('tbl_admin_games.admin_id', $admin_id)
			->groupBy('slot.id')
			->get();

		return $query->getResult();
	}

	public function getactiveCategory($admin_id)
	{
		$query = $this->db->table('category')
			->select('category.id as id, category.label, category.cat_name, category.image, category.status, category.is_common')
			->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id')
			->where('tbl_admin_games.admin_id', $admin_id)
			->where(['category.status' => 'Y'])
			->orderBy('tbl_admin_games.display_order', 'ASC')
			->get();

		return $query->getResult();
	}

	public function getprice($admin_id)
	{
		return $this->db->table('wining_price')
			->select('wining_price.*, category.cat_name as label')
			->join('category', 'category.id = wining_price.cat_id')
			->where('wining_price.admin_id', $admin_id)
			->get()
			->getResult();
	}

	public function checkPrice($data)
	{
		return $this->db->table('wining_price')
			->where('cat_id', $data['cat_id'])
			->where('game_type', $data['game_type'])
			->where('admin_id', $data['admin_id'])
			->get()
			->getRow();
	}

}