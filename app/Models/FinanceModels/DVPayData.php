<?php

namespace App\Models\FinanceModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVPayData extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tDvPayData';

    protected $fillable =
    [
        'brcode',
        'payfrom',
        'payto',
        'payco',
        'division',
        'level1',
        'level2',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'extracted',
        'description',
        'payfreq',
        'remarks',
        'dvnumber',
    ];

    public $timestamps = false;
}
