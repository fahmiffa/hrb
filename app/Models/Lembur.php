<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lembur extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'keterangan',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lemburEmployees()
    {
        return $this->hasMany(LemburEmployee::class);
    }

    public function employees()
    {
        return $this->belongsToMany(Employe::class, 'lembur_employees', 'lembur_id', 'employe_id');
    }
}

