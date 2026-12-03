<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserEmployeeDiscountLimit extends Model
{
    protected $fillable = ['branchs_id', 'user_id', 'discount_limit'];

    protected $casts = ['discount_limit' => 'float'];
}
