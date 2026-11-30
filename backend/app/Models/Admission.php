<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    protected $fillable = [
        'application_no', 'student_name', 'gender', 'dob', 'nationality',
        'id_number', 'phone', 'email', 'province', 'guardian_name',
        'guardian_phone', 'high_school', 'graduation_year', 'grade',
        'program', 'shift', 'program_id', 'intake_id',
        'status', 'decided_by', 'decided_at', 'remarks',
    ];

    protected $casts = ['dob' => 'date', 'decided_at' => 'datetime'];

    public function programDetail() { return $this->belongsTo(Program::class, 'program_id'); }
    public function decider() { return $this->belongsTo(User::class, 'decided_by', 'user_id'); }
    public function documents() { return $this->hasMany(ApplicationDocument::class); }
    public function histories() { return $this->hasMany(ApplicationHistory::class); }
}