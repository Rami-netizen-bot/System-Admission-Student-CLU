<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'user_name',
        'email',
        'password_hash',
        'user_role',
        'max_credit',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
    public function student()
    {
        return $this->hasOne(Student::class, 'user_id', 'user_id');
    }
    public function enrollments()
{
    return $this->hasMany(Enrollment::class);
}
}
