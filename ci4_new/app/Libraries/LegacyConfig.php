<?php
namespace App\Libraries;

class LegacyConfig
{
    public function item($key)
    {
        $config = config('CustomConfig');
        return $config->$key ?? null;
    }
}
