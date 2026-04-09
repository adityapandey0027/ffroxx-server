<?php

namespace App\Controllers;

use App\Models\Approve_model;
use App\Models\Common_model;
use App\Models\Wallet;

class Approve extends BaseController
{
	protected $approve;
	protected $wallet;

	private function normalizePaymentField($value) {
		if ($value === null || $value === '') {
			return 'N/A';
		}
		$normalized = strtoupper(trim($value));
		if ($normalized === 'NA' || $normalized === 'N/A') {
			return 'N/A';
		}
		return $value;
	}

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		check_authentic_user();
		$this->approve = new Approve_model();
		$this->wallet = new Wallet();
		$this->com = new Common_model();
	}

	public function deposit_request()
	{
		$id = $this->request->getGet('id');
		$data['request'] = $this->approve->getTransferRequest(authUser(), 'add_money', $id);
		echo view('layout/header');
		echo view('approve/deposit_request', $data);
		echo view('layout/footer');
	}

	public function approve_deposit($id)
	{
		// Get request details before approval
		$request = $this->approve->getTransferRequest(authUser(), 'add_money', $id);

		$result = $this->approve->approve_deposit_request($id, authUserId());
		if ($result) {
			// Send notification to customer (uses queue or immediate based on config)
			if ($request) {
				send_notifications(
					[$request->cust_code],
					'Deposit Approved',
					"Your deposit request of ₹{$request->amount} has been approved and credited to your wallet.",
					authUserId()
				);
			}

			$this->session->setFlashdata('msg', 'Request approved successfully');
			$this->session->setFlashdata('msg_class', 'success');

			return redirect()->to(admin_url('approve/transfer'));
		}
	}

	public function reject_deposit($id, $cust_code = null)
	{
		// Get request details before rejection
		$request = $this->approve->getTransferRequest(authUser(), 'add_money', $id);

		$data = array(
			'id' => $id,
			'status' => 'R',
			'approved_by' => get_user(),
			'approved_on' => date('Y-m-d H:i:s')
		);
		$where = array('id' => $id);
		$result = $this->com->add($data, 'add_money', $where);
		if ($result) {
			// Send notification to customer (uses queue or immediate based on config)
			if ($request) {
				send_notifications(
					[$request->cust_code],
					'Deposit Rejected',
					"Your deposit request of ₹{$request->amount} has been rejected. Please contact support for more details.",
					authUserId()
				);
			}

			$this->session->setFlashdata('msg', 'Request rejected successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to reject request');
			$this->session->setFlashdata('msg_class', 'danger');
		}
		return redirect()->to(admin_url('approve/transfer'));
	}

	public function withdraw_request()
	{
		$id = $this->request->getGet('id');
		$data['request'] = $this->approve->getTransferRequest(authUser(), 'withdraw_money', $id);
		echo view('layout/header');
		echo view('approve/withdraw_request', $data);
		echo view('layout/footer');
	}

	public function approve_withdraw()
	{
		if ($this->request->getMethod() == 'post') {
			$id = $this->request->getPost('id');
			$txn_id = $this->request->getPost('txn_id');

			// Fetch request details
			$request = $this->approve->getTransferRequest(authUser(), 'withdraw_money', $id);

			if (!$request) {
				$this->session->setFlashdata('msg', 'Withdraw request not found');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('approve/withdraw_request'));
			}

			// Check if request is still pending
			if ($request->status != 'P') {
				$this->session->setFlashdata('msg', 'Request already processed');
				$this->session->setFlashdata('msg_class', 'warning');
				return redirect()->to(admin_url('approve/withdraw_request'));
			}

			// Get current balance
			$current_balance = $this->wallet->get_balance($request->cust_code, authUserId());
			$request_amount = floatval($request->amount);

			// Start database transaction
			$this->db->transStart();

			try {
				// Check if sufficient balance
				if ($request_amount > floatval($current_balance)) {
					// Insufficient balance - mark as failed
					$update_data = array(
						'id' => $id,
						'status' => 'F',
						'approved_by' => get_user(),
						'approved_on' => date('Y-m-d H:i:s')
					);
					$where = array('id' => $id);
					$this->com->add($update_data, 'withdraw_money', $where);

					$this->db->transComplete();

					$this->session->setFlashdata('msg', "Approval failed. Customer has insufficient balance (₹{$current_balance}). Request cancelled.");
					$this->session->setFlashdata('msg_class', 'danger');
				} else {
					// Sufficient balance - proceed with approval

					// 1. Update withdraw request status
					$this->approve->approve_withdraw_request($id, $txn_id);

					// 2. Create transaction record (which also syncs wallet)
					$txn_data = array(
						'cust_code' => $request->cust_code,
						'trans_code' => $txn_id,
						'amount' => $request_amount,
						'type' => 'DR',
						'purpose' => 'Withdraw Balance',
						'source_type' => 'w',
						'admin_id' => authUserId()
					);
					$this->wallet->add_transaction($txn_data);

					$this->db->transComplete();

					// Check transaction status
					if ($this->db->transStatus() === FALSE) {
						throw new \Exception('Transaction failed');
					}

					// Send notification to customer (uses queue or immediate based on config)
					send_notifications(
						[$request->cust_code],
						'Withdrawal Approved',
						"Your withdrawal request of ₹{$request_amount} has been approved and processed.",
						authUserId()
					);

					$this->session->setFlashdata('msg', 'Request approved successfully');
					$this->session->setFlashdata('msg_class', 'success');
				}
			} catch (\Exception $e) {
				$this->db->transRollback();
				$this->session->setFlashdata('msg', 'Failed to approve request: ' . $e->getMessage());
				$this->session->setFlashdata('msg_class', 'danger');
			}

			return redirect()->to(admin_url('approve/withdraw_request'));
		}
	}

	public function approve_withdraw_action($id, $cust_code)
	{
		// Get request details
		$request = $this->approve->getTransferRequest(authUser(), 'withdraw_money', $id);

		if (!$request) {
			$this->session->setFlashdata('msg', 'Withdraw request not found');
			$this->session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('approve/withdraw'));
		}

		// Check if request is still pending
		if ($request->status != 'P') {
			$this->session->setFlashdata('msg', 'Request already processed');
			$this->session->setFlashdata('msg_class', 'warning');
			return redirect()->to(admin_url('approve/withdraw'));
		}

		$requested_amount = floatval($request->amount);
		$trans_code = get_transaction_code();

		// Get current balance
		$current_balance = $this->wallet->get_balance($cust_code, authUserId());

		// Start database transaction
		$this->db->transStart();

		try {
			// Check if sufficient balance
			if ($requested_amount > floatval($current_balance)) {
				// Insufficient balance - mark as failed
				$update_data = array(
					'id' => $id,
					'status' => 'F',
					'approved_by' => get_user(),
					'approved_on' => date('Y-m-d H:i:s')
				);
				$where = array('id' => $id);
				$this->com->add($update_data, 'withdraw_money', $where);

				$this->db->transComplete();

				$this->session->setFlashdata('msg', "Approval failed. Customer has insufficient balance (₹{$current_balance}). Request cancelled.");
				$this->session->setFlashdata('msg_class', 'danger');
			} else {
				// Sufficient balance - proceed with approval

				// 1. Update withdraw request status
				$this->approve->approve_withdraw_request($id, $trans_code);

				// 2. Create transaction record (which also syncs wallet)
				$txn_data = array(
					'cust_code' => $cust_code,
					'trans_code' => $trans_code,
					'amount' => $requested_amount,
					'type' => 'DR',
					'purpose' => 'Withdraw Balance',
					'source_type' => 'w',
					'admin_id' => authUserId()
				);
				$this->wallet->add_transaction($txn_data);

				$this->db->transComplete();

				// Check transaction status
				if ($this->db->transStatus() === FALSE) {
					throw new \Exception('Transaction failed');
				}

				// Send notification to customer (uses queue or immediate based on config)
				send_notifications(
					[$cust_code],
					'Withdrawal Approved',
					"Your withdrawal request of ₹{$requested_amount} has been approved and processed.",
					authUserId()
				);

				$this->session->setFlashdata('msg', 'Request approved successfully');
				$this->session->setFlashdata('msg_class', 'success');
			}
		} catch (\Exception $e) {
			$this->db->transRollback();
			$this->session->setFlashdata('msg', 'Failed to approve request: ' . $e->getMessage());
			$this->session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('approve/withdraw'));
	}

	public function reject_withdraw($id)
	{
	
		$request = $this->approve->getTransferRequest(authUser(), 'withdraw_money', $id);

		$data = array(
			'id' => $id,
			'status' => 'F',
			'approved_by' => get_user(),
			'approved_on' => date('Y-m-d H:i:s')
		);
		$where = array('id' => $id);
		$result = $this->com->add($data, 'withdraw_money', $where);

		if ($result) {
			// Send notification to customer (uses queue or immediate based on config)
			if ($request) {
				send_notifications(
					[$request->cust_code],
					'Withdrawal Rejected',
					"Your withdrawal request has been rejected. Please contact support for more details.",
					authUserId()
				);
			}

			$this->session->setFlashdata('msg', 'Request rejected successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to reject request');
			$this->session->setFlashdata('msg_class', 'danger');
		}
		return redirect()->to(admin_url('approve/withdraw'));
	}
	public function transfer()
	{
		if (!user_can('transfer.approve')) {
			return view('errors/no_access');
		}

		// Load pay types (CI3 style fallback + CI4 config support)
		$data['pay_types'] = (isset($this->config) && method_exists($this->config, 'item'))
			? $this->config->item('pay_type')
			: (config('App')->pay_type ?? []);

		// Fetch transfer requests
		$data['requests'] = $this->approve->getTransferRequest(authUser(), 'add_money');

		// Render views
		echo view('layout/header');
		echo view('approve/transferList', $data);
		echo view('layout/footer');
	}
	
	public function withdraw()
	{
		if (!user_can('withdraw.approve')) {
			return view('errors/no_access');
		}
		$data['pay_types'] = $this->config->item('pay_type');
		$data['requests'] = $this->approve->getTransferRequest(authUser(), 'withdraw_money');

		return view('layout/header')
			. view('approve/withdrawList', $data)
			. view('layout/footer');
	}

	public function getWithdrawRequests()
	{
		$data = [];
		$data['data'] = [];
		$lists = $this->approve->getTransferRequest(authUser(), 'withdraw_money');

		foreach ($lists as $list) {
			// Build action buttons
			if ($list->status == 'P') {
				$url = admin_url('approve/approve_withdraw_action/') . $list->id . '/' . $list->cust_code;
				$className = 'warning';
				$btnText = "Approve Balance";
				$onclick = "onclick=\"return confirm('Are you sure you want to change the status?')\"";
				$rejectUrl = admin_url('approve/reject_withdraw/') . $list->id . '/' . $list->cust_code;
				$reject = "<a href='{$rejectUrl}' class='btn btn-danger' style='margin-top: 10px' onclick=\"return confirm('Are you sure you want to cancel?')\">Cancel</a>";
			} elseif ($list->status == 'S') {
				$url = 'javascript:void(0)';
				$className = 'primary';
				$btnText = "Approved";
				$onclick = "";
				$reject = "";
			} else {
				$url = 'javascript:void(0)';
				$className = 'danger';
				$btnText = "Failed";
				$onclick = "";
				$reject = "";
			}

			$list->action = "<a href='{$url}' class='btn btn-{$className}' {$onclick}>{$btnText}</a><br>{$reject}";

			// Normalize payment fields
			$list->paytm_number = $this->normalizePaymentField($list->paytm_number);
			$list->gpay_number = $this->normalizePaymentField($list->gpay_number);
			$list->phonepay_number = $this->normalizePaymentField($list->phonepay_number);
			$list->upi = $this->normalizePaymentField($list->upi);
			$list->acc_number = $this->normalizePaymentField($list->acc_number);
			$list->bank_name = $this->normalizePaymentField($list->bank_name);
			$list->ifsc_code = $this->normalizePaymentField($list->ifsc_code);
			$list->branch = $this->normalizePaymentField($list->branch);
			$list->ac_holder = $this->normalizePaymentField($list->ac_holder);

			// Format date
			$list->requested_on_formatted = change_date_format($list->requested_on, "F j, Y h:i A");

			array_push($data['data'], $list);
		}

		return $this->response->setJSON($data);
	}
}
