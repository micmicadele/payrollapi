<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MinimumWage extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tMinimumWage';
    protected $primaryKey = 'UniqueId';

    protected $fillable = [
        'Branch',
        'Monthly',
        'Daily',
        'SemiMonthly',
        'Remarks',
    ];

    public $timestamps = false;
}
