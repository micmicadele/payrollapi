<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBPreDVEntry extends Model
{
    use HasFactory;

    protected $connection= 'sqlsrv';

    protected $table = 'LBPREDVENTRY';

    public $timestamps = false;
}
