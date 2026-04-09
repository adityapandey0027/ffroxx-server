<?php

namespace App\Models;

use App\DTO\AuthUser;
use App\Policies\AdminPolicy;
use CodeIgniter\Model;

class Bid_model extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getCategory(AuthUser $user)
    {
        $builder = $this->db->table('category');

        $builder->select('category.*')
                ->join('tbl_admin_games', 'tbl_admin_games.game_category_id = category.id', 'left')
                ->where(['category.status' => 'Y']);

        $builder = AdminPolicy::scope(
            $builder,
            $user,
            'tbl_admin_games.admin_id'
        );

        return $builder->orderBy('tbl_admin_games.display_order', 'ASC')->get()->getResult();
    }

    public function getSlot($game_category_id = 0)
    {
        $builder = $this->db->table('slot');

        $builder->select('slot.*')
        ->where(['slot.status' => 'Y']);
        if ($game_category_id != 0) {
            $builder->where(['slot.cat_id' => $game_category_id]);
        }

        $query = $builder->get();
        return $query->getResult();
    }


    /**
     * Get customer bids
     *
     * @param AuthUser $user
     * @param int $cat_id
     * @param int $slot_id
     * @param string $type
     * @param string $date
     * @return array
     */
    public function get_bid_count($user, $cat_id, $slot_id, $type, $date): array
    {
        $builder = $this->db->table('bidding');
        $builder->select('COUNT(bidding.id) as total, SUM(bidding.amount) as bidding_amount, bidding.number, bidding.type')
            ->join('game', 'game.gcode = bidding.game_code')
            ->join('customers', 'customers.cust_code = bidding.cust_code', 'left')
            ->where('game.cat_id', $cat_id)
            ->where('game.slot_id', $slot_id);

        // Make type filter conditional - only apply if type is provided
        if (!empty($type)) {
            $builder->where('bidding.type', $type);
        }

        $builder->groupBy('bidding.number, bidding.type')
            ->where('DATE(bidding.bid_on)', $date)
            ->orderBy('bidding.type', 'ASC')
            ->orderBy('CAST(bidding.number AS UNSIGNED)', 'ASC');

        $builder = AdminPolicy::scope(
            $builder,
            $user,
            'customers.admin_id'
        );

        $query = $builder->get();
        return $query->getResult();
    }

    public function get_calculation_type($cat_id, $type)
    {
        $builder = $this->db->table('wining_price');
        $builder->select('type, value')
                ->where('cat_id', $cat_id)
                ->where('game_type', $type);

        $query = $builder->get();
        return $query->getRow();
    }

    /**
     * Get all calculation types for a category
     *
     * @param int $cat_id Category ID
     * @return array Array of calculation types indexed by game_type
     */
    public function get_all_calculation_types($cat_id)
    {
        $builder = $this->db->table('wining_price');
        $builder->select('type, value, game_type')
                ->where('cat_id', $cat_id);

        $query = $builder->get();
        $result = [];
        foreach ($query->getResult() as $row) {
            $result[$row->game_type] = $row;
        }

        // Log warning if no wining_price configuration exists for this category
        if (empty($result)) {
            log_message('warning', "No wining_price configuration found for category ID: $cat_id. Profit/Loss calculations will not work correctly.");
        }

        return $result;
    }

    public function get_bid_history($user, $cat_id, $slot_id, $type, $date, $sortBy = 'number', $sortDir = 'asc')
    {
        $builder = $this->db->table('bidding');
        $builder->select('bidding.*, game.name, customers.full_name, customers.mobile')
                ->join('game', 'game.gcode = bidding.game_code')
                ->join('customers', 'customers.cust_code = bidding.cust_code')
                ->where('game.cat_id', $cat_id)
                ->where('game.slot_id', $slot_id);

        // Make type filter conditional - only apply if type is provided
        if (!empty($type)) {
            $builder->where('bidding.type', $type);
        }

        $builder->where('DATE(bidding.bid_on)', $date);

        // Apply dynamic sorting with whitelist validation
        $allowedSortColumns = ['amount', 'number', 'type', 'bid_on'];
        $allowedSortDirections = ['asc', 'desc'];

        $sortBy = in_array($sortBy, $allowedSortColumns) ? $sortBy : 'number';
        $sortDir = strtolower($sortDir);
        $sortDir = in_array($sortDir, $allowedSortDirections) ? $sortDir : 'asc';

        // Use CAST AS UNSIGNED for numeric sorting (prevents "10" before "2")
        if ($sortBy === 'number') {
            $builder->orderBy("CAST(bidding.number AS UNSIGNED)", $sortDir);
        } else {
            $builder->orderBy("bidding.$sortBy", $sortDir);
        }

        // Apply multi-tenant policy - admin only sees their own customers
        $builder = AdminPolicy::scope($builder, $user, 'customers.admin_id' );

        $query = $builder->get();
        return $query->getResult();
    }

    /**
     * Get individual customer bidding history by mobile number
     *
     * @param AuthUser $user Authenticated admin user
     * @param int $cat_id Category ID
     * @param string $number Customer mobile number
     * @param string $date Bid date (Y-m-d format)
     * @return array
     */
    public function get_individual_history(AuthUser $user, $cat_id, $number, $date)
    {
        $builder = $this->db->table('bidding');

        $builder->select('bidding.*, game.name, customers.full_name, customers.mobile')
                ->join('game', 'game.gcode = bidding.game_code')
                ->join('customers', 'customers.cust_code = bidding.cust_code')
                ->where('game.cat_id', $cat_id)
                ->where('customers.mobile', $number)
                ->where('DATE(bidding.bid_on)', $date)
                ->orderBy('bidding.id', 'asc');

        // Apply multi-tenant policy - admin only sees their own customers
        $builder = AdminPolicy::scope($builder, $user, 'customers.admin_id');

        return $builder->get()->getResult();
    }
}