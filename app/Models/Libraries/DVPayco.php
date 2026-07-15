<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVPayco extends Model
{
    use HasFactory;
    protected $connection= 'sqlsrv';
    protected $table = 'lbDVPayCo';

    protected $fillable = [
        'brcode',
        'division',
        'payco',
        'companyname',
        'subtitle',
        'monthly',
        'daily',
        'lvl1',
        'lvl2',
        'ktfentry',
        'coadatabase',
        'consocode',
        'consoname',
    ];

    public $timestamps = false;
}
