<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLoanHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLoanHist';
    protected $fillable =
    [
        'EmpID',
        'LTypeID',
        'LoanID',
        'LoanAmt',
        'Descript',
        'LoanBal',
        'PMonth',
        'PYear',
        'Interest',
        'Principal',
        'from_payroll',
        'RefDate',
        'RefNumber',
        'RefName',
        'Remarks',
    ];

    public $timestamps = false;
}
