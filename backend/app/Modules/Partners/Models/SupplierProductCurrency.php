<?php

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierProductCurrency extends Model
{
    protected $table = 'currencies';

    protected $visible = ['code'];

    public $timestamps = false;
}