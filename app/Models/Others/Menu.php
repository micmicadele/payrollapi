<?php

namespace App\Models\Others;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'tbl_payroll_menu';
    protected $connection = 'sqlsrv';

    public $fillable = [
        'emp_id',
        'menu_id',
    ];

    public $timestamps = false;
}
