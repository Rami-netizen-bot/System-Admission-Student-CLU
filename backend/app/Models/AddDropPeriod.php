<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AddDropPeriod extends Model
{
    protected $fillable = ['semester_id', 'open_at', 'close_at'];
    protected $casts = ['open_at' => 'datetime', 'close_at' => 'datetime'];

    public function semester() { return $this->belongsTo(Semester::class); }
}