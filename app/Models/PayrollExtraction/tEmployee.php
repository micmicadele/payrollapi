<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployee extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tEmployee';
    protected $primaryKey = 'EmpID';

    protected $fillable =
    [
        'EmpID',
        'vl',
        'sl',
        'Hobby',
        'wname',
        'division',
        'payco',
        'atmgroup',
        'ktf_investment'
    ];

    public $timestamps = false;
}
