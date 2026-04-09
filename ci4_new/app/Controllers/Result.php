<?php
namespace App\Controllers;

use App\Models\Result_model;
use App\Models\Notification_model;
use App\Models\Wallet;
use App\Models\Common_model;

class Result extends BaseController
{
	protected $result;
	protected $notification;
	protected $wallet;
	protected $com;

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		check_authentic_user();
		$this->result = new Result_model();
		$this->notification = new Notification_model();
		$this->wallet = new Wallet();
		$this->com = new Common_model();
	}

	public function index($id)
	{
		$data['result'] = $this->result->getData($id);
		$data['category'] = $this->result->getCategory($id);

		echo view('layout/header');
		echo view('result/result', $data);
		echo view('layout/footer');
	}

	public function declare($id)
	{
		$data['games'] = $this->result->getData($id);
		echo view('layout/header');
		echo view('result/declare', $data);
		echo view('layout/footer');
	}

	public function declare_result($id)
	{
		$session = session();

		if ($this->request->getMethod() == 'post') {
			$digit = $this->request->getPost('digit');
			$game_code = $this->request->getPost('game_code');
			$cat_id = $this->request->getPost('cat_id');
			$date = $this->request->getPost('date');

			$user = $session->get('user');
			$admin_id = $user['user_id'] ?? null;

			$category_info = $this->result->getCategoryWithIsCommon($cat_id);
			$is_common_game = $category_info->is_common ?? 0;

			$single_price = $this->result->getPriceCached($cat_id, 'single', $admin_id);
			$patti_price = $this->result->getPriceCached($cat_id, 'patti', $admin_id);

			if (!$single_price || !$patti_price) {
				$this->session->setFlashdata('msg', 'Winning prices not set for this admin.');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->back();
			}

			$single_digit = $digit % 10;

			if ($is_common_game) {
				$single_winners = $this->result->getbiddingForCommonGame($game_code, 'single', $single_digit, $date);
				$patti_winners = $this->result->getbiddingForCommonGame($game_code, 'patti', $digit, $date);
			} else {
				$single_winners = $this->result->getbiddingForAdmin($game_code, 'single', $single_digit, $date, $admin_id);
				$patti_winners = $this->result->getbiddingForAdmin($game_code, 'patti', $digit, $date, $admin_id);
			}

			$winners = array_merge($single_winners, $patti_winners);
			$users_arr = [];

			$this->db->transStart();

			foreach ($winners as $winner) {
				$multiplier = ($winner->type == 'single') ? $single_price->value : $patti_price->value;
				$win_amount = $winner->amount * $multiplier;

				$customer_admin_id = $winner->admin_id ?? null;

				$this->result->add_balance($win_amount, $winner->cust_code, $customer_admin_id);

				$this->db->table('bidding')->where('id', $winner->id)->update(['status' => 'W']);

				$users_arr[] = $winner->cust_code;
			}

			if ($is_common_game) {
				$this->result->update_status(['game_code' => $game_code, 'bid_on' => $date]);
			} else {
				$this->result->update_status_for_admin(['game_code' => $game_code, 'bid_on' => $date], $admin_id);
			}

			$log_data = [
				'game_id' => $id,
				'result' => $digit,
				'date' => $date,
				'admin_id' => $admin_id,
				'created_at' => date('Y-m-d H:i:s')
			];
			$this->com->add($log_data, 'result_log');

			$this->db->transComplete();

			if ($this->db->transStatus() === FALSE) {
				$this->session->setFlashdata('msg', 'Transaction failed while declaring result.');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->back();
			}

			$notif_admin_id = $is_common_game ? 0 : $admin_id;
			$this->sendNotificationUser("Result Declared", "Result for game $game_code is $digit", $users_arr, $notif_admin_id);

			$this->session->setFlashdata('msg', 'Result declared successfully');
			$this->session->setFlashdata('msg_class', 'success');
			return redirect()->to(admin_url('result/declare/' . $cat_id));
		}
	}
	/**
	 * EDIT RESULT - With Database Transaction
	 * All operations are wrapped in a transaction to ensure atomicity.
	 * If any operation fails, all changes are rolled back.
	 */
	public function edit()
	{
		$session = session();

		if ($this->request->getMethod() === 'POST') {
			// Result Published Date (convert dd/mm/yyyy to Y-m-d)
			$result_date = date(
				'Y-m-d',
				strtotime(str_replace('/', '-', $this->request->getPost('edit_result_date')))
			);

			$category_id = $this->request->getPost('cat_id');
			$game_code = $this->request->getPost('g_code');
			$prev_code = $this->request->getPost('prev_code') ? $this->request->getPost('prev_code') : 0;
			$all_custcode_data = [];
			// types array from POST (Single, Patti, Jodi, CP, etc.)
			$types = $this->request->getPost('type');
			if (!is_array($types)) {
				$types = [];
			}

			// =================================================================
			// START DATABASE TRANSACTION
			// All operations below must succeed or all will be rolled back
			// Note: Using $this->db ensures all models use the same connection
			// =================================================================
			$this->db->transStart();

			try {
				// Share the db connection with models for transaction consistency
				// This ensures all queries use the same connection within the transaction
				$this->result->setDb($this->db);
				$this->com->setDb($this->db);
				$this->wallet->setDb($this->db);

				// Get admin_id from SESSION (not from hardcoded CLIENT_ID)
				$user = $session->get('user');
				$admin_id = $user['user_id'] ?? null;

				// =================================================================
				// CHECK: Is this a common game or personal game?
				// NOTE: This check is OUTSIDE the foreach loop so it's available for notification sending
				// =================================================================
				$category_info = $this->result->getCategoryWithIsCommon($category_id);
				$is_common_game = $category_info->is_common ?? 0;

				foreach ($types as $key => $value) {
					if ($value === '' || $value === null) {
						continue;
					}

					// Get existing winning log
					$where_log = [
						'game_code' => $game_code,
						'type' => $key,
						'date' => $result_date
					];
					$result_log = $this->result->getlog($where_log);
					$winning_data = [];
					if ($result_log && !empty($result_log->winning_data)) {
						$winning_data = json_decode($result_log->winning_data, true) ?? [];
					}

					// For personal games, filter winning_data to only include this admin's customers
					if (!$is_common_game && !empty($winning_data)) {
						$winning_data = json_decode($this->result->filterWinningDataByAdmin(json_encode($winning_data), $admin_id), true) ?? [];
					}
					// =================================================================

					// Reverse previous winnings: deduct amounts
					$edit_txn_data = [];

					// Get game name for transaction description
					$game_info = $this->result->getGameData(['game.gcode' => $game_code]);
					$game_name_for_purpose = $game_info->name ?? 'Game';

					foreach ($winning_data as $customer_code_with_suffix => $amount) {
						// Extract original cust_code by splitting on underscore (key format: bid_id_cust_code)
						$parts = explode('_', $customer_code_with_suffix, 2);
						$cust_code = $parts[1] ?? $customer_code_with_suffix;

						// Get customer's admin_id
						$customer = $this->db->table('customers')
							->select('admin_id')
							->where('cust_code', $cust_code)
							->get()
							->getRow();

						$customer_admin_id = $customer->admin_id ?? null;

						// Get wallet balance before deduction
						$cust_wallet_balance = $this->wallet->get_balance($cust_code, $customer_admin_id);

						// Deduct balance with customer's admin_id
						$this->result->minus_balance($amount, $cust_code, $customer_admin_id);

						// Prepare transaction entry (debit)
						$edit_txn_data[] = [
							'cust_code' => $cust_code,
							'trans_code' => get_transaction_code(),
							'amount' => $amount,
							'prev_amount' => $cust_wallet_balance,
							'current_amount' => ($cust_wallet_balance - $amount),
							'purpose' => 'Result Edited - ' . $game_name_for_purpose,
							'type' => 'DR',
							'txn_reference' => $game_code,
							'admin_id' => $customer_admin_id,
							'created_on' => date('Y-m-d H:i:s')
						];
					}

					// Insert edit transactions (batch)
					if (count($edit_txn_data) > 0) {
						$this->db->table('wallet_trans')->insertBatch($edit_txn_data);
					}

					// Edit game_result row (update)
					$data_add = [
						'id' => 1, // kept to match original pattern if Common_model expects 'id' to decide update
						'type' => $key,
						'win_number' => $value
					];
					$where_result = [
						'game_code' => $game_code,
						'type' => $key,
						'DATE(published_on)' => $result_date
					];
					$this->com->add($data_add, 'game_result', $where_result);

					// Get winning price details (cached)
					$winning_price = $this->result->getPriceCached($category_id, $key, $admin_id);

					if (!$winning_price) {
						throw new \Exception("Winning price not set for type: {$key}");
					}
					if ($is_common_game) {
						$bidding_customers = $this->result->getbiddingCustomers($game_code, $key, $value, $result_date);
					} else {
						$bidding_customers = $this->result->getbiddingCustomersForAdmin($game_code, $key, $value, $result_date, $admin_id);
					}
					foreach ($bidding_customers as $b) {
						$all_custcode_data[] = $b->cust_code;
					}

					// Get bidding records for the new win number
					// For common games: get all bids across all admins
					// For personal games: get only this admin's bids
					if ($is_common_game) {
						$bidding = $this->result->getbiddingForCommonGame($game_code, $key, $value, $result_date);
					} else {
						$bidding = $this->result->getbiddingForAdmin($game_code, $key, $value, $result_date, $admin_id);
					}

					// Update non-winning bids to Loss
					$where_conditions = [
						'type' => $key,
						'number' => $value,
						'game_code' => $game_code,
						'bid_on' => $result_date
					];
					// For common games: update all admins' bids
					// For personal games: update only this admin's bids
					if ($is_common_game) {
						$this->result->update_status($where_conditions);
					} else {
						$this->result->update_status_for_admin($where_conditions, $admin_id);
					}

					$win_bid_ids = [];
					$txn_data = [];
					$winning_log = [];

					foreach ($bidding as $b) {
						// Collect winning bid ids
						$win_bid_ids[] = $b->id;

						// Calculate winning amount
						$amount = 0;
						if (isset($winning_price->type) && $winning_price->type === 'Multiply') {
							$amount = $b->amount * $winning_price->value;
						} else {
							$amount = $b->amount + round(($b->amount * $winning_price->value) / 100);
						}

						// Get customer's admin_id (already available in $b if joined properly, otherwise query)
						$customer_admin_id = null;
						if (isset($b->admin_id)) {
							$customer_admin_id = $b->admin_id;
						} else {
							$customer = $this->db->table('customers')
								->select('admin_id')
								->where('cust_code', $b->cust_code)
								->get()
								->getRow();
							$customer_admin_id = $customer->admin_id ?? null;
						}

						// Credit amount to customer's wallet with customer's admin_id
						$this->result->add_balance($amount, $b->cust_code, $customer_admin_id);

						// Get updated wallet balance
						$cust_wallet_balance = $this->wallet->get_balance($b->cust_code, $customer_admin_id);

						// Prepare txn log (credit)
						$txn_data[] = [
							'cust_code' => $b->cust_code,
							'trans_code' => get_transaction_code(),
							'amount' => $amount,
							'prev_amount' => ($cust_wallet_balance - $amount),
							'current_amount' => $cust_wallet_balance,
							'purpose' => 'Winning Price',
							'type' => 'CR',
							'txn_reference' => $game_code,
							'admin_id' => $customer_admin_id,
							'created_on' => date('Y-m-d H:i:s')
						];

						// Prepare winning_log key using bid_id to prevent collision
						$winning_log[$b->id . '_' . $b->cust_code] = $amount;
					}

					// Update bidding table set status = 'W' for win ids
					if (count($win_bid_ids) > 0) {
						$this->db->table('bidding')->whereIn('id', $win_bid_ids)->update(['status' => 'W']);
					}

					// Insert txn batch
					if (count($txn_data) > 0) {
						$this->db->table('wallet_trans')->insertBatch($txn_data);
					}

					$where_log_update = [
						'game_code' => $game_code,
						'type' => $key,
						'date' => $result_date,
						'admin_id'  => $admin_id
					];
					$data_log = [
						'id' => 1, // preserve original pattern to trigger update in Common_model
						'winning_data' => json_encode($winning_log)
					];
					$this->com->add($data_log, 'result_log', $where_log_update);
				} // end foreach types

				$this->db->transComplete();

				// Check if transaction was successful
				if ($this->db->transStatus() === FALSE) {
					throw new \Exception('Transaction failed');
				}

				// Prepare and send notification (outside transaction - non-critical)
				$where = ['game.gcode' => $game_code];
				$game_data = $this->result->getGameData($where);

				$message_body = 'Single - ' . ($types['Single'] ?? '');
				$message_body .= ', Patti - ' . ($types['Patti'] ?? '');

				if (isset($types['Jodi']) && $types['Jodi'] != '') {
					$all_game = $this->result->getAllGame($category_id);
					$current_game_index = array_search($game_data->name, $all_game);
					$prev_name = isset($all_game[$current_game_index - 1]) ? $all_game[$current_game_index - 1] : '';
					$message_body .= ', Jodi(' . $prev_name . ' & ' . $game_data->name . ') - ' . $types['Jodi'];
				}

				$message_body .= ', CP - ' . ($types['CP'] ?? '');

				$title = $game_data->cat_name . " - " . $game_data->name . ' Winning Result';

				$inser_data = [
					'game_code' => $game_code,
					'msg' => $message_body,
					'purpose' => 'edit',
					'data' => json_encode(array_values(array_unique($all_custcode_data)))
				];
				$this->db->table('test_cust')->insert($inser_data);

				// send notifications
				// For common games, pass 0 as admin_id so ALL users from ALL admins get notifications
				// For personal games, pass admin_id to only notify this admin's users
				$notif_admin_id = $is_common_game ? 0 : $admin_id;
				$this->sendNotificationUser($title, $message_body, $all_custcode_data, $notif_admin_id);

				$session->setFlashdata('msg', 'Result edited successfully');
				$session->setFlashdata('msg_class', 'success');
				return redirect()->back();

			} catch (\Exception $e) {

				$this->db->transRollback();

				// Log error for debugging
				log_message('error', 'Result edit failed for game ' . $game_code . ': ' . $e->getMessage());

				$session->setFlashdata('msg', 'Failed to edit result. Please try again or contact support.');
				$session->setFlashdata('msg_class', 'danger');
				return redirect()->back();
			}
		}
	}

	/**
	 * ADD RESULT - With Database Transaction
	 * Updated for admin_id segregation
	 */
	public function add()
	{
		$session = session();

		if ($this->request->getMethod() === 'POST') {
			$result_date = date('Y-m-d', strtotime(str_replace('/', '-', $this->request->getPost('result_date'))));
			$category_id = $this->request->getPost('cat_id');
			$game_code = $this->request->getPost('g_code');
			$types = $this->request->getPost('type') ?? [];
			$all_custcode_data = [];

			$this->db->transStart();

			try {
				$this->result->setDb($this->db);
				$this->com->setDb($this->db);
				$this->wallet->setDb($this->db);

				$user = $session->get('user');
				$admin_id = $user['user_id'] ?? null;

				$category_info = $this->result->getCategoryWithIsCommon($category_id);
				$is_common_game = $category_info->is_common ?? 0;

				foreach ($types as $key => $value) {
					if ($value === '' || $value === null)
						continue;

					// Check if result already exists for this specific scope
					$existingResult = $this->db->table('game_result')
						->where([
							'game_code' => $game_code,
							'type' => $key,
							'published_on' => $result_date . ' 00:00:00'
						])->get()->getRow();

					if ($existingResult) {
						throw new \Exception("Result for {$key} has already been published for this date.");
					}

					$game_result = [
						'game_code' => $game_code,
						'type' => $key,
						'win_number' => $value,
						'published_on' => $result_date . ' 00:00:00',
						'published_by_admin_id' => $admin_id
					];
					$this->com->add($game_result, 'game_result');

					// UPDATE: Pass admin_id to get the specific payout rates for THIS admin
					$winning_price = $this->result->getPrice($category_id, $key, $admin_id);

					if (!$winning_price) {
						throw new \Exception("Winning price for {$key} is not configured for your account.");
					}

					if ($is_common_game) {
						$bidding_customers = $this->result->getbiddingCustomers($game_code, $key, $value, $result_date);
						$bidding = $this->result->getbiddingForCommonGame($game_code, $key, $value, $result_date);
						// Update global status
						$this->result->update_status(['type' => $key, 'number' => $value, 'game_code' => $game_code, 'bid_on' => $result_date]);
					} else {
						$bidding_customers = $this->result->getbiddingCustomersForAdmin($game_code, $key, $value, $result_date, $admin_id);
						$bidding = $this->result->getbiddingForAdmin($game_code, $key, $value, $result_date, $admin_id);
						// Update status ONLY for this admin's customers
						$this->result->update_status_for_admin(['type' => $key, 'number' => $value, 'game_code' => $game_code, 'bid_on' => $result_date], $admin_id);
					}

					foreach ($bidding_customers as $b)
						$all_custcode_data[] = $b->cust_code;

					$win_bid_ids = [];
					$txn_data = [];
					$winning_log = [];

					foreach ($bidding as $b) {
						$win_bid_ids[] = $b->id;

						// Calculation using the admin-specific multiplier
						$amount = ($winning_price->type === 'Multiply')
							? ($b->amount * $winning_price->value)
							: ($b->amount + round(($b->amount * $winning_price->value) / 100));

						$customer_admin_id = $b->admin_id ?? ($this->db->table('customers')->select('admin_id')->where('cust_code', $b->cust_code)->get()->getRow()->admin_id ?? null);

						$this->result->add_balance($amount, $b->cust_code, $customer_admin_id);
						$cust_wallet_balance = $this->wallet->get_balance($b->cust_code, $customer_admin_id);

						$txn_data[] = [
							'cust_code' => $b->cust_code,
							'trans_code' => get_transaction_code(),
							'amount' => $amount,
							'prev_amount' => ($cust_wallet_balance - $amount),
							'current_amount' => $cust_wallet_balance,
							'purpose' => 'Winning Price',
							'type' => 'CR',
							'txn_reference' => $game_code,
							'admin_id' => $customer_admin_id,
							'created_on' => date('Y-m-d H:i:s'),
						];
						$winning_log[$b->id . '_' . $b->cust_code] = $amount;
					}

					if (!empty($win_bid_ids))
						$this->db->table('bidding')->whereIn('id', $win_bid_ids)->update(['status' => 'W']);
					if (!empty($txn_data))
						$this->db->table('wallet_trans')->insertBatch($txn_data);

					// UPDATE: Added admin_id to the result_log entry
					$this->com->add([
						'game_code' => $game_code,
						'type' => $key,
						'winning_data' => json_encode($winning_log),
						'date' => $result_date,
						'admin_id' => $admin_id
					], 'result_log');
				}

				$this->db->transComplete();
				if ($this->db->transStatus() === FALSE)
					throw new \Exception('Transaction failed');

				$game_data = $this->result->getGameData(['game.gcode' => $game_code]);
				$message_body = 'Single - ' . ($types['Single'] ?? '') . ', Patti - ' . ($types['Patti'] ?? '');
				$title = $game_data->cat_name . " - " . $game_data->name . ' Winning Result';

				// Notification scope isolation
				$this->sendNotificationUser($title, $message_body, $all_custcode_data, $is_common_game ? 0 : $admin_id);

				$session->setFlashdata('msg', 'Result added successfully');
				$session->setFlashdata('msg_class', 'success');
				return redirect()->back();

			} catch (\Exception $e) {
				$this->db->transRollback();
				log_message('error', 'Result add blocked: ' . $e->getMessage());
				$session->setFlashdata('msg', $e->getMessage());
				$session->setFlashdata('msg_class', 'danger');
				return redirect()->back();
			}
		}
	}


	protected function sendNotificationUser($title, $body, $users_arr, $admin_id = null)
	{
		$users_arr = array_unique($users_arr);

		if (!empty($users_arr)) {
			if ($admin_id === null) {
				$session = session();
				$user = $session->get('user');
				$admin_id = $user['user_id'] ?? null;
			}

			// Smart sending - automatically handles queue vs immediate based on config
			$result = send_notifications($users_arr, $title, $body, $admin_id);

			log_message('info', "Notifications for '{$title}': mode={$result['mode']}, total={$result['total']}, queued={$result['queued']}, sent={$result['sent']}, failed={$result['failed']}");
		}
	}
}
