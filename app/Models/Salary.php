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
}
