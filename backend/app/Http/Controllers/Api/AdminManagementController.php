<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddDropPeriod;
use App\Models\Classroom;
use App\Models\CourseSchedule;
use App\Models\Department;
use App\Models\Instructor;
use App\Models\Notification;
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
        $relations = ['department:id,code,name'];
        if (method_exists(Instructor::class, 'program')) {
            $relations[] = 'program:id,name,degree_level';
        }
        if (method_exists(Instructor::class, 'semester')) {
            $relations[] = 'semester:id,name';
        }
        if (method_exists(Instructor::class, 'classroom')) {
            $relations[] = 'classroom:id,building,room_number';
        }
        if (method_exists(Instructor::class, 'courses')) {
            $relations[] = 'courses.schedules.classroom:id,room_number';
        }

        return response()->json([
            'data' => Instructor::with($relations)->latest()->get(),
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
            'program_id'    => 'nullable|exists:programs,id',
            'semester_id'   => 'nullable|exists:semesters,id',
            'classroom_id'  => 'nullable|exists:classrooms,id',
        ]);

        foreach (['program_id', 'semester_id', 'classroom_id'] as $col) {
            if (!Schema::hasColumn('instructors', $col)) {
                unset($data[$col]);
            }
        }

        return response()->json(['data' => Instructor::create($data)], 201);
    }

    public function updateInstructor(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $instructor = Instructor::findOrFail($id);
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name'          => 'required|string|max:100',
            'email'         => 'nullable|email|max:120|unique:instructors,email,' . $id,
            'phone'         => 'nullable|string|max:20',
            'program_id'    => 'nullable|exists:programs,id',
            'semester_id'   => 'nullable|exists:semesters,id',
            'classroom_id'  => 'nullable|exists:classrooms,id',
        ]);

        foreach (['program_id', 'semester_id', 'classroom_id'] as $col) {
            if (!Schema::hasColumn('instructors', $col)) {
                unset($data[$col]);
            }
        }

        $instructor->update($data);

        return response()->json(['data' => $instructor]);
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

    public function updateClassroom(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $classroom = Classroom::findOrFail($id);
        $data = $request->validate([
            'room_number' => 'required|string|max:20',
            'building'    => 'required|string|max:50',
            'capacity'    => 'required|integer|min:1',
            'equipment'   => 'nullable|string|max:255',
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

    // ---- 6. Course Schedules (ភ្ជាប់ Course + Classroom) ----
    public function schedules()
    {
        return response()->json([
            'data' => CourseSchedule::with(['course:id,code,title,semester_id,department_id,instructor_id', 'classroom:id,building,room_number'])->get(),
        ]);
    }

    public function storeSchedule(Request $request)
    {
        $this->checkAdmin($request);
        $data = $request->validate([
            'course_id'    => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'day_of_week'  => 'nullable|integer|min:1|max:7',
            'days'         => 'nullable|array|min:1',
            'days.*'       => 'integer|min:1|max:7',
            'start_time'   => 'required',
            'end_time'     => 'required|after:start_time',
            'group_name'   => 'nullable|string|max:100',
            'force'        => 'nullable|boolean',
        ]);

        $targetDays = !empty($data['days'])
            ? $data['days']
            : [($data['day_of_week'] ?? 1)];

        // ការពារការជាន់ម៉ោងបន្ទប់រៀនតែមួយ (Room Conflict Check)
        if (empty($data['force'])) {
            $conflict = CourseSchedule::where('classroom_id', $data['classroom_id'])
                ->whereIn('day_of_week', $targetDays)
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->exists();

            if ($conflict) {
                return response()->json(['error' => 'បន្ទប់រៀននេះមានថ្នាក់រៀនជាន់ម៉ោងគ្នាហើយ'], 409);
            }
        }

        $hasGroupCol = Schema::hasColumn('course_schedules', 'group_name');
        $created = [];

        foreach ($targetDays as $day) {
            $payload = [
                'course_id'    => $data['course_id'],
                'classroom_id' => $data['classroom_id'],
                'day_of_week'  => $day,
                'start_time'   => $data['start_time'],
                'end_time'     => $data['end_time'],
            ];

            if ($hasGroupCol && !empty($data['group_name'])) {
                $payload['group_name'] = $data['group_name'];
            }

            $created[] = CourseSchedule::create($payload);
        }

        return response()->json(['data' => $created], 201);
    }

    public function updateSchedule(Request $request, int $id)
    {
        $this->checkAdmin($request);
        $schedule = CourseSchedule::findOrFail($id);
        $data = $request->validate([
            'course_id'    => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'day_of_week'  => 'required|integer|min:1|max:7',
            'start_time'   => 'required',
            'end_time'     => 'required|after:start_time',
            'group_name'   => 'nullable|string|max:100',
        ]);

        $conflict = CourseSchedule::where('id', '!=', $id)
            ->where('classroom_id', $data['classroom_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($conflict) {
            return response()->json(['error' => 'បន្ទប់រៀននេះមានថ្នាក់រៀនជាន់ម៉ោងគ្នាហើយ'], 409);
        }

        if (!Schema::hasColumn('course_schedules', 'group_name')) {
            unset($data['group_name']);
        }

        $schedule->update($data);

        return response()->json(['data' => $schedule]);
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
            'name_km'           => 'nullable|string|max:150',
            'contact_email'     => 'nullable|email|max:120',
            'phone'             => 'nullable|string|max:30',
            'academic_year'     => 'sometimes|required|string|max:20',
            'default_language'  => 'sometimes|required|in:en,km',
            'logo_url'          => 'nullable|string',
            'login_banner_url'  => 'nullable|string',
            'applications_open' => 'sometimes|boolean',
            'registration_open' => 'sometimes|boolean',
        ]);

        // ការពារករណី Column ថ្មីមិនទាន់មានក្នុង DB
        foreach (['login_banner_url', 'applications_open', 'registration_open'] as $col) {
            if (!Schema::hasColumn('site_settings', $col)) {
                unset($data[$col]);
            }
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

        $students = Student::with(['program.department', 'enrollments.course'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($student) {
                $credits = $student->enrollments
                    ->whereIn('status', ['enrolled', 'registered'])
                    ->sum(fn ($e) => $e->course?->credits ?? 0);

                return [
                    'id'              => $student->id,
                    'user_id'         => $student->user_id,
                    'student_no'      => $student->student_no,
                    'first_name'      => $student->first_name,
                    'last_name'       => $student->last_name,
                    'full_name'       => trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '')),
                    'phone'           => $student->phone,
                    'status'          => $student->status ?? 'active',
                    'credits'         => $credits,
                    'department_name' => $student->program?->department?->name
                        ?? $student->program?->name
                        ?? 'General',
                ];
            });

        return response()->json(['data' => $students]);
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
        } elseif ($data['audience'] === 'not_enrolled') {
            $query->whereDoesntHave('enrollments');
        } elseif (str_starts_with($data['audience'], 'dept:')) {
            $deptId = (int) substr($data['audience'], 5);
            $query->whereHas('program', fn ($q) => $q->where('department_id', $deptId));
        }

        $userIds = $query->pluck('user_id')->unique();
        $bodyCol = Schema::hasColumn('notifications', 'body_text') ? 'body_text' : 'message';

        foreach ($userIds as $userId) {
            $payload = [
                'user_id' => $userId,
                'title'   => 'University Announcement',
                $bodyCol  => $data['message'],
            ];

            if (Schema::hasColumn('notifications', 'status')) {
                $payload['status'] = 'sent';
            }
            if (Schema::hasColumn('notifications', 'is_read')) {
                $payload['is_read'] = false;
            }

            Notification::create($payload);
        }

        return response()->json([
            'message' => 'ផ្ញើសេចក្តីជូនដំណឹងជោគជ័យ',
            'sent_to' => $userIds->count(),
        ], 201);
    }

    // ---- 9. Users (Accounts, Roles & Credit Limits) ----
    public function users(Request $request)
    {
        $this->checkAdmin($request);

        $users = User::select('user_id', 'user_name', 'email', 'user_role', 'max_credit', 'created_at')
            ->orderBy('user_id')
            ->get();

        return response()->json(['data' => $users]);
    }

    public function storeUser(Request $request)
    {
        $this->checkAdmin($request);

        $data = $request->validate([
            'user_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:150|unique:users,email',
            'user_role'  => 'required|in:student,admin,instructor,applicant',
            'max_credit' => 'nullable|integer|min:0|max:36',
            'password'   => 'nullable|string|min:6',
        ]);

        $user = User::create([
            'user_name'     => $data['user_name'],
            'email'         => $data['email'],
            'user_role'     => $data['user_role'],
            'max_credit'    => $data['user_role'] === 'admin' ? 18 : ($data['max_credit'] ?? 18),
            'password_hash' => Hash::make($data['password'] ?? 'password123'),
        ]);

        return response()->json([
            'message' => 'បង្កើតគណនីអ្នកប្រើប្រាស់ជោគជ័យ',
            'data'    => $user,
        ], 201);
    }

    public function updateUser(Request $request, int $id)
    {
        $this->checkAdmin($request);

        $user = User::where('user_id', $id)->firstOrFail();

        $data = $request->validate([
            'user_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:150|unique:users,email,' . $id . ',user_id',
            'user_role'  => 'required|in:student,admin,instructor,applicant',
            'max_credit' => 'nullable|integer|min:0|max:36',
            'password'   => 'nullable|string|min:6',
        ]);

        $updatePayload = [
            'user_name'  => $data['user_name'],
            'email'      => $data['email'],
            'user_role'  => $data['user_role'],
            'max_credit' => $data['user_role'] === 'admin' ? 18 : ($data['max_credit'] ?? 18),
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

        $user = User::where('user_id', $id)->firstOrFail();

        if ((int) $request->user()->user_id === (int) $user->user_id) {
            return response()->json([
                'error' => 'មិនអាចលុបគណនីដែលកំពុងប្រើប្រាស់បានទេ',
            ], 422);
        }

        $user->delete();

        return response()->json(['message' => 'លុបគណនីអ្នកប្រើប្រាស់ជោគជ័យ']);
    }
}


