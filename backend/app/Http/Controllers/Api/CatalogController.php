<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        return response()->json(['data' => $query->orderBy('id')->get()]);
    }

    public function semesters()
    {
        return response()->json(['data' => Semester::orderByDesc('start_date')->get()]);
    }

    public function courses(Request $request)
    {
        $query = Course::with(['department:id,code,name', 'instructor:id,name', 'schedules'])
            ->withCount([
                'enrollments as enrolled_count' => fn ($q) => $q->whereIn('status', ['enrolled', 'registered']),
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
            'department_id' => 'required|exists:departments,id',
            'semester_id'   => 'required|exists:semesters,id',
            'instructor_id' => 'nullable|exists:instructors,id',
            'code'          => 'required|string|max:20|unique:courses,code',
            'title'         => 'required|string|max:150',
            'credits'       => 'required|integer|min:1|max:6',
            'capacity'      => 'required|integer|min:1',
            'description'   => 'nullable|string',
            'status'        => 'nullable|in:open,closed,full',
        ]);

        $course = Course::create($validated);
        return response()->json(['message' => 'បង្កើតមុខវិជ្ជាជោគជ័យ', 'data' => $course], 201);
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

        $course->update($request->only([
            'department_id', 'semester_id', 'instructor_id',
            'code', 'title', 'credits', 'capacity', 'description', 'status',
        ]));

        return response()->json(['message' => 'កែសម្រួលមុខវិជ្ជាជោគជ័យ', 'data' => $course]);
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