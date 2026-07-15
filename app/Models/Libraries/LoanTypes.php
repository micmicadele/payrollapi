<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanTypes extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'lbLoanType';
    protected $primaryKey = 'LTypeID';
}
