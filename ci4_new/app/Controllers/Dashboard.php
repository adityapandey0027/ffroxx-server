<?php
namespace App\Controllers;

use App\Models\Dashboard_model;
use App\Models\Notification_model;

class Dashboard extends BaseController
{
	protected $dashboard;
	protected $notification;

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		check_authentic_user();
		$this->dashboard = new Dashboard_model();
		$this->notification = new Notification_model();
	}

	public function index()
	{
		if (!user_can('view.dashboard')) {
			return view('errors/no_access');
		}

		// Get current admin's ID for multi-tenant isolation
		$admin_id = authUserId();

		// Get chart data for income/expenses - filtered by admin_id
		$query = $this->db->query("SELECT
			SUM(amount) as count
			FROM wallet_trans
			INNER JOIN customers ON customers.cust_code = wallet_trans.cust_code
		WHERE `type`='CR' AND customers.admin_id = ?
            GROUP BY DATE(wallet_trans.created_on) ORDER BY wallet_trans.created_on", [$admin_id]);
		$data['expences'] = json_encode(array_column($query->getResult(), 'count'), JSON_NUMERIC_CHECK);

		$query = $this->db->query("SELECT SUM(wallet_trans.amount) as count
			FROM wallet_trans
			INNER JOIN customers ON customers.cust_code = wallet_trans.cust_code
			WHERE wallet_trans.`type`='DR' AND customers.admin_id = ?
			GROUP BY DATE(wallet_trans.created_on) ORDER BY wallet_trans.created_on", [$admin_id]);
		$data['income'] = json_encode(array_column($query->getResult(), 'count'), JSON_NUMERIC_CHECK);

		$query = $this->db->query("SELECT DATE(wallet_trans.created_on) as count
			FROM wallet_trans
			INNER JOIN customers ON customers.cust_code = wallet_trans.cust_code
			WHERE customers.admin_id = ?
			GROUP BY DATE(wallet_trans.created_on) ORDER BY wallet_trans.created_on", [$admin_id]);
		$data['date'] = json_encode(array_column($query->getResult(), 'count'), JSON_NUMERIC_CHECK);

		// Get dashboard metrics
		$data['users'] = $this->dashboard->getTotalActiveUsers(authUserId());
		$data['withdraw_request'] = $this->dashboard->getTotalWithdrawRequest(authUserId());
		$data['balance_request'] = $this->dashboard->getTotalBalanceRequest(authUserId());
		$data['wallet_balance'] = $this->dashboard->getTotalWalletBalance(authUserId());
		$data['withdrawal_today'] = $this->dashboard->getTotalWithdrawalToday(authUserId());
		$data['deposit_today'] = $this->dashboard->getTotalDepositToday(authUserId());

		echo view('layout/header');
		echo view('dashboard/index', $data);
		echo view('layout/footer');
	}

	public function notification()
	{
		if ($this->request->getMethod() == 'POST') {
			$title = $this->request->getPost('title');
			$msg_body = $this->request->getPost('msg');

			// Get all customers for this admin
			$allToken = $this->notification->getAllDeviceToken(authUserId());
			$cust_codes = array_unique(array_column($allToken, 'cust_code'));

			// Save notification to history
			$notification_data = array(
				'title' => $title,
				'body' => $msg_body,
				'admin_id' => authUserId(),
			);
			$this->com->add($notification_data, 'tbl_notification');

			// Send notifications (uses queue or immediate based on config)
			$result = send_notifications($cust_codes, $title, $msg_body, authUserId());

			$msg = $result['mode'] === 'queue'
				? "Notification queued for {$result['queued']} devices. Will be sent shortly."
				: "Notification sent to {$result['sent']}/{$result['total']} devices.";

			$this->session->setFlashdata('msg', $msg);
			$this->session->setFlashdata('msg_class', 'success');

			return redirect()->to(admin_url('dashboard'));
		}

		// If GET request, show view? Legacy code didn't show view loading for notification,
		// but it might be part of dashboard or a separate view.
		// Assuming it's a post-only method or there's a view.
		// If it's just processing, redirecting is fine.
	}

	public function sendImportantNotification()
	{
		if ($this->request->getMethod() == 'POST') {
			$title = $this->request->getPost('title');
			$msg_body = $this->request->getPost('msg_body');

			// Get all customers for this admin
			$allToken = $this->notification->getAllDeviceToken(authUserId());
			$cust_codes = array_unique(array_column($allToken, 'cust_code'));

			// Save notification to history
			$notification_data = array(
				'title' => $title,
				'body' => $msg_body,
				'admin_id' => authUserId(),
			);
			$this->com->add($notification_data, 'tbl_notification');

			// Send notifications (uses queue or immediate based on config)
			$result = send_notifications($cust_codes, $title, $msg_body, authUserId());

			$msg = $result['mode'] === 'queue'
				? "Notification queued for {$result['queued']} devices. Will be sent shortly."
				: "Notification sent to {$result['sent']}/{$result['total']} devices.";

			$this->session->setFlashdata('msg', $msg);
			$this->session->setFlashdata('msg_class', 'success');

			return redirect()->to(admin_url('dashboard'));
		}
	}

	public function sendNotification()
	{
		if ($this->request->getMethod() == 'POST') {
			$title = $this->request->getPost('title');
			$msg_body = $this->request->getPost('msg_body');

			// Get all customers for this admin
			$allToken = $this->notification->getAllDeviceToken(authUserId());
			$cust_codes = array_unique(array_column($allToken, 'cust_code'));

			// Save notification to history
			$notification_data = array(
				'title' => $title,
				'body' => $msg_body,
				'admin_id' => authUserId(),
			);
			$this->com->add($notification_data, 'tbl_notification');

			// Send notifications (uses queue or immediate based on config)
			$result = send_notifications($cust_codes, $title, $msg_body, authUserId());

			$msg = $result['mode'] === 'queue'
				? "Notification queued for {$result['queued']} devices. Will be sent shortly."
				: "Notification sent to {$result['sent']}/{$result['total']} devices.";

			$this->session->setFlashdata('msg', $msg);
			$this->session->setFlashdata('msg_class', 'success');

			return redirect()->to(admin_url('dashboard'));
		}
	}
}
