<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicationHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'event',
        'actor_id',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id', 'user_id');
    }
}