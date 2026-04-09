<?php
namespace App\Models;

use CodeIgniter\Model;

class PermissionModel extends Model
{
    protected $table = 'permissions';
    protected $primaryKey = 'id';
    protected $allowedFields = ['role_id','module_action_id'];

    /**
     * Get assigned action IDs for a role
     */
    public function getAssignedActionIds($roleId)
    {
        return $this->where('role_id', $roleId)
                    ->findColumn('module_action_id') ?? [];
    }

    /**
     * Sync permissions (delete old + insert new)
     */
    public function sync($roleId, array $actionIds)
    {
        $this->where('role_id', $roleId)->delete();

        $data = [];
        foreach ($actionIds as $actionId) {
            $data[] = [
                'role_id' => $roleId,
                'module_action_id' => $actionId
            ];
        }

        if (!empty($data)) {
            $this->insertBatch($data);
        }
    }
}
