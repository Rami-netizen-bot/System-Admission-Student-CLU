<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'department_id', 'program_id', 'semester_id', 'instructor_id',
        'code', 'title', 'credits', 'capacity', 'description', 'status',
    ];

    public function department() { return $this->belongsTo(Department::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function semester() { return $this->belongsTo(Semester::class); }
    public function instructor() { return $this->belongsTo(Instructor::class); }
    public function schedules() { return $this->hasMany(CourseSchedule::class); }
    public function enrollments()
{
    return $this->hasMany(Enrollment::class);
}
}
