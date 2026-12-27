<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddDropPeriod;
use App\Models\Course;
use App\Models\Semester;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    /**
     * GET /api/my-schedule
     */
    public function mySchedule(Request $request)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json([
                'error' => 'រកមិនឃើញព័ត៌មាននិស្សិតទេ (Student profile not found).',
            ], 404);
        }

        $currentSemester = Semester::where('is_current', true)->first();

        $enrollments = Enrollment::with([
            'course.schedules.classroom',
            'course.instructor',
            'course.semester',
        ])
            ->where('student_id', $student->id)
            ->where('status', 'enrolled')
            ->when($currentSemester, function ($query) use ($currentSemester) {
                $query->whereHas('course', function ($q) use ($currentSemester) {
                    $q->where('semester_id', $currentSemester->id);
                });
            })
            ->get();

        $totalCredits = $enrollments->sum(fn ($e) => $e->course?->credits ?? 0);

        return response()->json([
            'semester_name' => $currentSemester?->name ?? 'Semester 1',
            'total_credits' => $totalCredits,
            'max_credit'    => $student->max_credit ?? 18,
            'enrollments'   => $enrollments,
        ]);
    }

    /**
     * POST /api/enrollments
     */
    public function enroll(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $student = $request->user()->student;
        if (!$student) {
            return response()->json([
                'error' => 'សម្រាប់តែនិស្សិតប៉ុណ្ណោះ (Students only).',
            ], 403);
        }

        $course = Course::with(['schedules', 'enrollments'])->findOrFail($request->course_id);

        if ($course->status !== 'open') {
            return response()->json([
                'error' => 'មុខវិជ្ជានេះត្រូវបានបិទការចុះឈ្មោះហើយ (Course is closed).',
            ], 422);
        }

        // 1. Check Add/Drop Period (if configured for this semester)
        $hasPeriods = AddDropPeriod::where('semester_id', $course->semester_id)->exists();
        if ($hasPeriods) {
            $now = now();
            $activePeriod = AddDropPeriod::where('semester_id', $course->semester_id)
                ->where('open_at', '<=', $now)
                ->where('close_at', '>=', $now)
                ->exists();

            if (!$activePeriod) {
                return response()->json([
                    'error' => 'ផុតកំណត់ពេលវេលាចុះឈ្មោះ ឬបោះបង់មុខវិជ្ជា (Outside add/drop period).',
                ], 422);
            }
        }

        // 2. Check if already enrolled
        $alreadyEnrolled = Enrollment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->exists();

        if ($alreadyEnrolled) {
            return response()->json([
                'error' => 'អ្នកបានចុះឈ្មោះមុខវិជ្ជានេះរួចហើយ (Already enrolled).',
            ], 409);
        }

        // 3. Check Course Capacity
        $enrolledCount = $course->enrollments()->where('status', 'enrolled')->count();
        if ($enrolledCount >= $course->capacity) {
            return response()->json([
                'error' => 'មុខវិជ្ជានេះពេញចំនួនហើយ (Course capacity full).',
            ], 422);
        }

        // 4. Check Max Credit Limit (default 18)
        $currentEnrollments = Enrollment::with('course.schedules')
            ->where('student_id', $student->id)
            ->where('status', 'enrolled')
            ->whereHas('course', fn ($q) => $q->where('semester_id', $course->semester_id))
            ->get();

        $currentCredits = $currentEnrollments->sum(fn ($e) => $e->course?->credits ?? 0);
        $maxCredit = $student->max_credit ?? 18;

        if (($currentCredits + $course->credits) > $maxCredit) {
            return response()->json([
                'error' => "លើសចំនួនក្រេឌីតកំណត់ ({$maxCredit} credits max).",
            ], 422);
        }

        // 5. Check Timetable Schedule Conflicts
        foreach ($course->schedules as $newSlot) {
            foreach ($currentEnrollments as $existingEnr) {
                foreach ($existingEnr->course->schedules as $existingSlot) {
                    $sameDay = strtolower((string) $newSlot->day_of_week) === strtolower((string) $existingSlot->day_of_week);
                    if ($sameDay) {
                        $overlaps = $newSlot->start_time < $existingSlot->end_time
                                 && $newSlot->end_time > $existingSlot->start_time;

                        if ($overlaps) {
                            return response()->json([
                                'error' => "ជាន់ម៉ោងសិក្សាជាមួយមុខវិជ្ជា {$existingEnr->course->title} (Schedule conflict).",
                            ], 422);
                        }
                    }
                }
            }
        }

        $enrollment = DB::transaction(function () use ($student, $course) {
            return Enrollment::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'course_id'  => $course->id,
                ],
                [
                    'status'      => 'enrolled',
                    'enrolled_at' => now(),
                    'dropped_at'  => null,
                ]
            );
        });

        return response()->json([
            'message' => 'ចុះឈ្មោះមុខវិជ្ជាជោគជ័យ (Enrolled successfully)',
            'data'    => $enrollment->load('course'),
        ], 201);
    }

    /**
     * DELETE /api/enrollments/{id}
     */
    public function drop(Request $request, int $id)
    {
        $enrollment = Enrollment::with('course')->find($id);
        if (!$enrollment) {
            return response()->json(['error' => 'រកមិនឃើញការចុះឈ្មោះទេ'], 404);
        }

        $student = $request->user()->student;
        if ($student && $enrollment->student_id !== $student->id && $request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'គ្មានសិទ្ធិបោះបង់មុខវិជ្ជានេះទេ'], 403);
        }

        $hasPeriods = AddDropPeriod::where('semester_id', $enrollment->course->semester_id)->exists();
        if ($hasPeriods && $request->user()->user_role !== 'admin') {
            $now = now();
            $activePeriod = AddDropPeriod::where('semester_id', $enrollment->course->semester_id)
                ->where('open_at', '<=', $now)
                ->where('close_at', '>=', $now)
                ->exists();

            if (!$activePeriod) {
                return response()->json([
                    'error' => 'ផុតកំណត់ពេលវេលាបោះបង់មុខវិជ្ជាហើយ (Add/drop period closed).',
                ], 422);
            }
        }

        $enrollment->update([
            'status'     => 'dropped',
            'dropped_at' => now(),
        ]);

        return response()->json(['message' => 'បោះបង់មុខវិជ្ជាជោគជ័យ (Course dropped)']);
    }

    /**
     * GET /api/students/{id}/enrollments
     */
    public function studentEnrollments(int $id)
    {
        $rows = Enrollment::with(['course.schedules.classroom', 'course.instructor'])
            ->where('student_id', $id)
            ->where('status', 'enrolled')
            ->get();

        return response()->json(['data' => $rows]);
    }
}