<?php
namespace App\Models;
use CodeIgniter\Model;

class ModuleModel extends Model
{
    protected $table = 'modules';
    protected $allowedFields = ['id','name'];
}
