<?php

namespace App\Controllers;

use App\Models\Admin_model;
use App\Models\RoleModel;

class AdminUsers extends BaseController
{
    protected $admin;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->admin = new Admin_model();
    }

    // list page (admin)
    public function admin()
    {
        $data['users'] = $this->admin->getAllUsers();
        echo view('layout/header');
        echo view('admin/users_list', $data);
        echo view('layout/footer');
    }

    // add form + post handling
    public function add()
    {
        if ($this->request->getMethod() == 'POST') {

            // generate user code using com helper
            $count = $this->com->get_count('tbl_admin_login');
            $user_code = $this->com->get_code('U', $count);

            $data['user_code'] = $user_code;
            $data['username']  = strip_tags($this->request->getPost('username'));
            $data['full_name'] = strip_tags($this->request->getPost('full_name'));

            // NEW — Generate UNIQUE CID from model
            $data['client_id'] = $this->admin->generateUniqueClientId();

            $data['email']      = strip_tags($this->request->getPost('email'));
            $data['mobile']     = strip_tags($this->request->getPost('mobile'));
            $data['user_type']  = strip_tags($this->request->getPost('user_type')) ?: 0;
            $data['role_id']    = strip_tags($this->request->getPost('role_id')) ?: 0;
            $data['is_active']  = $this->request->getPost('is_active') ?? '1';
            $data['is_deleted'] = '0';
            $data['created_by'] = session()->get('username') ?? 'system';
            $data['created_on'] = date('Y-m-d H:i:s');

            // validation rules
            $rules = [
                'username'  => 'required|min_length[3]',
                'full_name' => 'required',
                'email'     => 'required|valid_email|is_unique[tbl_admin_login.email]',
                'password'  => 'required|min_length[6]',
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
            } else {

                // Image Upload
                $file = $this->request->getFile('image');
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    if ($file->move('uploads/admins', $newName)) {
                        $data['image'] = $newName;
                    } else {
                        session()->setFlashdata('msg', $file->getErrorString());
                        session()->setFlashdata('msg_class', 'danger');
                        return redirect()->to(admin_url('admin-users/add'));
                    }
                } else {
                    $data['image'] = null;
                }

                // Hash Password
                $data['password'] = md5($this->request->getPost('password'));

                // Insert Data
                $admin_id = $this->com->add($data, 'tbl_admin_login');
                $this->com->createAdminSettings($admin_id);
                
                if ($admin_id) {
                    session()->setFlashdata('msg', 'User added successfully');
                    session()->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('admin-users/admin'));
                } else {
                    session()->setFlashdata('msg', 'Failed to add user');
                    session()->setFlashdata('msg_class', 'danger');
                    return redirect()->to(admin_url('admin-users/add'));
                }
            }
        }

        // Load roles for dropdown
        $roleModel = new RoleModel();
        $data['roles'] = $roleModel->findAll();

        echo view('layout/header');
        echo view('admin/users_add', $data ?? []);
        echo view('layout/footer');
    }


    // edit form + post handling
    public function edit($id)
    {
        // fetch from DB (may return array or object)
        $dbUser = $this->com->get_data_by_id('tbl_admin_login', $id);

        if (!$dbUser) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException("User not found");
        }

        // normalize to array for internal processing
        $origUser = (array) $dbUser;

        if ($this->request->getMethod() == 'POST') {
            // collect posted values (sanitized)
            $posted = [
                'username'   => strip_tags($this->request->getPost('username')),
                'full_name'  => strip_tags($this->request->getPost('full_name')),
                'email'      => strip_tags($this->request->getPost('email')),
                'mobile'     => strip_tags($this->request->getPost('mobile')),
                'user_type'  => strip_tags($this->request->getPost('user_type')) ?: $origUser['user_type'],
                'role_id'    => strip_tags($this->request->getPost('role_id')) ?: $origUser['role_id'],
                'is_active'  => $this->request->getPost('is_active') ?? $origUser['is_active'],
            ];

            // prepare update array
            $update = $posted;
            $update['id'] = $id;
            $update['updated_by'] = session()->get('username') ?? 'system';
            $update['updated_on'] = date('Y-m-d H:i:s');

            // validation rules (email unique except current id)
            $rules = [
                'username'  => 'required|min_length[3]',
                'full_name' => 'required',
                'email'     => 'required|valid_email'
            ];

            if (!$this->validate($rules)) {
                // merge posted values back into a user-array for showing in view (retain input)
                $userForView = array_merge($origUser, $posted);
                $data['validation'] = $this->validator;
                // send merged user as object to view below (so form keeps submitted values and view uses -> syntax)
                $data['user'] = (object) $userForView;
            } else {
                // check email uniqueness manually (exclude current user)
                $origEmail = $origUser['email'] ?? '';
                if ($update['email'] != $origEmail) {
                    $exists = $this->com->get_single_row('tbl_admin_login', ['email' => $update['email']]);
                    if ($exists && $exists['id'] != $id) {
                        session()->setFlashdata('msg', 'Email already in use');
                        session()->setFlashdata('msg_class', 'danger');
                        return redirect()->back()->withInput();
                    }
                }

                // password update if provided
                $pwd = $this->request->getPost('password');
                if (!empty($pwd)) {
                    $update['password'] = md5($pwd);
                }

                // image upload
                $file = $this->request->getFile('image');
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    if ($file->move('uploads/admins', $newName)) {
                        $update['image'] = $newName;
                        // delete old file if exists (use original DB value)
                        if (!empty($origUser['image']) && file_exists(FCPATH . 'uploads/admins/' . $origUser['image'])) {
                            @unlink(FCPATH . 'uploads/admins/' . $origUser['image']);
                        }
                    } else {
                        session()->setFlashdata('msg', $file->getErrorString());
                        session()->setFlashdata('msg_class', 'danger');
                        return redirect()->back()->withInput();
                    }
                }

                // perform update
                $where = ['id' => $id];
                $res = $this->com->add($update, 'tbl_admin_login', $where);
                if ($res) {
                    session()->setFlashdata('msg', 'User updated successfully');
                    session()->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('admin-users/admin'));
                } else {
                    session()->setFlashdata('msg', 'Failed to update');
                    session()->setFlashdata('msg_class', 'danger');
                    return redirect()->back()->withInput();
                }
            }
        }

        // roles and user for GET or after validation fail
        $roleModel = new \App\Models\RoleModel();
        $data['roles'] = $roleModel->findAll();

        // if not set by validation-fail branch above, send original user as object
        if (!isset($data['user'])) {
            $data['user'] = (object) $origUser;
        }

        echo view('layout/header');
        echo view('admin/users_edit', $data);
        echo view('layout/footer');
    }



    // soft delete
    public function delete($id)
    {
        $where = ['id' => $id];
        $data = [
            'is_deleted' => '1',
            'updated_by' => session()->get('username') ?? 'system',
            'updated_on' => date('Y-m-d H:i:s')
        ];
        $res = $this->com->add($data, 'tbl_admin_login', $where);
        if ($res) {
            session()->setFlashdata('msg', 'User deleted');
            session()->setFlashdata('msg_class', 'success');
        } else {
            session()->setFlashdata('msg', 'Failed to delete');
            session()->setFlashdata('msg_class', 'danger');
        }
        return redirect()->to(admin_url('admin-users/admin'));
    }

    // toggle status (Y/N or 1/0 style)
    public function status($status, $id)
    {
        $where = ['id' => $id];
        $data = ['is_active' => $status, 'updated_by' => session()->get('username') ?? 'system', 'updated_on' => date('Y-m-d H:i:s')];
        $res = $this->com->add($data, 'tbl_admin_login', $where);
        if ($res) {
            session()->setFlashdata('msg', 'Status changed successfully');
            session()->setFlashdata('msg_class', 'success');
        } else {
            session()->setFlashdata('msg', 'Failed to change status');
            session()->setFlashdata('msg_class', 'danger');
        }
        return redirect()->to(admin_url('admin-users/admin'));
    }
}
