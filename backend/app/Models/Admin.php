<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'phone',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected $appends = [
        'user_id',
        'user_name',
        'user_role',
    ];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getUserIdAttribute(): int
    {
        return (int) $this->id;
    }

    public function getUserNameAttribute(): string
    {
        return (string) $this->name;
    }

    public function getUserRoleAttribute(): string
    {
        return 'admin';
    }
}
