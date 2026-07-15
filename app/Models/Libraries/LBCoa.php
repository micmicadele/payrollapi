<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBCoa extends Model
{
    use HasFactory;

    protected $connection= 'tfinance';

    protected $table = 'lb_central_coa';

    public $timestamps = false;
}
