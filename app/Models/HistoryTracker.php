<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryTracker extends Model
{
    use HasFactory;
    protected $connection= 'sqlsrv';
    protected $table = 'tbl_history_actions';

    protected $fillable =
    [
        'empid',
        'program_name',
        'action_type',
        'dateandtime',
        'employee',
        'transaction_date',
    ];

    public $timestamps = false;
}
