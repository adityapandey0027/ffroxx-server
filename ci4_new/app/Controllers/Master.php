<?php
namespace App\Controllers;

use App\Models\Master_model;
use App\Libraries\RedisCache;

class Master extends BaseController
{
	protected $master;

	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		check_authentic_user();
		$this->master = new Master_model();
	}

	public function news()
	{
		if (!user_can('view.news')) {
			return view('errors/no_access'); 
		}
		$data['newses'] = $this->master->getNews(authUserId());
		$data['status'] = $this->config->item('y_status');

		$rules = ['news' => 'required'];

		if (!$this->validate($rules)) {
			echo view('layout/header');
			echo view('master/news/view', $data);
			echo view('layout/footer');
		} else {
			if (!user_can('edit.news')) {
				return view('errors/no_access'); 
			}
			$data_update = array(
				'id' => $this->request->getPost('id'),
				'news' => $this->request->getPost('news'),
				'admin_id' => authUserId()
			);
			$where = array(
				'id' => $this->request->getPost('id')
			);
			$result = $this->com->add($data_update, 'news_update', $where);
			if ($result) {
				$this->session->setFlashdata('msg', 'News changed successfully');
				$this->session->setFlashdata('msg_class', 'success');
				return redirect()->to(admin_url('master/news'));
			} else {
				$this->session->setFlashdata('msg', 'Failed to change');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('master/news'));
			}
		}
	}


	public function addNews()
	{
		if (!user_can('add.news')) {
			return view('errors/no_access');
		}
		// validation rules
		$rules = [
			'news' => 'required'
		];

		// agar validation fail ho to redirect karke message set karenge
		if (!$this->validate($rules)) {
			$this->session->setFlashdata('msg', 'News field is required');
			$this->session->setFlashdata('msg_class', 'warning');
			return redirect()->to(admin_url('master/news'));
		}

		// validation pass hua - insert karne ke liye data prepare karo
		$data = [
			'news' => $this->request->getPost('news'),
			'admin_id' => authUserId()
		];

		// com->add ka use wahi raha jo aapke codebase mein hai
		$result = $this->com->add($data, 'news_update');

		if ($result) {
			$this->session->setFlashdata('msg', 'News added successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to add');
			$this->session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/news'));
	}

	public function newsStatus($status, $id)
	{
		if (!user_can('updatestatus.news')) {
			return view('errors/no_access'); 
		}
		// Update data
		$data = [
			'id'     => $id,
			'status' => $status
		];

		// Where condition
		$where = [
			'id' => $id
		];

		// Update call
		$result = $this->com->add($data, 'news_update', $where);

		// Flash message
		if ($result) {
			$this->session->setFlashdata('msg', 'Status changed successfully');
			$this->session->setFlashdata('msg_class', 'success');
		} else {
			$this->session->setFlashdata('msg', 'Failed to change status');
			$this->session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/news'));
	}



	public function slider()
	{
		if (!user_can('view.slider')) {
			return view('errors/no_access'); 
		}
		$data['sliders'] = $this->master->getSlider(authUserId());
		$data['status'] = $this->config->item('y_status');

		
		if ($this->request->getMethod() === 'POST') {

			if (!user_can('edit.slider')) {
				return view('errors/no_access'); 
			}
			
			$file = $this->request->getFile('attachment');
		
			
			if ($file && $file->isValid() && !$file->hasMoved()) {
				$validationRule = [
					'attachment' => [
						'rules' => 'uploaded[attachment]|max_size[attachment,2048]|ext_in[attachment,jpg,jpeg,png,PNG]',
					],
				];

				if (!$this->validate($validationRule)) {
					$this->session->setFlashdata('msg', $this->validator->getErrors()['attachment']);
					$this->session->setFlashdata('msg_class', 'danger');
					return redirect()->to(admin_url('master/slider'));
				}

				$newName = $file->getRandomName();
				$file->move(FCPATH . 'uploads/carousel', $newName);

				$where = array('id' => $this->request->getPost('id'));
				$data_update = array(
					'id' => $this->request->getPost('id'),
					'attachment' => $newName,
					'admin_id' => authUserId()
				);

				$result = $this->com->add($data_update, 'slider', $where);
				if ($result) {
					$this->session->setFlashdata('msg', 'Image changed successfully');
					$this->session->setFlashdata('msg_class', 'success');
					return redirect()->to(admin_url('master/slider'));
				} else {
					$this->session->setFlashdata('msg', 'Failed to change image');
					$this->session->setFlashdata('msg_class', 'danger');
					return redirect()->to(admin_url('master/slider'));
				}
			}
		}

		echo view('layout/header');
		echo view('master/slider/view', $data);
		echo view('layout/footer');
	}


	public function addSlider()
	{
		if (!user_can('create.slider')) {
			return view('errors/no_access'); 
		}
		$session = session();

		// File object
		$file = $this->request->getFile('attachment');

		// Check if file selected
		if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
			$session->setFlashdata('msg', 'Attachment can not be empty');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/slider'));
		}

		// Validate file is valid
		if (!$file->isValid()) {
			$session->setFlashdata('msg', $file->getErrorString());
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/slider'));
		}

		// Allowed types (same as CI3)
		$allowed = ['jpeg', 'jpg', 'png', 'PNG'];
		$ext = $file->getClientExtension();

		if (!in_array($ext, $allowed)) {
			$session->setFlashdata('msg', 'Invalid file type. Only PNG/JPG allowed');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/slider'));
		}

		// Upload directory (same path)
		$uploadPath = FCPATH . 'uploads/carousel';

		// Create directory if not exists
		if (!is_dir($uploadPath)) {
			mkdir($uploadPath, 0777, true);
		}

		// Use original filename (same as CI3)
		$newFileName = $file->getName();

		// Move file
		if (!$file->move($uploadPath, $newFileName)) {
			$session->setFlashdata('msg', 'Failed to upload file');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/slider'));
		}

		// Insert DB record
		$data = [
			'attachment' => $newFileName,
			'admin_id' => authUserId()
		];

		$result = $this->com->add($data, 'slider');

		if ($result) {
			$session->setFlashdata('msg', 'Image added successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to add');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/slider'));
	}


	public function sliderStatus($status, $id)
	{
		if (!user_can('updatestatus.slider')) {
			return view('errors/no_access'); 
		}
		
		$session = session();

		// Data for update
		$data = [
			'id'     => $id,
			'status' => $status
		];

		// Where condition
		$where = [
			'id' => $id
		];

		// Update record
		$result = $this->com->add($data, 'slider', $where);

		// Flash message
		if ($result) {
			$session->setFlashdata('msg', 'Status changed successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to change status');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/slider'));
	}



	public function category()
	{

		if (!user_can('view.category')) {
			return view('errors/no_access'); 
		}
		$data['categories'] = $this->master->getCategory(authUserid());
		$data['status'] = $this->config->item('y_status');


	

		if ($this->request->getMethod() === 'POST') {

			if (!user_can('edit.category')) {
				return view('errors/no_access'); 
			}

			$data_update = array(
				'id' => $this->request->getPost('id'),
				'cat_name' => $this->request->getPost('cat_name'),
				'label' => $this->request->getPost('label'),
			);
			$where = array('id' => $this->request->getPost('id'));

			$file = $this->request->getFile('attachment');
			if ($file && $file->isValid() && !$file->hasMoved()) {
				$validationRule = [
					'attachment' => [
						'rules' => 'uploaded[attachment]|max_size[attachment,2048]|ext_in[attachment,jpg,jpeg,png,PNG]',
					],
				];

				if (!$this->validate($validationRule)) {
					$this->session->setFlashdata('msg', $this->validator->getErrors()['attachment']);
					$this->session->setFlashdata('msg_class', 'danger');
					return redirect()->to(admin_url('master/category'));
				}

				$newName = $file->getRandomName();
				$file->move(FCPATH . 'uploads/category', $newName);
				$data_update['image'] = $newName;
			}

			$result = $this->com->add($data_update, 'category', $where);
			if ($result) {
				$this->session->setFlashdata('msg', 'Category updated successfully');
				$this->session->setFlashdata('msg_class', 'success');
				return redirect()->to(admin_url('master/category'));
			} else {
				$this->session->setFlashdata('msg', 'Failed to update');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('master/category'));
			}
		}

		echo view('layout/header');
		echo view('master/category/view', $data);
		echo view('layout/footer');
	}

	public function addCat()
	{
		$session = session();
		if (!user_can('create.category')) {
				return view('errors/no_access'); 
			}
		// $session = session();

		// Get uploaded file
		$file = $this->request->getFile('attachment');

		// File must not be empty (same as CI3)
		if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
			$session->setFlashdata('msg', 'Attachment cannot be empty');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/category'));
		}

		// File must be valid
		if (!$file->isValid()) {
			$session->setFlashdata('msg', $file->getErrorString());
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/category'));
		}

		// Allowed extensions
		$allowed = ['jpeg', 'jpg', 'png', 'PNG'];
		$ext = $file->getClientExtension();

		if (!in_array($ext, $allowed)) {
			$session->setFlashdata('msg', 'Invalid file type. Only PNG/JPG allowed');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/category'));
		}

		// Upload path
		$uploadPath = FCPATH . 'uploads/category';

		if (!is_dir($uploadPath)) {
			mkdir($uploadPath, 0777, true);
		}

		// Keep original filename (same as CI3)
		$newName = $file->getName();

		if (!$file->move($uploadPath, $newName)) {
			$session->setFlashdata('msg', 'Failed to upload image');
			$session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/category'));
		}

		// Prepare database data
		$data = [
			'cat_name' => $this->request->getPost('cat_name'),
			'label'    => $this->request->getPost('label'),
			'image'    => $newName
		];

		// Insert into DB
		$result = $this->com->add($data, 'category');

		if ($result) {
			$session->setFlashdata('msg', 'Category added successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to add');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/category'));
	}


	public function catStatus($status, $id)
	{
		if (!user_can('updatestatus.category')) {
			return view('errors/no_access');
		}

		$session = session();

		// Update data
		$data = [
			'id'     => $id,
			'status' => $status
		];

		// Where condition
		$where = [
			'id' => $id
		];

		// Update call
		$result = $this->com->add($data, 'category', $where);

		// Flash message
		if ($result) {
			$session->setFlashdata('msg', 'Status changed successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to change status');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/category'));
	}


	public function slot()
	{
		if (!user_can('view.slot')) {
			return view('errors/no_access'); 
		}
		$data['slots'] = $this->master->getSlots(authUserId());
		$data['status'] = $this->config->item('y_status');
		$data['categories'] = $this->master->getactiveCategory(authUserId());

		
		$rules = [
			'start_time' => 'required',
			'end_time' => 'required'
		];

		if (!$this->validate($rules)) {
			$data['validation'] = $this->validator;
			echo view('layout/header');
			echo view('master/slot/view', $data);
			echo view('layout/footer');
		} else {

			if (!user_can('edit.slot')) {
				return view('errors/no_access');
			}
			$data_update = array(
				'id' => $this->request->getPost('id'),
				'start_time' => $this->request->getPost('start_time'),
				'end_time' => $this->request->getPost('end_time'),
				'cat_id' => $this->request->getPost('cat_id'),
				'status' => $this->request->getPost('status')
			);
			$where = array('id' => $this->request->getPost('id'));
			$result = $this->com->add($data_update, 'slot', $where);
			if ($result) {
				$this->session->setFlashdata('msg', 'Slot updated successfully');
				$this->session->setFlashdata('msg_class', 'success');
				return redirect()->to(admin_url('master/slot'));
			} else {
				$this->session->setFlashdata('msg', 'Failed to update');
				$this->session->setFlashdata('msg_class', 'danger');
				return redirect()->to(admin_url('master/slot'));
			}
		}
	}

	public function addSlot()
	{
		if (!user_can('create.slot')) {
			return view('errors/no_access'); 
		}
		$session = session();

		// Validation rules (same as CI3)
		$rules = [
			'start_time' => 'required',
			'end_time'   => 'required',
			'cat_id'     => 'required'
		];

		// Validate
		if (! $this->validate($rules)) {
			$session->setFlashdata('msg', 'All field is required');
			$session->setFlashdata('msg_class', 'warning');
			return redirect()->to(admin_url('master/slot'));
		}

		// Prepare data and insert
		$data = [
			'start_time' => $this->request->getPost('start_time'),
			'end_time'   => $this->request->getPost('end_time'),
			'cat_id'     => $this->request->getPost('cat_id')
		];

		$result = $this->com->add($data, 'slot');

		if ($result) {
			$session->setFlashdata('msg', 'Slot added successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to add');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/slot'));
	}
	public function slotStatus($status, $id)
	{
		if (!user_can('updatestatus.slot')) {
			return view('errors/no_access'); 
		}
		$session = session();

		// Prepare update data
		$data = [
			'id'     => $id,
			'status' => $status
		];

		// Where condition
		$where = [
			'id' => $id
		];

		// Update record
		$result = $this->com->add($data, 'slot', $where);

		if ($result) {
			$session->setFlashdata('msg', 'Status changed successfully');
			$session->setFlashdata('msg_class', 'success');
		} else {
			$session->setFlashdata('msg', 'Failed to change status');
			$session->setFlashdata('msg_class', 'danger');
		}

		return redirect()->to(admin_url('master/slot'));
	}



	public function price()
	{
		if (!user_can('view.winning price')) {
			return view('errors/no_access'); 
		}
		$data['price'] = $this->master->getprice(authUserId());

		
		echo view('layout/header');
		echo view('master/winning_price/view', $data);
		echo view('layout/footer');
	}
	public function addprice()
	{
		if (!user_can('create.winning price')) {
			return view('errors/no_access'); 
		}
		$session = session();

		if ($this->request->getMethod() === 'POST') {
			$rules = [
				'cat_id'   => 'required',
				'game_type'=> 'required',
				'type'     => 'required',
				'value'    => 'required'
			];

			if ($this->validate($rules)) {
				$admin_id = authUserId();

				$data_check = [
					'cat_id'    => $this->request->getPost('cat_id'),
					'game_type' => $this->request->getPost('game_type'),
					'admin_id'  => $admin_id 
				];

				$check = $this->master->checkPrice($data_check);

				if (empty($check)) {
					$data_insert = [
						'admin_id'  => $admin_id,
						'cat_id'    => strip_tags($this->request->getPost('cat_id')),
						'game_type' => strip_tags($this->request->getPost('game_type')),
						'type'      => strip_tags($this->request->getPost('type')),
						'value'     => strip_tags($this->request->getPost('value'))
					];

					$result = $this->com->add($data_insert, 'wining_price');
					
					if ($result) {
						try {
							$redisCache = new RedisCache();
							$redisCache->invalidateWinningPrice((int)$data_insert['cat_id'], $data_insert['game_type']);
						} catch (\Exception $e) {
							log_message('warning', 'Failed to invalidate winning price cache: ' . $e->getMessage());
						}

						$session->setFlashdata('msg', 'Winning Price added successfully');
						$session->setFlashdata('msg_class', 'success');
						return redirect()->to(admin_url('master/price'));
					}
				} else {
					$session->setFlashdata('msg', 'This Category and type is already added for your account');
					$session->setFlashdata('msg_class', 'danger');
				}
			}
		}

		$data['categories'] = $this->master->getactiveCategory(authUserId());
		$data['type'] = $this->config->item('game_type');

		echo view('layout/header');
		echo view('master/winning_price/add', $data);
		echo view('layout/footer');
	}

	public function editprice($id)
	{
		if (!user_can('edit.winning price')) {
			return view('errors/no_access'); 
		}

		// Fetch existing record
		$existing = $this->com->get_data_by_id('wining_price', $id);

		if (is_array($existing)) {
			$existing = (object) $existing;
		}

		if (!$existing || $existing->admin_id != authUserId()) {
			$this->session->setFlashdata('msg', 'Access Denied: You do not own this record');
			$this->session->setFlashdata('msg_class', 'danger');
			return redirect()->to(admin_url('master/price'));
		}

		if ($this->request->getMethod() == 'POST') {
			$rules = [
				'cat_id' => 'required',
				'game_type' => 'required',
				'type' => 'required',
				'value' => 'required'
			];

			if ($this->validate($rules)) {
				$data_update = [
					'id'        => $id,
					'admin_id'  => authUserId(),
					'cat_id'    => strip_tags($this->request->getPost('cat_id')),
					'game_type' => strip_tags($this->request->getPost('game_type')),
					'type'      => strip_tags($this->request->getPost('type')),
					'value'     => strip_tags($this->request->getPost('value'))
				];
				
				$where = ['id' => $id, 'admin_id' => authUserId()]; 
				$result = $this->com->add($data_update, 'wining_price', $where);

				if ($result) {
					try {
						$redisCache = new RedisCache();
						$redisCache->invalidateWinningPrice((int)$data_update['cat_id'], $data_update['game_type']);
					} catch (\Exception $e) {
						log_message('warning', 'Failed to invalidate winning price cache: ' . $e->getMessage());
					}

					$this->session->setFlashdata('msg', 'Winning Price Updated successfully');
					$this->session->setFlashdata('msg_class', 'success');
					return redirect()->to(admin_url('master/price'));
				}
			}
		}

		$data['price'] = $existing;
		$data['categories'] = $this->master->getactiveCategory(authUserId());
		$data['type'] = $this->config->item('game_type');

		echo view('layout/header');
		echo view('master/winning_price/edit', $data);
		echo view('layout/footer');
	}
	/**
	 * Reorder categories for the logged-in admin
	 * POST /master/reorder-categories
	 */
	public function reorderCategories()
	{
		if ($this->request->getMethod() !== 'post') {
			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Method not allowed'
			]);
		}

		$admin_id = authUserId();
		$orders = $this->request->getPost('orders');

		if (empty($orders) || !is_array($orders)) {
			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Invalid order data'
			]);
		}

		// Validate: Ensure first item is common game (id=11)
		$first_category_id = $orders[0] ?? null;
		if ($first_category_id != 11) {
			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Common Game Fatafat must always be first'
			]);
		}

		$this->db->transStart();

		try {
			// Update display_order for each category
			foreach ($orders as $index => $category_id) {
				$display_order = $index + 1;

				$this->db->table('tbl_admin_games')
					->where('admin_id', $admin_id)
					->where('game_category_id', $category_id)
					->update(['display_order' => $display_order]);
			}

			$this->db->transComplete();

			if ($this->db->transStatus() === FALSE) {
				throw new \Exception('Transaction failed');
			}

			return $this->response->setJSON([
				'status' => 'success',
				'message' => 'Categories reordered successfully'
			]);

		} catch (\Exception $e) {
			$this->db->transRollback();

			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Failed to reorder: ' . $e->getMessage()
			]);
		}
	}
}