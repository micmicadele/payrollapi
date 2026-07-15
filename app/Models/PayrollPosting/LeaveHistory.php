<?php

namespace App\Models\PayrollPosting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveHistory extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'hr_tbl_leavehist';
    protected $primaryKey = 'empid';

    protected $fillable =
    [
        'empid',
        'nyear',
        'vlearned',
        'vlused',
        'vlbalance',
        'slearned',
        'slused',
        'slbalance',
        'remarks',
    ];

    public $timestamps = false;
}
