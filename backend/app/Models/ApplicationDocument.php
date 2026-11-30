<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicationDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'doc_type',
        'file_url',
        'status',
        'verified_by',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by', 'user_id');
    }
}