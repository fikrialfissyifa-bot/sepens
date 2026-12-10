<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $attributes = ['status' => 'pending', 'is_admin' => false];
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'real_name', 'ktm', 'email', 'nrp'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean'];
    }
}