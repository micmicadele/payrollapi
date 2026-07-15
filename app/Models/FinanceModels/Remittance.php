<?php

namespace App\Models\FinanceModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Remittance extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tRemittance';


    protected $fillable =
    [
        'EmpId',
        'Wname',
        'Division',
        'PayCo',
        'ER',
        'EE',
        'EC',
        'PayFreq',
        'DvNumber',
        'DvDate',
        'SBRNumber',
        'SBRDate',
        'PayFrom',
        'PayTo',
        'Included',
        'CheckNumber',
        'CheckDate',
        'TypeOfRemit',
        'Posted',
        'GovtID',
        'ItemParticular',
        'ItemID',
        'Remarks',
        'eempf',
        'ermpf',
        'totalmpf',
        'pagibigmp2',
        'brcode',
        'costcenter',
        'acctcode',
    ];

    public $timestamps = false;
}
