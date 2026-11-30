<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddDropPeriod;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    // POST /api/enrollments (Student)
    public function enroll(Request $request)
    {
        $request->validate(['course_id' => 'required|integer']);

        $student = Student::where('user_id', $request->user()->user_id)->first();
        if (!$student) {
            return response()->json(['error' => 'រកមិនឃើញព័ត៌មាននិស្សិតទេ'], 404);
        }

        $course = Course::find($request->course_id);
        if (!$course) {
            return response()->json(['error' => 'រកមិនឃើញមុខវិជ្ជាទេ'], 404);
        }

        // ១. ពិនិត្យរយៈពេល Add/Drop (400)
        $isOpen = AddDropPeriod::where('semester_id', $course->semester_id)
            ->where('open_at', '<=', now())
            ->where('close_at', '>=', now())
            ->exists();

        if (!$isOpen) {
            return response()->json(['error' => 'Add/drop period is closed'], 400);
        }

        // ២. ពិនិត្យការចុះឈ្មោះស្ទួន (409)
        $already = Enrollment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->exists();

        if ($already) {
            return response()->json(['error' => 'Already enrolled in this course'], 409);
        }

        // ៣. ពិនិត្យចំនួនកៅអី និងក្រេឌីតសរុប (422)
        $enrolledCount = Enrollment::where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->count();

        $currentCredits = Enrollment::where('student_id', $student->id)
            ->where('enrollments.status', 'enrolled')
            ->join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->where('courses.semester_id', $course->semester_id)
            ->sum('courses.credits');

        if ($enrolledCount >= $course->capacity || ($currentCredits + $course->credits) > $student->max_credit) {
            return response()->json(['error' => 'Course is full or credit limit exceeded'], 422);
        }

        $enrollment = Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $course->id,
            'status'      => 'enrolled',
            'enrolled_at' => now(),
        ]);

        return response()->json([
            'id'        => $enrollment->id,
            'course_id' => $course->id,
            'status'    => 'enrolled',
        ], 201);
    }

    // DELETE /api/enrollments/{id} (Student)
    public function drop(Request $request, int $id)
    {
        $student = Student::where('user_id', $request->user()->user_id)->first();
        if (!$student) {
            return response()->json(['error' => 'រកមិនឃើញព័ត៌មាននិស្សិតទេ'], 404);
        }

        $enrollment = Enrollment::where('id', $id)->where('student_id', $student->id)->first();
        if (!$enrollment) {
            return response()->json(['error' => 'រកមិនឃើញការចុះឈ្មោះមុខវិជ្ជានេះទេ'], 404);
        }

        $enrollment->update(['status' => 'dropped', 'dropped_at' => now()]);
        return response()->json(['message' => 'ទម្លាក់មុខវិជ្ជាជោគជ័យ']);
    }

    // GET /api/students/{id}/enrollments
    public function studentEnrollments(int $studentId)
    {
        $rows = Enrollment::with('course:id,code,title,credits')
            ->where('student_id', $studentId)
            ->get();

        return response()->json(['data' => $rows]);
    }
}