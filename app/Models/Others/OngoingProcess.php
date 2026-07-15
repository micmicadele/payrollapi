<?php

namespace App\Models\Others;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OngoingProcess extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'ongoing_process';

    public $fillable = [
        'process',
        'status',
        'userID',
    ];

    public $timestamps = false;
}
