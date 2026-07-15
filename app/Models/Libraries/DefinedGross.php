<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DefinedGross extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tbl_defined_gross';
    protected $primaryKey = 'uniqueid';

    protected $fillable = [
        'EmpID',
        'gross',
        'status',
    ];

    protected $casts = [
        'EmpID' => 'string',
        'gross' => 'float',
        'status' => 'integer',
    ];

    public $timestamps = true;
}
