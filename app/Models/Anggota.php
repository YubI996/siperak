<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;
    protected $table = 'anggota_pokmas';
        protected $fillable = [
        'nama',
        'NIK',
        'jabatan',
        'alamat',
        'noHP',
        'created_at',
        'updated_at',
    ];

}
