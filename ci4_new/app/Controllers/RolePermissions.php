<?php
namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\PermissionModel;
use App\Models\PermissionListModel;

class RolePermissions extends BaseController
{
    public function index($role_id)
    {
        $roleModel = new RoleModel();
        $permModel = new PermissionModel();
        $permListModel = new PermissionListModel();

        $data['role'] = $roleModel->find($role_id);
        $data['modules'] = $permListModel->findAll();

        // existing permissions
        $existing = $permModel->where('role_id', $role_id)->findAll();
        $mapped = [];
        foreach ($existing as $e) {
            $mapped[$e['permission_id']] = $e;
        }

        $data['permissions'] = $mapped;

        echo view('layout/header');
        echo view('roles/permissions', $data);
        echo view('layout/footer');
    }

    public function save($role_id)
    {
        $permModel = new PermissionModel();
        $permModel->where('role_id', $role_id)->delete();

        $permissions = $this->request->getPost('permissions');

        if ($permissions) {
            foreach ($permissions as $pid => $acts) {
                $permModel->insert([
                    'role_id' => $role_id,
                    'permission_id' => $pid,
                    'can_view'   => isset($acts['view']) ? 1 : 0,
                    'can_insert' => isset($acts['insert']) ? 1 : 0,
                    'can_edit'   => isset($acts['edit']) ? 1 : 0,
                    'can_delete' => isset($acts['delete']) ? 1 : 0,
                ]);
            }
        }

        session()->setFlashdata('msg', 'Permissions updated');
        session()->setFlashdata('msg_class', 'success');
        return redirect()->back();
    }
}
