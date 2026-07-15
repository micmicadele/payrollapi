<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMAdvancesHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tSMAdvanceHist';
    protected $fillable =
    [
        'empid',
        'AdvId',
        'descript',
        'advpay',
        'AdvType',
        'advdue',
        'advbal',
        'startperiod',
        'endperiod',
        'pmonth',
        'pyear',
        'from_payroll',
        'RefDate',
        'Remarks',
        'RefName',
        'RefNumber',
    ];

    public $timestamps = false;
}
