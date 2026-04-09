namespace App\Models;

use CodeIgniter\Model;

class RolePermissionModel extends Model
{
    protected $table = 'tbl_role_permissions';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'role_id',
        'permission_id',
        'can_view',
        'can_insert',
        'can_edit',
        'can_delete'
    ];
}
