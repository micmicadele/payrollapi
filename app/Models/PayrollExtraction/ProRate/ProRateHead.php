<?php

namespace App\Models\PayrollExtraction\ProRate;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRateHead extends Model
{
    use HasFactory;

    protected $table = 'tbl_pro_rate_head';
    protected $primaryKey = 'id';
    protected $fillable = [
        'EmpID',
        'effectivity_date',
        'cutoff_date',
        'new_salary',
        'total_receivables',
        'total_deductions',
        'net_amount',
    ];

    public $timestamps = true;
}
