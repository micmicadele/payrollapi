<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomDeductions extends Model
{
    use HasFactory;

    protected $connection= 'sqlsrv';
    protected $table = 'tbl_custom_deductions_payroll';

    protected $primaryKey ='id';
    
    protected $fillable =
    [
        'EmpID',
        'type',
        'pyear',
        'pmonth',
        'amount_to_deduct',
        'exclude_loans',
        'exclude_advances',
        'remove_absences',
        'indefinite',
    ];

    public $timestamps = true;
}
