<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddDropPeriod;
use App\Models\Classroom;
use App\Models\CourseSchedule;
use App\Models\Department;
use App\Models\Instructor;
use App\Models\Program;
use App\Models\Semester;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class AdminManagementController extends Controller
{
    private function checkAdmin(Request $request)
    {
        if ($request->user()->user_role !== 'admin') {
            abort(response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403));
        }
    }

    // ---- 1. Departments ----
    public function storeDepartment(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'code' => 'required|string|max:10|unique:departments,code',
            'name' => 'required|string|max:100',
        ]);
        return response()->json(['data' => Department::create($data)], 201);
    }

    public function destroyDepartment(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Department::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបមហាវិទ្យាល័យជោគជ័យ']);
    }

    // ---- 2. Programs ----
    public function storeProgram(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'department_id'   => 'required|exists:departments,id',
            'name'            => 'required|string|max:100',
            'degree_level'    => 'required|in:associate,bachelor,master',
            'duration_months' => 'required|integer|min:6',
            'status'          => 'nullable|string|max:20',
        ]);
        return response()->json(['data' => Program::create($data)], 201);
    }

    public function destroyProgram(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Program::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបជំនាញជោគជ័យ']);
    }

    // ---- 3. Semesters & Add/Drop Periods ----
    public function storeSemester(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);
        if (!empty($data['is_current'])) {
            Semester::query()->update(['is_current' => false]);
        }
        return response()->json(['data' => Semester::create($data)], 201);
    }

    public function destroySemester(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Semester::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបឆមាសជោគជ័យ']);
    }

    public function addDropPeriods()
    {
        return response()->json([
            'data' => AddDropPeriod::with('semester:id,name')->latest()->get(),
        ]);
    }

    public function storeAddDropPeriod(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'open_at'     => 'required|date',
            'close_at'    => 'required|date|after:open_at',
        ]);
        return response()->json(['data' => AddDropPeriod::create($data)], 201);
    }

    public function destroyAddDropPeriod(Request $request, int $id)
    {
        $this->checkAdmin($request);
        AddDropPeriod::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបរយៈពេល Add/Drop ជោគជ័យ']);
    }

    // ---- 4. Instructors ----
    public function instructors()
    {
        return response()->json([
            'data' => Instructor::with('department:id,code,name')->latest()->get(),
        ]);
    }

    public function storeInstructor(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name'          => 'required|string|max:100',
            'email'         => 'nullable|email|max:120|unique:instructors,email',
            'phone'         => 'nullable|string|max:20',
        ]);
        return response()->json(['data' => Instructor::create($data)], 201);
    }

    public function destroyInstructor(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Instructor::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបសាស្ត្រាចារ្យជោគជ័យ']);
    }

    // ---- 5. Classrooms ----
    public function classrooms()
    {
        return response()->json(['data' => Classroom::orderBy('building')->orderBy('room_number')->get()]);
    }

    public function storeClassroom(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'room_number' => 'required|string|max:20',
            'building'    => 'required|string|max:50',
            'capacity'    => 'required|integer|min:1',
            'equipment'   => 'nullable|string|max:255',
        ]);
        return response()->json(['data' => Classroom::create($data)], 201);
    }

    public function destroyClassroom(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Classroom::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបបន្ទប់រៀនជោគជ័យ']);
    }

    // ---- 6. Course Schedules (ភ្ជាប់ Course + Classroom) ----
    public function schedules()
    {
        return response()->json([
            'data' => CourseSchedule::with(['course:id,code,title', 'classroom:id,building,room_number'])->get(),
        ]);
    }

    public function storeSchedule(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'course_id'    => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'day_of_week'  => 'required|integer|min:1|max:7',
            'start_time'   => 'required',
            'end_time'     => 'required|after:start_time',
        ]);

        // ការពារការជាន់ម៉ោងបន្ទប់រៀនតែមួយ (Room Conflict Check)
        $conflict = CourseSchedule::where('classroom_id', $data['classroom_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($conflict) {
            return response()->json(['error' => 'បន្ទប់រៀននេះមានថ្នាក់រៀនជាន់ម៉ោងគ្នាហើយ'], 409);
        }

        return response()->json(['data' => CourseSchedule::create($data)], 201);
    }

    public function destroySchedule(Request $request, int $id)
    {
        $this->checkAdmin($request);
        CourseSchedule::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបកាលវិភាគជោគជ័យ']);
    }

    // ---- 7. Site Settings ----
    public function getSiteSettings()
    {
        $setting = SiteSetting::first() ?? new SiteSetting([
            'name_en'          => 'Chenla University',
            'name_km'          => 'សាកលវិទ្យាល័យ ចេនឡា',
            'contact_email'    => 'info@chenla.edu.kh',
            'phone'            => '',
            'academic_year'    => '2026-2027',
            'default_language' => 'en',
            'logo_url'         => '',
        ]);
        return response()->json(['data' => $setting]);
    }

    public function saveSiteSettings(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'name_en'          => 'required|string|max:150',
            'name_km'          => 'required|string|max:150',
            'contact_email'    => 'nullable|email|max:120',
            'phone'            => 'nullable|string|max:20',
            'academic_year'    => 'required|string|max:10',
            'default_language' => 'required|in:en,km',
            'logo_url'         => 'nullable|string|max:255',
        ]);

        $setting = SiteSetting::first();
        if ($setting) {
            $setting->update($data);
        } else {
            $setting = SiteSetting::create($data);
        }

        return response()->json(['message' => 'រក្សាទុកការកំណត់ប្រព័ន្ធជោគជ័យ', 'data' => $setting]);
    }
}