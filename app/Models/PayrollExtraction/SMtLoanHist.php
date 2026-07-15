<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMtLoanHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tSMLoanHist';
    protected $fillable =
    [
        'EmpID',
        'LTypeID',
        'LoanID',
        'LoanDue',
        'LoanPay',
        'Descript',
        'LoanBal',
        'startperiod',
        'endperiod',
        'pmonth',
        'pyear',
        'interest',
        'principal',
        'from_payroll',
        'RefDate',
        'RefNumber',
        'RefName',
        'Remarks',
    ];

    public $timestamps = false;
}
