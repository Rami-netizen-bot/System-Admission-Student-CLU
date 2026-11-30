<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'name_km',
        'contact_email',
        'phone',
        'academic_year',
        'default_language',
        'logo_url',
    ];
}