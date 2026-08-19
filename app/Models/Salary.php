<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Salary extends Model
{
    protected $fillable = [
        'positions_id',
        'nominal',
    ];

    public function position()
    {
        return $this->belongsTo(Position::class, 'positions_id');
    }

    public function parameters()
    {
        return $this->hasMany(SalaryParameter::class)->orderBy('urutan');
    }

    /**
     * Hitung total nominal dari semua parameter.
     */
    public function getTotalParameterAttribute(): float
    {
        return (float) $this->parameters->sum('nominal');
    }
}
