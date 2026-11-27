<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $table = 'usuarios';
    protected $fillable = ['nombre', 'apellido', 'email', 'password', 'telefono', 'admin', 'confirmado', 'token'];
    protected $hidden = ['password', 'token'];
}