<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Exceptions\DatabaseException;

class InitPermissions extends BaseCommand
{
    protected $group       = 'App';
    protected $name        = 'app:perm';
    protected $description = 'Init app permissions';

    public function run(array $params)
    {
        $modules = [
            'Dashboard' => ['view'],
            'News' => ['view', 'create', 'edit', 'delete'],
            'Slider' => ['view', 'create', 'edit', 'delete'],
            'Category' => ['view', 'create', 'edit', 'delete'],
            'Slot' => ['view', 'create', 'edit', 'delete'],
            'Winning Price' => ['view', 'create', 'edit', 'delete'],
            'Money' => ['add', 'deduct', 'view_add_details', 'view_deduct_details'],
            'Approve' => ['withdraw', 'transfer'],
            'Game' => ['manage'],
            'Play History' => ['manage'],
            'Result' => ['manage'],
            'Account List' => ['manage'],
            'Report' => ['view'],
            'Customer Report' => ['view'],
            'Settings' => ['manage'],
            'Backup' => 'manage',
            'Admin' => ['manage'],
            'Role' => ['manage']
        ];

        $db = db_connect();

        try {
            $db->transException(true)->transStart();

            $this->clearPerms($db);
            
            foreach($modules as $module => $perm) {

                // ensure permission list is always an array (some entries may be a string)
                $perms = is_array($perm) ? $perm : [$perm];

                // insert modules 
                $db->table('modules')->insert([
                    'name' => $module
                ]); 

                $moduleId = $db->insertID();

                // insert module actions
                foreach ($perms as $p) {
                    $db->table('module_actions')->insert([
                        'module_id' => $moduleId,
                        'name' => $p
                    ]);
                }
            }

            $this->initAdminPermissions($db);

            $db->transComplete();
            CLI::write('Permissions initialized successfully.', 'green');
        } catch (DatabaseException $e) {
            print_r($e->getMessage());
            // Automatically rolled back already.
            CLI::write('Error please try again', 'red');
        }
    }

    /**
     * Clear existing permissions
     *
     * @param $db
     * @return void
     */
    private function clearPerms($db)
    {
        $sql = "DELETE FROM permissions";
        $db->query($sql);

        $sql = "DELETE FROM module_actions";
        $db->query($sql);

        $sql = "DELETE FROM modules";
        $db->query($sql);
    }

    /**
     * Init admin perms
     *
     * @param $db
     * @return void
     */
    private function initAdminPermissions($db)
    {
        $sql = "SELECT role_id FROM tbl_role WHERE role_name = 'admin' LIMIT 1";
        $role = $db->query($sql)->getRow();

        if( is_null($role) ) {
            CLI::write('Admin role not found. Skipping admin permissions initialization.', 'yellow');
            return;
        }

        $roleId = $role->role_id;

        $moduleActions = $db->table('module_actions')->select('id')->get()->getResult();

        foreach ($moduleActions as $action) {
            $db->table('permissions')->insert([
                'role_id' => $roleId,
                'module_action_id' => $action->id
            ]);
        }
        CLI::write('Admin permissions initialized successfully.', 'green');
    }
}