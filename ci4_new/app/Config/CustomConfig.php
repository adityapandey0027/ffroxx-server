<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class CustomConfig extends BaseConfig
{
    public $pay_type = array(
        'gpay' => 'GPay',
        'bank_account' => 'Bank Account',
        'paytm' => 'Paytm',
        'phonepe' => 'PhonePe',
        'upi' => 'UPI'
    );

    public $y_status = array(
        'Y' => 'Active',
        'N' => 'Inactive',
    );

    public $game_type = array(
        'Single' => 'Single',
        'Patti' => 'Patti',
        'Jodi' => 'Jodi',
        'CP' => 'CP',
    );
}
