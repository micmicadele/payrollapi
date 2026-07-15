<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayMaster extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tPayMaster';
    protected $fillable =
    [
        'empid',
        'levelid',
        'timeid',
        'payco',
        'wname',
        'division',
        'department',
        'positn',
        'pmonth',
        'pyear',
        'drate',
        'gptd',
        'wttd',
        'bpay',
        'ecola',
        'allowt',
        'ot',
        'ut',
        'late',
        'absent',
        'hol',
        'nd',
        'sus',
        'advances',
        'insurance',
        'loan',
        'ktfequity',
        'ktf_investor',
        'adjtax',
        'adjnontax',
        'taxid',
        'wtax',
        'sssprem',
        'phealth',
        'pagprem',
        'net',
        'fpay',
        'spay',
        'deduc',
        'commute',
        'tshield',
        'gross',
        'esssstat',
        'sssno',
        'polno',
        'tin',
        'pagid',
        'paglcno',
        'vl',
        'sl',
        'begweek',
        'endweek',
        'account',
        'dhired',
        'trate',
        'cfund',
        'holprem',
        'sssmpf',
        'PayFreq',
        'stat',
        'account_code',
        'pagibig_contri',
        'pagibig_mp2'
    ];

    public $timestamps = false;
}
