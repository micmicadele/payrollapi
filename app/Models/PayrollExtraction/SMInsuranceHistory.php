<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMInsuranceHistory extends Model
{
    use HasFactory;
    protected $connection= 'sqlsrv';
    protected $table = 'tSMInsuranceHist';
    protected $fillable =
    [
        'EmpID',
        'InsType',
        'InsID',
        'InsGroup',
        'Descript',
        'HalfAmt',
        'PremAmt',
        'startperiod',
        'endperiod',
        'pmonth',
        'pyear',
    ];

    public $timestamps = false;
}
