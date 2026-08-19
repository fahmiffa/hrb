<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LemburEmployee extends Model
{
    use HasFactory;

    protected $table = 'lembur_employees';

    protected $fillable = [
        'lembur_id',
        'employe_id',
        'user_id',
    ];

    public function lembur()
    {
        return $this->belongsTo(Lembur::class);
    }

    public function employe()
    {
        return $this->belongsTo(Employe::class, 'employe_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
