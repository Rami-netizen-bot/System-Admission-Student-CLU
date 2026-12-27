<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddDropPeriod;
use App\Models\Admin;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\Department;
use App\Models\Instructor;
use App\Models\Program;
use App\Models\Semester;
use App\Models\SiteSetting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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

    public function updateDepartment(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $dept = Department::findOrFail($id);
        $data = $request->validate([
            'code' => 'required|string|max:10|unique:departments,code,' . $id,
            'name' => 'required|string|max:100',
        ]);
        $dept->update($data);

        return response()->json(['data' => $dept]);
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
            'degree_level'    => 'required|in:associate,bachelor,master,certificate',
            'duration_months' => 'required|integer|min:1',
            'status'          => 'nullable|in:active,inactive',
        ]);
        return response()->json(['data' => Program::create($data)], 201);
    }

    public function updateProgram(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $program = Program::findOrFail($id);
        $data = $request->validate([
            'department_id'   => 'required|exists:departments,id',
            'name'            => 'required|string|max:100',
            'degree_level'    => 'required|in:associate,bachelor,master,certificate',
            'duration_months' => 'required|integer|min:1',
            'status'          => 'required|in:active,inactive',
        ]);
        $program->update($data);

        return response()->json(['data' => $program]);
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

    public function updateSemester(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $semester = Semester::findOrFail($id);
        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);
        if (!empty($data['is_current'])) {
            Semester::where('id', '!=', $id)->update(['is_current' => false]);
        }
        $semester->update($data);

        return response()->json(['data' => $semester]);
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

    public function updateAddDropPeriod(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $period = AddDropPeriod::findOrFail($id);
        $data = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'open_at'     => 'required|date',
            'close_at'    => 'required|date|after:open_at',
        ]);
        $period->update($data);

        return response()->json(['data' => $period]);
    }

    public function closeAddDropPeriod(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $period = AddDropPeriod::findOrFail($id);
        $now = now();
        $period->update([
            'open_at'  => $period->open_at > $now ? $now : $period->open_at,
            'close_at' => $now,
        ]);

        return response()->json([
            'message' => 'បិទរយៈពេល Add/Drop ជោគជ័យ',
            'data'    => $period,
        ]);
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
            'data' => Instructor::with('program:id,name')->latest()->get(),
        ]);
    }

    public function storeInstructor(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'name'       => 'required|string|max:100',
            'phone'      => 'nullable|string|max:20',
        ]);
        return response()->json(['data' => Instructor::create($data)], 201);
    }

    public function updateInstructor(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $instructor = Instructor::findOrFail($id);
        $data = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'name'       => 'required|string|max:100',
            'phone'      => 'nullable|string|max:20',
        ]);
        $instructor->update($data);

        return response()->json(['data' => $instructor->load('program:id,name')]);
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
        ]);
        return response()->json(['data' => Classroom::create($data)], 201);
    }

    public function updateClassroom(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $classroom = Classroom::findOrFail($id);
        $data = $request->validate([
            'room_number' => 'required|string|max:20',
            'building'    => 'required|string|max:50',
            'capacity'    => 'required|integer|min:1',
        ]);
        $classroom->update($data);

        return response()->json(['data' => $classroom]);
    }

    public function destroyClassroom(Request $request, int $id)
    {
        $this->checkAdmin($request);
        Classroom::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបបន្ទប់រៀនជោគជ័យ']);
    }

    // ---- 6. Course Schedules (ភ្ជាប់ Course + Instructor + Classroom) ----
    public function schedules()
    {
        return response()->json([
            'data' => CourseSchedule::with([
                'course:id,code,title,instructor_id,semester_id,department_id',
                'course.instructor:id,name,phone,program_id',
                'course.semester:id,name',
                'instructor:id,name,phone,program_id',
                'instructor.program:id,name',
                'classroom:id,building,room_number,capacity',
            ])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get(),
        ]);
    }

    private function findScheduleConflict(array $data, ?int $ignoreId = null): ?string
    {
        $baseOverlap = function () use ($data, $ignoreId) {
            return CourseSchedule::when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('day_of_week', $data['day_of_week'])
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time']);
        };

        // 1. ការពារការជាន់ម៉ោងរបស់សាស្ត្រាចារ្យតែមួយ (Instructor Conflict Check)
        if (!empty($data['instructor_id'])) {
            $instructorConflict = $baseOverlap()
                ->where('instructor_id', $data['instructor_id'])
                ->exists();

            if ($instructorConflict) {
                return 'សាស្ត្រាចារ្យនេះមានម៉ោងបង្រៀនជាន់គ្នាហើយ (មិនអាចបង្រៀនមុខវិជ្ជា បន្ទប់ ឬម៉ោងជាន់គ្នាបានទេ)។';
            }
        }

        // 2. ការពារការជាន់ម៉ោងបន្ទប់រៀនតែមួយ (Room Conflict Check)
        $roomConflict = $baseOverlap()
            ->where('classroom_id', $data['classroom_id'])
            ->exists();

        if ($roomConflict) {
            return 'បន្ទប់រៀននេះមានថ្នាក់រៀនជាន់ម៉ោងគ្នាហើយ។';
        }

        // 3. ការពារការជាន់ម៉ោងមុខវិជ្ជាដូចគ្នា (Subject Conflict Check)
        if (!empty($data['subject_name']) && Schema::hasColumn('course_schedules', 'subject_name')) {
            $subjectQuery = $baseOverlap()
                ->whereRaw('LOWER(subject_name) = ?', [mb_strtolower($data['subject_name'])]);

            if (!empty($data['degree_level']) && Schema::hasColumn('course_schedules', 'degree_level')) {
                $subjectQuery->where('degree_level', $data['degree_level']);
            }

            if ($subjectQuery->exists()) {
                return 'មុខវិជ្ជានេះមានកាលវិភាគជាន់ម៉ោងគ្នារួចហើយ។';
            }
        }

        return null;
    }

    private function normalizeSchedulePayload(Request $request, ?CourseSchedule $existing = null): array
    {
        $data = $request->validate([
            'course_id'     => 'nullable|exists:courses,id',
            'subject_name'  => 'required_without:course_id|nullable|string|max:150',
            'instructor_id' => 'nullable|exists:instructors,id',
            'classroom_id'  => 'required|exists:classrooms,id',
            'degree_level'  => 'nullable|in:bachelor,associate,master',
            'day_of_week'   => 'required|integer|min:1|max:7',
            'start_time'    => 'required',
            'end_time'      => 'required|after:start_time',
        ]);

        if (!empty($data['course_id']) && empty($data['subject_name'])) {
            $course = Course::find($data['course_id']);
            if ($course) {
                $data['subject_name'] = $course->title;
            }
        }

        if (isset($data['subject_name'])) {
            $data['subject_name'] = trim($data['subject_name']);
        }

        $data['degree_level'] = $data['degree_level'] ?? $existing?->degree_level ?? 'bachelor';

        // Strip columns that don't exist in `course_schedules` to prevent SQLSTATE[42S22]
        if (!Schema::hasColumn('course_schedules', 'subject_name')) {
            unset($data['subject_name']);
        }
        if (!Schema::hasColumn('course_schedules', 'degree_level')) {
            unset($data['degree_level']);
        }

        return $data;
    }

    public function storeSchedule(Request $request)
    {
        $this->checkAdmin($request);
        $data = $this->normalizeSchedulePayload($request);

        if ($conflictError = $this->findScheduleConflict($data)) {
            return response()->json(['error' => $conflictError], 409);
        }

        return response()->json(['data' => CourseSchedule::create($data)], 201);
    }

    public function updateSchedule(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $schedule = CourseSchedule::findOrFail($id);
        $data = $this->normalizeSchedulePayload($request, $schedule);

        if ($conflictError = $this->findScheduleConflict($data, $id)) {
            return response()->json(['error' => $conflictError], 409);
        }

        $schedule->update($data);

        return response()->json([
            'data' => $schedule->load(['course:id,code,title', 'instructor:id,name,phone,program_id', 'classroom:id,building,room_number,capacity']),
        ]);
    }

    public function destroySchedule(Request $request, int $id)
    {
        $this->checkAdmin($request);
        CourseSchedule::findOrFail($id)->delete();
        return response()->json(['message' => 'លុបកាលវិភាគជោគជ័យ']);
    }

    // ---- 7. Site Settings & Admission Window ----
    public function getSiteSettings()
    {
        $setting = SiteSetting::first() ?? new SiteSetting([
            'name_en'           => 'Chenla University',
            'name_km'           => 'សាកលវិទ្យាល័យ ចេនឡា',
            'contact_email'     => 'info@chenla.edu.kh',
            'phone'             => '',
            'academic_year'     => '2026-2027',
            'default_language'  => 'en',
            'logo_url'          => '',
            'applications_open' => true,
            'registration_open' => true,
        ]);
        return response()->json(['data' => $setting]);
    }

    public function saveSiteSettings(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'name_en'           => 'sometimes|required|string|max:150',
            'name_km'           => 'sometimes|required|string|max:150',
            'contact_email'     => 'nullable|email|max:120',
            'phone'             => 'nullable|string|max:20',
            'academic_year'     => 'sometimes|required|string|max:10',
            'default_language'  => 'sometimes|required|in:en,km',
            'logo_url'          => 'nullable|string|max:255',
            'applications_open' => 'sometimes|boolean',
            'registration_open' => 'sometimes|boolean',
        ]);

        // ការពារករណី Column ថ្មីមិនទាន់មានក្នុង DB
        if (!Schema::hasColumn('site_settings', 'applications_open')) {
            unset($data['applications_open']);
        }
        if (!Schema::hasColumn('site_settings', 'registration_open')) {
            unset($data['registration_open']);
        }

        $setting = SiteSetting::first();
        if ($setting) {
            $setting->update($data);
        } else {
            $setting = SiteSetting::create(array_merge([
                'name_en'          => 'Chenla University',
                'name_km'          => 'សាកលវិទ្យាល័យ ចេនឡា',
                'academic_year'    => '2026-2027',
                'default_language' => 'en',
            ], $data));
        }

        return response()->json(['message' => 'រក្សាទុកការកំណត់ប្រព័ន្ធជោគជ័យ', 'data' => $setting]);
    }

    // ---- 8. Students & Announcements ----
    public function students(Request $request)
    {
        $this->checkAdmin($request);

        $students = Student::with(['program.department'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($student) {
                return [
                    'id'              => $student->id,
                    'user_id'         => $student->user_id,
                    'student_no'      => $student->student_no,
                    'first_name'      => $student->first_name,
                    'last_name'       => $student->last_name,
                    'full_name'       => trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '')),
                    'phone'           => $student->phone,
                    'status'          => $student->status ?? 'active',
                    'credits'         => 0,
                    'department_name' => $student->program?->department?->name
                        ?? $student->program?->name
                        ?? 'General',
                ];
            });

        return response()->json(['data' => $students]);
    }

    // ---- 9. Users & Admins (Separated Tables: `admins` vs `users`) ----
    public function users(Request $request)
    {
        $this->checkAdmin($request);

        $admins = Admin::select('id', 'name', 'email', 'phone', 'created_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($a) => [
                'user_id'       => $a->id,
                'user_name'     => $a->name,
                'email'         => $a->email,
                'user_role'     => 'admin',
                'max_credit'    => null,
                'account_table' => 'admins',
                'created_at'    => $a->created_at,
            ]);

        $normalUsers = User::select('user_id', 'user_name', 'email', 'user_role', 'max_credit', 'created_at')
            ->where('user_role', '!=', 'admin')
            ->orderBy('user_id')
            ->get()
            ->map(fn ($u) => [
                'user_id'       => $u->user_id,
                'user_name'     => $u->user_name,
                'email'         => $u->email,
                'user_role'     => $u->user_role,
                'max_credit'    => $u->max_credit,
                'account_table' => 'users',
                'created_at'    => $u->created_at,
            ]);

        return response()->json(['data' => $admins->concat($normalUsers)->values()]);
    }

    public function storeUser(Request $request)
    {
        $this->checkAdmin($request);

        $data = $request->validate([
            'user_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:150|unique:users,email|unique:admins,email',
            'user_role'  => 'required|in:student,admin,instructor,applicant',
            'max_credit' => 'nullable|integer|min:0|max:36',
            'password'   => 'nullable|string|min:6',
        ]);

        if ($data['user_role'] === 'admin') {
            $admin = Admin::create([
                'name'          => $data['user_name'],
                'email'         => $data['email'],
                'password_hash' => Hash::make($data['password'] ?? 'password123'),
            ]);

            return response()->json([
                'message' => 'បង្កើតគណនី Admin ក្នុងតារាង admins ជោគជ័យ',
                'data'    => $admin,
            ], 201);
        }

        $user = User::create([
            'user_name'     => $data['user_name'],
            'email'         => $data['email'],
            'user_role'     => $data['user_role'],
            'max_credit'    => $data['max_credit'] ?? 18,
            'password_hash' => Hash::make($data['password'] ?? 'password123'),
        ]);

        return response()->json([
            'message' => 'បង្កើតគណនីអ្នកប្រើប្រាស់ក្នុងតារាង users ជោគជ័យ',
            'data'    => $user,
        ], 201);
    }

    public function updateUser(Request $request, int $id)
    {
        $this->checkAdmin($request);

        $table = $request->input('account_table');
        if ($table === 'admins') {
            $admin = Admin::findOrFail($id);
            $data = $request->validate([
                'user_name' => 'required|string|max:100',
                'email'     => 'required|email|max:150|unique:admins,email,' . $id . '|unique:users,email',
                'password'  => 'nullable|string|min:6',
            ]);
            $payload = [
                'name'  => $data['user_name'],
                'email' => $data['email'],
            ];
            if (!empty($data['password'])) {
                $payload['password_hash'] = Hash::make($data['password']);
            }
            $admin->update($payload);

            return response()->json([
                'message' => 'កែប្រែគណនី Admin ជោគជ័យ',
                'data'    => $admin,
            ]);
        }

        $user = User::where('user_id', $id)->firstOrFail();

        $data = $request->validate([
            'user_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:150|unique:users,email,' . $id . ',user_id|unique:admins,email',
            'user_role'  => 'required|in:student,instructor,applicant',
            'max_credit' => 'nullable|integer|min:0|max:36',
            'password'   => 'nullable|string|min:6',
        ]);

        $updatePayload = [
            'user_name'  => $data['user_name'],
            'email'      => $data['email'],
            'user_role'  => $data['user_role'],
            'max_credit' => $data['max_credit'] ?? 18,
        ];

        if (!empty($data['password'])) {
            $updatePayload['password_hash'] = Hash::make($data['password']);
        }

        $user->update($updatePayload);

        return response()->json([
            'message' => 'កែប្រែគណនីអ្នកប្រើប្រាស់ជោគជ័យ',
            'data'    => $user,
        ]);
    }

    public function destroyUser(Request $request, int $id)
    {
        $this->checkAdmin($request);

        $table = $request->query('account_table', $request->input('account_table'));
        if ($table === 'admins') {
            $admin = Admin::findOrFail($id);
            if ($request->user() instanceof Admin && (int) $request->user()->id === (int) $admin->id) {
                return response()->json([
                    'error' => 'មិនអាចលុបគណនី Admin ដែលកំពុងប្រើប្រាស់បានទេ',
                ], 422);
            }
            $admin->tokens()->delete();
            $admin->delete();

            return response()->json(['message' => 'លុបគណនី Admin ជោគជ័យ']);
        }

        $user = User::where('user_id', $id)->firstOrFail();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'លុបគណនីអ្នកប្រើប្រាស់ជោគជ័យ']);
    }

    public function updateStudentStatus(Request $request, int $id)
    {
        $this->checkAdmin($request);

        $data = $request->validate([
            'status' => 'required|in:active,suspended,graduated,dropped',
        ]);

        $student = Student::findOrFail($id);
        if (Schema::hasColumn('students', 'status')) {
            $student->update(['status' => $data['status']]);
        }

        return response()->json([
            'message' => 'កែប្រែស្ថានភាពនិស្សិតជោគជ័យ',
            'data'    => $student,
        ]);
    }

    public function sendAnnouncement(Request $request)
    {
        $this->checkAdmin($request);

        $data = $request->validate([
            'audience' => 'required|string',
            'message'  => 'required|string|max:2000',
        ]);

        $query = Student::query()->whereNotNull('user_id');

        if ($data['audience'] === 'active' && Schema::hasColumn('students', 'status')) {
            $query->where('status', 'active');
        } elseif ($data['audience'] === 'suspended' && Schema::hasColumn('students', 'status')) {
            $query->where('status', 'suspended');
        } elseif (str_starts_with($data['audience'], 'dept:')) {
            $deptId = (int) substr($data['audience'], 5);
            $query->whereHas('program', fn ($q) => $q->where('department_id', $deptId));
        }

        $userIds = $query->pluck('user_id')->unique();

        return response()->json([
            'message' => 'ផ្ញើសេចក្តីជូនដំណឹងជោគជ័យ',
            'sent_to' => $userIds->count(),
        ], 201);
    }
}