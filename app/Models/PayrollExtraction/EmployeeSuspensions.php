<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeSuspensions extends Model
{
    use HasFactory;

    protected $connection= 'sqlsrv';
    protected $table = 'tSuspension';
    protected $primaryKey = "headuid";

    protected $fillable = [
        'empid',
        'dFrom',
        'dTo',
        'remarks',
        'done',
        'headuid',
    ];

    public $timestamps = false;
}
