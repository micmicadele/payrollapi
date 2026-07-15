<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotInPayroll extends Model
{
    use HasFactory;

    protected $connection= 'sqlsrv';

    protected $table = 'tNotInPayMast';
    protected $primaryKey = 'nId';
    
    protected $fillable = [
        'empid',
        'wname',
        'payco',
        'division',
        'gross',
        'wtax',
        'ssscont',
        'medcont',
        'hdmfcont',
        'sssloansalary',
        'sssloancalamity',
        'hdmfloanmp',
        'hdmfloanh',
        'netpay',
        'pmonth',
        'pyear',
        'remarks',
        'inspremgold',
        'inspremgyrt',
        'sssmpf',
        'pagibigmp2'
    ];

    public $timestamps = false;
}
