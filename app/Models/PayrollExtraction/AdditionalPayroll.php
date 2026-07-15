<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdditionalPayroll extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tbl_additional_payroll';
    protected $primaryKey = 'id';
    protected $fillable = [
        'EmpID',
        'remarks',
        'cutoff',
        'pyear',
        'pmonth',
        'amount_to_add',
        'posted',
        'last_edited_by',
        'type',
    ];

    public $timestamps = true;
}
