<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchLibrary extends Model
{
    use HasFactory;

    protected $connection= 'sqlsrv';
    protected $table = 'lbBranch';
    protected $primaryKey = 'brcode';
}
