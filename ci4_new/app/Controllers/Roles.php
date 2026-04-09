<?php

namespace App\Controllers;

use App\Models\RoleModel;


use App\Models\ModuleModel;
use App\Models\ModuleActionModel;
use App\Models\PermissionModel;


class Roles extends BaseController
{
    protected $roleModel;
    protected $moduleModel;
    protected $moduleActionModel;
    protected $permissionModel;
    public function __construct()
    {
        // CI4 best practice
        helper('session');

        $this->roleModel         = new RoleModel();
        $this->moduleModel       = new ModuleModel();
        $this->moduleActionModel = new ModuleActionModel();
        $this->permissionModel   = new PermissionModel();
    }

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->roleModel = new RoleModel();
    }

    // list roles
    public function index()
    {
        $data['roles'] = $this->roleModel->orderBy('role_id', 'DESC')->findAll();
        echo view('layout/header');
        echo view('roles/index', $data);
        echo view('layout/footer');
    }

    // add role (GET -> show form, POST -> save)
    public function add()
    {
        if ($this->request->getMethod() == 'POST') {
            $name = strip_tags($this->request->getPost('name'));
            $rules = [
                'name' => [
                    'required',
                    'min_length[2]',
                    static function ($value, $data, &$error, $field) {
                        if( strtolower(trim($value)) == 'admin' ) {
                            $error = 'Admin role already exist';
                            return false;
                        }

                        return true;
                    }
                ]
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['role'] = (object)[
                    'name' => old('name') ?: $name
                ];
            } else {
                $insert = [
                    'role_name' => trim($name),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                $res = $this->roleModel->insert($insert);
                if ($res) {
                    session()->setFlashdata('msg', 'Role added successfully');
                    session()->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('roles'));
                } else {
                    session()->setFlashdata('msg', 'Failed to add role');
                    session()->setFlashdata('msg_class', 'danger');
                    return redirect()->to(admin_url('roles/add'));
                }
            }
        }

        if (!isset($data['role'])) {
            $data['role'] = (object)['name' => '', 'description' => ''];
        }

        echo view('layout/header');
        echo view('roles/add', $data);   // <-- changed path
        echo view('layout/footer');
    }

    // edit role
    public function edit($id = null)
    {
        if ($id === null) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Role not found');
        }

        $roleRow = $this->roleModel->find($id);
        if (!$roleRow) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Role not found');
        }

        if( strtolower($roleRow['role_name']) == 'admin' ) {
            session()->setFlashdata('msg', 'Cannot update Admin role');
            session()->setFlashdata('msg_class', 'danger');

            return redirect()->to(admin_url('roles'));
        }

        $roleObj = (object)$roleRow;

        if ($this->request->getMethod() == 'POST') {
            $name = strip_tags($this->request->getPost('name'));
            $description = strip_tags($this->request->getPost('description'));

            $rules = [
                'name' => 'required|min_length[2]'
            ];

            if (!$this->validate($rules)) {
                $data['validation'] = $this->validator;
                $data['role'] = (object)['id' => $id, 'name' => $name];
            } else {
                $update = [
                    'role_name' => $name,
                    'description' => $description
                ];

                $res = $this->roleModel->update($id, $update);
                if ($res) {
                    session()->setFlashdata('msg', 'Role updated successfully');
                    session()->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('roles'));
                } else {
                    session()->setFlashdata('msg', 'Failed to update role');
                    session()->setFlashdata('msg_class', 'danger');
                    return redirect()->back()->withInput();
                }
            }
        }

        if (!isset($data['role'])) {
            $data['role'] = $roleObj;
        }
        echo view('layout/header');
        echo view('roles/edit', $data);   // <-- changed path
        echo view('layout/footer');
    }

    // delete (hard delete)
    public function delete($id = null)
    {
        if ($id === null) {
            return redirect()->to(admin_url('roles'));
        }

        $role = $this->roleModel->find($id);
        if (!$role) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Role not found');
        }

        if( strtolower($role['role_name']) == 'admin' ) {
            session()->setFlashdata('msg', 'Admin role can not be deleted');
            session()->setFlashdata('msg_class', 'danger');

            return redirect()->to(admin_url('roles'));
        }

        $res = $this->roleModel->delete($id);
        if ($res) {
            session()->setFlashdata('msg', 'Role deleted');
            session()->setFlashdata('msg_class', 'success');
        } else {
            session()->setFlashdata('msg', 'Failed to delete');
            session()->setFlashdata('msg_class', 'danger');
        }
        return redirect()->to(admin_url('roles'));
    }
    
    public function permissions($role_id)
    {
        $role = $this->roleModel->find($role_id);
        if (!$role) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Role not found');
        }

        // modules + actions
        $modules = $this->moduleModel->findAll();
        foreach ($modules as &$m) {
            $m['actions'] = $this->moduleActionModel
                ->where('module_id', $m['id'])
                ->findAll();
        }

        $data = [
            'role'     => $role,
            'modules'  => $modules,
            'assigned' => $this->permissionModel->getAssignedActionIds($role_id)
        ];

        echo view('layout/header');
        echo view('roles/permissions', $data);
        echo view('layout/footer');
    }


    public function savePermissions($role_id)
    {
        $role = $this->roleModel->find($role_id);
        if (!$role) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Role not found');
        }

        if( strtolower($role['role_name']) == 'admin' ) {
            session()->setFlashdata('msg', 'Admin permission can not be edited');
            session()->setFlashdata('msg_class', 'danger');

            return redirect()->to(admin_url('roles'));
        }


        // checkbox name="actions[]"
        $actionIds = $this->request->getPost('actions') ?? [];

        // 🔥 old permissions delete + new insert
        $this->permissionModel->sync($role_id, $actionIds);

        session()->setFlashdata('msg', 'Permissions updated');
        session()->setFlashdata('msg_class', 'success');

        return redirect()->to(admin_url('roles/permissions/' . $role_id));
    }
}
