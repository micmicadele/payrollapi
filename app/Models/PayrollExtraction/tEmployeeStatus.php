<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployeeStatus extends Model
{
    use HasFactory;
    protected $connection= 'sqlsrv';
    protected $table = 'tEmployee_status';
    public $timestamps = false;
}
