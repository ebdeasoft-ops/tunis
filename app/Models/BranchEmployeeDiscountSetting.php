<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchEmployeeDiscountSetting extends Model
{
    protected $fillable = [
        'branchs_id',
        'default_max_discount',
        'manager_approval_threshold',
    ];

    protected $casts = [
        'default_max_discount' => 'float',
        'manager_approval_threshold' => 'float',
    ];
}
