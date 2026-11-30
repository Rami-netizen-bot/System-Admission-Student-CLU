<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = [
        'user_id', 'admission_id', 'program_id', 'student_no',
        'first_name', 'last_name', 'gender', 'date_of_birth',
        'nationality', 'id_number', 'address', 'photo_url',
        'guardian_name', 'guardian_phone', 'status', 'max_credit',
    ];

    public function user() { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function program() { return $this->belongsTo(Program::class); }
    public function admission() { return $this->belongsTo(Admission::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
}