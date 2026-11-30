<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'is_current'];
    protected $casts = ['is_current' => 'boolean', 'start_date' => 'date', 'end_date' => 'date'];

    public function courses() { return $this->hasMany(Course::class); }
    public function addDropPeriods() { return $this->hasMany(AddDropPeriod::class); }
}