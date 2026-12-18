<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Course;
use App\Models\Department;
use App\Models\Program;
use App\Models\Semester;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function departments()
    {
        return response()->json([
            'data' => Department::withCount(['instructors', 'courses'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function programs(Request $request)
    {
        $query = Program::with('department:id,code,name');

        if (!$request->boolean('all')) {
            $query->where('status', 'active');
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $maxStudents = 35;
        $programs = $query->orderBy('id')->get()->map(function ($program) use ($maxStudents) {
            $registered = Admission::where('status', 'approved')
                ->where(function ($q) use ($program) {
                    $q->where('program_id', $program->id)
                        ->orWhere('program', $program->name);
                })
                ->count();

            $program->registered_count = $registered;
            $program->max_students = $maxStudents;
            $program->remaining_seats = max(0, $maxStudents - $registered);
            $program->is_full = $registered >= $maxStudents;

            return $program;
        });

        return response()->json(['data' => $programs]);
    }

    public function semesters()
    {
        if (Semester::count() === 0) {
            Semester::insert([
                [
                    'name'       => 'ឆមាសទី ១',
                    'start_date' => '2026-10-01',
                    'end_date'   => '2027-02-28',
                    'is_current' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name'       => 'ឆមាសទី ២',
                    'start_date' => '2027-03-01',
                    'end_date'   => '2027-07-31',
                    'is_current' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        return response()->json(['data' => Semester::orderBy('id')->get()]);
    }

    public function courses(Request $request)
    {
        $query = Course::with([
            'department:id,code,name',
            'program:id,name,department_id',
            'instructor:id,name',
            'semester:id,name',
            'schedules.classroom:id,building,room_number',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('semester_id')) {
            $query->where('semester_id', $request->semester_id);
        }

        return response()->json(['data' => $query->orderBy('code')->get()]);
    }

    public function storeCourse(Request $request)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $validated = $request->validate([
            'program_id'    => 'nullable|exists:programs,id',
            'department_id' => 'required_without:program_id|nullable|exists:departments,id',
            'semester_id'   => 'required|exists:semesters,id',
            'instructor_id' => 'nullable|exists:instructors,id',
            'code'          => 'required|string|max:20|unique:courses,code',
            'title'         => 'required|string|max:150',
            'credits'       => 'required|integer|min:1|max:18',
            'capacity'      => 'required|integer|min:1|max:35',
            'description'   => 'nullable|string',
            'status'        => 'nullable|in:open,closed,full',
        ]);

        if (!empty($validated['program_id'])) {
            $prog = Program::find($validated['program_id']);
            if ($prog) {
                $validated['department_id'] = $prog->department_id;
            }
        }

        $course = Course::create($validated);
        return response()->json([
            'message' => 'បង្កើតមុខវិជ្ជាជោគជ័យ',
            'data'    => $course->load(['department:id,code,name', 'program:id,name,department_id', 'semester:id,name']),
        ], 201);
    }

    public function updateCourse(Request $request, int $id)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $course = Course::find($id);
        if (!$course) {
            return response()->json(['error' => 'រកមិនឃើញមុខវិជ្ជាទេ'], 404);
        }

        $validated = $request->validate([
            'program_id'    => 'nullable|exists:programs,id',
            'department_id' => 'nullable|exists:departments,id',
            'semester_id'   => 'sometimes|required|exists:semesters,id',
            'instructor_id' => 'nullable|exists:instructors,id',
            'code'          => 'sometimes|required|string|max:20|unique:courses,code,' . $id,
            'title'         => 'sometimes|required|string|max:150',
            'credits'       => 'sometimes|required|integer|min:1|max:18',
            'capacity'      => 'sometimes|required|integer|min:1|max:35',
            'description'   => 'nullable|string',
            'status'        => 'nullable|in:open,closed,full',
        ]);

        if (!empty($validated['program_id'])) {
            $prog = Program::find($validated['program_id']);
            if ($prog) {
                $validated['department_id'] = $prog->department_id;
            }
        }

        $course->update($validated);

        return response()->json([
            'message' => 'កែសម្រួលមុខវិជ្ជាជោគជ័យ',
            'data'    => $course->load(['department:id,code,name', 'program:id,name,department_id', 'semester:id,name']),
        ]);
    }

    public function destroyCourse(Request $request, int $id)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $course = Course::find($id);
        if (!$course) {
            return response()->json(['error' => 'រកមិនឃើញមុខវិជ្ជាទេ'], 404);
        }

        $course->delete();
        return response()->json(['message' => 'លុបមុខវិជ្ជាជោគជ័យ']);
    }
}