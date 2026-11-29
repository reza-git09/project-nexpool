<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Pengunjung extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'pengunjung';

    protected $fillable = [
        'nama',
        'email',
        'username',
        'password',
        'no_hp',
        'alamat',
    ];

    protected $hidden = [
        'password',
    ];
}
