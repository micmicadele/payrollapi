<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advances extends Model
{
    use HasFactory;
    protected $connection= 'sqlsrv';
    protected $table = 'tAdvances';
    protected $primaryKey ='AdvNumber';
    
    protected $fillable =
    [
        'AdvNumber',
        'empid',
        'advid',
        'advdesc',
        'refno',
        'advdue',
        'advamount',
        'advdate',
        'advBal',
        'pmonth',
        'pyear',
        'done',
        'lastupdate',
        'lastupdatedon',
    ];

    public $timestamps = false;
}
