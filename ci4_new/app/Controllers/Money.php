<?php
namespace App\Controllers;

use App\Models\Money_model;
use App\Models\Wallet;

class Money extends BaseController
{
	protected $money;
	protected $wallet;

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		date_default_timezone_set('Asia/Kolkata');
		check_authentic_user();
		$this->money = new Money_model();
		$this->wallet = new Wallet();
	}

	public function addition()
	{

		if (!user_can('add.money')) {
			return view('errors/no_access');
		}


		$rules = [
			'amount' => 'required',
			'mobile' => 'required'
		];

		if ($this->request->getMethod() == 'POST' && $this->validate($rules)) {
			$trans_code = 'TRANS' . time();
			$customer_id = $this->request->getPost('customer_id');
			$amount = $this->request->getPost('amount');
			$admin_id = authUserId();

			// Validate customer belongs to THIS admin first
			$customer = $this->db->table('customers')
				->select('id')
				->where('cust_code', $customer_id)
				->where('admin_id', $admin_id)
				->get()
				->getRow();

			if (!$customer) {
				$this->session->setFlashdata('msg', 'Customer not found');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('money/addition'));
			}

			## Add Transaction (which also syncs wallet)
			$txn_data = array(
				'cust_code' => $customer_id,
				'trans_code' => $trans_code,
				'amount' => $amount,
				'purpose' => 'Add Balance',
				'type' => 'CR',
				'source_type' => 'a',
				'admin_id' => $admin_id,
			);
			$this->wallet->add_transaction($txn_data);

			$this->session->setFlashdata('msg', 'Money added successfully');
			$this->session->setFlashdata('msg_class', 'success');
			return redirect()->to(admin_url('money/addition'));
		} else {
			echo view('layout/header');
			echo view('money/addition');
			echo view('layout/footer');
		}
	}


	public function deduction()
	{
		if (!user_can('deduct.money')) {
			return view('errors/no_access');
		}
		$rules = [
			'amount' => 'required',
			'mobile' => 'required'
		];

		if ($this->request->getMethod() == 'POST' && $this->validate($rules)) {
			$trans_code = 'TRANS' . time();
			$customer_id = $this->request->getPost('customer_id');
			$amount = $this->request->getPost('amount');
			$admin_id = authUserId();

			// Validate customer belongs to THIS admin first
			$customer = $this->db->table('customers')
				->select('id')
				->where('cust_code', $customer_id)
				->where('admin_id', $admin_id)
				->get()
				->getRow();

			if (!$customer) {
				$this->session->setFlashdata('msg', 'Customer not found');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('money/deduction'));
			}

			// Check if customer has sufficient balance
			$current_balance = $this->wallet->get_balance($customer_id, $admin_id);
			if ($amount > floatval($current_balance)) {
				$this->session->setFlashdata('msg', 'Insufficient wallet balance');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('money/deduction'));
			}

			## Add Transaction (which also syncs wallet)
			$txn_data = array(
				'cust_code' => $customer_id,
				'trans_code' => $trans_code,
				'amount' => $amount,
				'purpose' => 'Deduct Balance',
				'type' => 'DR',
				'source_type' => 'a',
				'admin_id' => $admin_id,
			);
			$this->wallet->add_transaction($txn_data);

			$this->session->setFlashdata('msg', 'Money deducted successfully');
			$this->session->setFlashdata('msg_class', 'success');
			return redirect()->to(admin_url('money/deduction'));
		} else {
			echo view('layout/header');
			echo view('money/deduction');
			echo view('layout/footer');
		}
	}

	public function details($type)
	{
		if ($type == 'a') {
			if (!user_can('view_add_details.money')) {
				return view('errors/no_access');
			}
			$trans_type = 'CR';
			$data['type'] = "Addition";
		} else {
			if (!user_can('view_deduct_details.money')) {
				return view('errors/no_access');
			}
			$trans_type = 'DR';
			$data['type'] = "Deduction";
		}
		$today_date = date('Y-m-d', strtotime(date('Y-m-d') . ' +1 day'));
		$ten_days_prev_date = date('Y-m-d', strtotime(date('Y-m-d') . ' -5 day'));

		// Get current admin's ID for multi-tenant isolation
		$admin_id = authUserId();

		$data['transactions'] = $this->money->getTransDetails($trans_type, $today_date, $ten_days_prev_date, $admin_id);
		echo view('layout/header');
		echo view('money/details', $data);
		echo view('layout/footer');
	}

	public function get_dr()
	{
		$data = [];
		$data['data'] = [];

		$today_date = date('Y-m-d', strtotime(date('Y-m-d') . ' +1 day'));
		$ten_days_prev_date = date('Y-m-d', strtotime(date('Y-m-d') . ' -5 day'));

		// Get current admin's ID for multi-tenant isolation
		$admin_id = authUserId();

		$lists = $this->money->getTransDetails('DR', $today_date, $ten_days_prev_date, $admin_id);

		foreach ($lists as $list) {
			$tblrow = array();
			$tblrow['full_name'] = $list->full_name == '' ? 'N/A' : $list->full_name;
			$tblrow['mobile'] = $list->mobile == '' ? 'N/A' : $list->mobile;
			$tblrow['amount'] = $list->amount == '' ? 'N/A' : $list->amount;
			$tblrow['created_on'] = date_format(date_create($list->created_on), "d-m-Y");
			array_push($data['data'], $tblrow);
		}
		return $this->response->setJSON($data);
	}

	public function additionReport()
	{
		if (!user_can('view_addition_report.money')) {
			return view('errors/no_access');
		}

		$data['page_title'] = 'Manual Addition Report';

		$startDate = $this->request->getGet('start_date');
		$endDate = $this->request->getGet('end_date');
		$adminId = $this->request->getGet('admin_id');

		// Get current user for admin filter default
		$currentUser = authUser();
		$isSuper = session()->get('is_superadmin');

		// Default to current admin if not superadmin
		if (!$isSuper && empty($adminId)) {
			$adminId = $currentUser->user_id;
		}

		$data['transactions'] = $this->money->getManualAdditions($startDate, $endDate, $adminId);
		$data['admins'] = $this->money->getAllAdmins();
		$data['filters'] = [
			'start_date' => $startDate,
			'end_date' => $endDate,
			'admin_id' => $adminId,
			'is_super' => $isSuper
		];

		echo view('layout/header');
		echo view('money/addition-report', $data);
		echo view('layout/footer');
	}

	public function withdrawalReport()
	{
		if (!user_can('view_withdrawal_report.money')) {
			return view('errors/no_access');
		}

		$data['page_title'] = 'Manual Withdrawal Report';

		$startDate = $this->request->getGet('start_date');
		$endDate = $this->request->getGet('end_date');
		$adminId = $this->request->getGet('admin_id');

		// Get current user for admin filter default
		$currentUser = authUser();
		$isSuper = session()->get('is_superadmin');

		// Default to current admin if not superadmin
		if (!$isSuper && empty($adminId)) {
			$adminId = $currentUser->user_id;
		}

		$data['transactions'] = $this->money->getManualWithdrawals($startDate, $endDate, $adminId);
		$data['admins'] = $this->money->getAllAdmins();
		$data['filters'] = [
			'start_date' => $startDate,
			'end_date' => $endDate,
			'admin_id' => $adminId,
			'is_super' => $isSuper
		];

		echo view('layout/header');
		echo view('money/withdrawal-report', $data);
		echo view('layout/footer');
	}
}