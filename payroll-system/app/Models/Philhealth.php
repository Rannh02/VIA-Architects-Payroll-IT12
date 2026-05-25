<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Philhealth extends Model
{
    protected $table = 'philhealth';
    protected $primaryKey = 'philhealth_id';
    public $incrementing = true;
    protected $fillable = [
        'salary_from',
        'salary_to',
        'total_contribution'
    ];

    protected $casts = [
        'salary_from' => 'decimal:2',
        'salary_to' => 'decimal:2',
        'total_contribution' => 'decimal:2'
    ];
}
