<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $fillable = [
        'name',
        'jam_masuk',
        'jam_keluar',
        'toleransi',
    ];
}
