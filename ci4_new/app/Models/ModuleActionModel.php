<?php
namespace App\Models;
use CodeIgniter\Model;

class ModuleActionModel extends Model
{
    protected $table = 'module_actions';
    protected $allowedFields = ['module_id','name'];

    public function getByModule()
    {
        return $this->select('module_actions.*')
            ->join('modules','modules.id = module_actions.module_id')
            ->orderBy('modules.name','ASC')
            ->orderBy('module_actions.name','ASC')
            ->findAll();
    }
}
