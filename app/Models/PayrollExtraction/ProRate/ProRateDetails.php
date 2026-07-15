<?php

namespace App\Models\PayrollExtraction\ProRate;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRateDetails extends Model
{
    use HasFactory;

    protected $table = 'tbl_pro_rate_body';
    protected $fillable = [
        'headuid',
        'pmonth',
        'pyear',
        'type',
        'old',
        'new',
        'difference',
    ];

    public $timestamps = true;
}
