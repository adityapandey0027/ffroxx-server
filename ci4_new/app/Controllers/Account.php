<?php
namespace App\Controllers;

use App\Models\Account_model;
use App\Libraries\RedisCache;

class Account extends BaseController
{
	protected $account;

	/**
	 * Normalize payment field values to handle various "NA" formats
	 */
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

	/**
	 * Format registration date to human-readable format
	 * Example: "10th feb 2026 at 7:49pm"
	 */
	private function formatRegistrationDate($date) {
		if ($date === null || $date === '') {
			return 'N/A';
		}

		try {
			$dateTime = new \DateTime($date);
			$day = $dateTime->format('j');
			$month = strtolower($dateTime->format('M'));
			$year = $dateTime->format('Y');
			$time = strtolower($dateTime->format('g:ia'));

			// Add ordinal suffix to day
			$ordinal = 'th';
			if (!in_array($day % 100, [11, 12, 13])) {
				switch ($day % 10) {
					case 1: $ordinal = 'st'; break;
					case 2: $ordinal = 'nd'; break;
					case 3: $ordinal = 'rd'; break;
				}
			}

			return $day . $ordinal . ' ' . $month . ' ' . $year . ' at ' . $time;
		} catch (\Exception $e) {
			return 'N/A';
		}
	}

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		check_authentic_user();
		$this->account = new Account_model();
	}

	public function list()
	{
		if (!user_can('manage.account list')) {
			return view('errors/no_access');  
		}
		
		if ($this->request->getMethod() == 'POST') {
			$user_id = strip_tags($this->request->getPost('user_id'));
			$password = strip_tags($this->request->getPost('password'));

			$where = array('id' => $user_id);
			$data = array('id' => $user_id, 'password' => md5($password));
			$result = $this->com->add($data, 'customers', $where);
			if ($result) {
				$this->session->setFlashdata('msg', 'Password changed successfully');
				$this->session->setFlashdata('msg_class', 'success');
			} else {
				$this->session->setFlashdata('msg', 'Failed to change password');
				$this->session->setFlashdata('msg_class', 'danger');
			}
		}

		$data['total_amount'] = $this->account->getTotalAmount(authUser());
		$data['total_user'] = $this->account->getTotalUser(authUser());
		
		echo view('layout/header');
		echo view('account/list', $data);
		echo view('layout/footer');

	}

	public function inactivelist()
	{
		if (!user_can('manage.account list')) {
			return view('errors/no_access');  
		}
		$data['total_amount'] = $this->account->getTotalAmount(authUser(),'1');
		$data['total_user'] = $this->account->getTotalUser(authUser(), '1');
		echo view('layout/header');
		echo view('account/list', $data);
		echo view('layout/footer');

	}

	public function delete()
	{
		if (!user_can('manage.account list')) {
			return view('errors/no_access');
		}
		$id = $this->request->getGet('id');
		$admin_id = authUserId();

		// Validate customer belongs to THIS admin before deleting
		$sql = "SELECT cust_code FROM customers WHERE id = ? AND admin_id = ?";
		$customerData = $this->db->query($sql, [$id, $admin_id])->getRow();

		if (!$customerData) {
			$this->session->setFlashdata('msg', 'Customer not found');
			$this->session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('account/inactivelist'));
		}

		$cust_code = $customerData->cust_code;

		// Now safe to delete (only this admin's customer data)
		try {
			// Invalidate wallet cache BEFORE deletion
			try {
				$redisCache = new RedisCache();
				$redisCache->invalidateWallet($cust_code, $admin_id);
			} catch (\Exception $e) {
				log_message('warning', 'Failed to invalidate wallet cache: ' . $e->getMessage());
			}

			$this->db->transStart();

			$sql = "DELETE FROM wallet WHERE cust_code = ? AND admin_id = ?";
			$this->db->query($sql, [$cust_code, $admin_id]);

			$sql = "DELETE FROM withdraw_money WHERE cust_code = ? AND admin_id = ?";
			$this->db->query($sql, [$cust_code, $admin_id]);

			$sql = "DELETE FROM wallet_trans WHERE cust_code = ? AND admin_id = ?";
			$this->db->query($sql, [$cust_code, $admin_id]);

			$sql = "DELETE FROM bidding WHERE cust_code = ? AND admin_id = ?";
			$this->db->query($sql, [$cust_code, $admin_id]);

			$sql = "DELETE FROM add_money WHERE cust_code = ? AND admin_id = ?";
			$this->db->query($sql, [$cust_code, $admin_id]);

			$sql = "DELETE FROM customers WHERE id = ? AND admin_id = ?";
			$this->db->query($sql, [$id, $admin_id]);

			$this->db->transComplete();

			if ($this->db->transStatus() === false) {
				$this->session->setFlashdata('msg', 'Failed to delete customer');
				$this->session->setFlashdata('msg_class', 'danger');
			} else {
				$this->session->setFlashdata('msg', 'Customer deleted successfully');
				$this->session->setFlashdata('msg_class', 'success');
			}
		} catch (\Exception $e) {
			$this->session->setFlashdata('msg', 'Error: ' . $e->getMessage());
			$this->session->setFlashdata('msg_class', 'danger');
		}
		return redirect()->to(admin_url('account/inactivelist'));
	}

	public function get()
	{
		$data = [];
		$data['data'] = [];
		$lists = $this->account->getActiveAccountList(authUser());
	
		$confirm = "onclick = 'return confirm(" . '"Are you sure?"' . ")'";
		foreach ($lists as $list) {
			// $url = admin_url('account/remove/') . $list->id;
			// $list->action = "<a href='javascript:void(0)' data-toggle='modal' data-target='#exampleModal' onclick='changePass($list->id)' class='btn btn-primary mb-2 change_password'> <i class='fas fa-key' aria-hidden='true'></i> </a>
			// <a href=" . $url . " " . $confirm . " class='btn btn-danger mb-2'>Delete</a>
			// ";

			$action = ""; 
			if (user_can('manage.account list')) {
				$action .= "<a href='javascript:void(0)' 
					data-toggle='modal' 
					data-target='#exampleModal' 
					onclick='changePass($list->id)' 
					class='btn btn-primary mb-2 change_password'>
					<i class='fas fa-key' aria-hidden='true'></i>
				</a> ";
			}

			if (user_can('manage.account list')) {
				$url = admin_url('account/remove/') . $list->id;
				$action .= "<a href='javascript:void(0)' data-delete-url='{$url}' data-user-name='" . htmlspecialchars($list->full_name, ENT_QUOTES) . "' class='btn btn-danger mb-2 delete-user-btn'>
					Delete
				</a>";
			}
			$list->action = $action;

			$list->paytm_number = $this->normalizePaymentField($list->paytm_number);
			$list->gpay_number = $this->normalizePaymentField($list->gpay_number);
			$list->phonepay_number = $this->normalizePaymentField($list->phonepay_number);
			$list->upi = $this->normalizePaymentField($list->upi);
			$list->acc_number = $this->normalizePaymentField($list->acc_number);
			$list->bank_name = $this->normalizePaymentField($list->bank_name);
			$list->ifsc_code = $this->normalizePaymentField($list->ifsc_code);
			$list->branch = $this->normalizePaymentField($list->branch);
			$list->ac_holder = $this->normalizePaymentField($list->ac_holder);
			$list->created_on = $this->formatRegistrationDate($list->created_on);
			array_push($data['data'], $list);
		}

		return $this->response->setJSON($data);
	}

	public function get_inactive()
	{
		$data = [];
		$data['data'] = [];
		$lists = $this->account->getInactiveAccountList(authUserId());
		//$url = base_url('account/remove');
		$confirm = "onclick = 'return confirm(" . '"Are you sure?"' . ")'";
		foreach ($lists as $list) {
			$delete_url = admin_url('account/delete') . '?id=' . $list->id;
			$url = admin_url('account/restore/') . $list->id;
			$action = "<a href='javascript:void(0)' data-restore-url='" . $url . "' data-user-name='" . htmlspecialchars($list->full_name, ENT_QUOTES) . "' class='btn btn-primary mb-2 restore-user-btn'>Restore</a>";
			$action .= "<a href='javascript:void(0)' data-delete-url='" . $delete_url . "' data-user-name='" . htmlspecialchars($list->full_name, ENT_QUOTES) . "' class='btn btn-danger mb-2 delete-user-btn'>Delete</a>";
			$list->action = $action;
			$list->paytm_number = $this->normalizePaymentField($list->paytm_number);
			$list->gpay_number = $this->normalizePaymentField($list->gpay_number);
			$list->phonepay_number = $this->normalizePaymentField($list->phonepay_number);
			$list->upi = $this->normalizePaymentField($list->upi);
			$list->acc_number = $this->normalizePaymentField($list->acc_number);
			$list->bank_name = $this->normalizePaymentField($list->bank_name);
			$list->ifsc_code = $this->normalizePaymentField($list->ifsc_code);
			$list->branch = $this->normalizePaymentField($list->branch);
			$list->ac_holder = $this->normalizePaymentField($list->ac_holder);
			$list->created_on = $this->formatRegistrationDate($list->created_on);
			array_push($data['data'], $list);
		}
		return $this->response->setJSON($data);
	}

	function getAccount()
	{
		$data = array();
		$mobile = $this->request->getPost('mobile');
		$result = $this->account->getDetail($mobile, authUserId());
		if (!empty($result)) {
			$data['data'] = $result;
			$data['status'] = '1';
		} else {
			$data['data'] = NULL;
			$data['status'] = '0';
		}
		return $this->response->setJSON($data);
	}

	function remove($customer_id)
	{

		if (!user_can('manage.account list')) {
			return view('errors/no_access');
		}

		$admin_id = authUserId();

		// Validate customer belongs to THIS admin before soft-delete
		$customer = $this->db->table('customers')
			->select('id, is_deleted')
			->where('id', $customer_id)
			->where('admin_id', $admin_id)
			->get()
			->getRow();

		if (!$customer) {
			$this->session->setFlashdata('msg', 'Customer not found');
			$this->session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('account/list'));
		}

		// Check if already deleted
		if ($customer->is_deleted == '1') {
			$this->session->setFlashdata('msg', 'Customer is already deactivated');
			$this->session->setFlashdata('msg_class', 'warning');
			return redirect()->to(admin_url('account/list'));
		}

		// Use query builder directly to ensure same DB connection
		$result = $this->db->table('customers')
			->where('id', $customer_id)
			->where('admin_id', $admin_id)
			->update(['is_deleted' => '1']);

		$affectedRows = $this->db->affectedRows();

		if ($affectedRows > 0) {
			$this->session->setFlashdata('msg', 'Customer deactivated successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to deactivate customer');
			$this->session->setFlashdata('msg_class', 'danger');
		}
		return redirect()->to(admin_url('account/list'));
	}

	function restore($customer_id)
	{
		if (!user_can('manage.account list')) {
			return view('errors/no_access');
		}

		$admin_id = authUserId();

		// Validate customer belongs to THIS admin before restore
		$customer = $this->db->table('customers')
			->select('id, is_deleted')
			->where('id', $customer_id)
			->where('admin_id', $admin_id)
			->get()
			->getRow();

		if (!$customer) {
			$this->session->setFlashdata('msg', 'Customer not found');
			$this->session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('account/inactivelist'));
		}

		// Check if already active
		if ($customer->is_deleted == '0') {
			$this->session->setFlashdata('msg', 'Customer is already active');
			$this->session->setFlashdata('msg_class', 'warning');
			return redirect()->to(admin_url('account/inactivelist'));
		}

		// Use query builder directly to ensure same DB connection
		$result = $this->db->table('customers')
			->where('id', $customer_id)
			->where('admin_id', $admin_id)
			->update(['is_deleted' => '0']);

		$affectedRows = $this->db->affectedRows();

		if ($affectedRows > 0) {
			$this->session->setFlashdata('msg', 'Customer restored successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to restore customer');
			$this->session->setFlashdata('msg_class', 'danger');
		}
		return redirect()->to(admin_url('account/inactivelist'));
	}

}
