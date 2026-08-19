<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryParameter extends Model
{
    protected $fillable = [
        'salary_id',
        'name',
        'nominal',
        'urutan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'urutan'  => 'integer',
    ];

    public function salary()
    {
        return $this->belongsTo(Salary::class);
    }
}
