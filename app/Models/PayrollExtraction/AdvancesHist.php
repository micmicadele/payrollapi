<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tAdvancesHist';
    protected $fillable =
    [
        'empid',
        'AdvId',
        'advtype',
        'descript',
        'advdue',
        'advdate',
        'advbal',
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
