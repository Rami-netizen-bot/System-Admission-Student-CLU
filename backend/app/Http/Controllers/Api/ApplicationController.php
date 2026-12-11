<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\ApplicationDocument;
use App\Models\ApplicationHistory;
use App\Models\Notification;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
class ApplicationController extends Controller
{
    // POST /api/applications (Public - តាមទម្រង់ឯកសារ Week 5)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name'       => 'required|string|max:60',
            'last_name'        => 'required|string|max:60',
            'gender'           => 'required|in:Male,Female,male,female',
            'date_of_birth'    => 'required|date',
            'nationality'      => 'required|string|max:50',
            'id_number'        => 'required|string|max:30',
            'phone'            => 'required|string|max:30',
            'email'            => 'required|email|max:120',
            'province'         => 'nullable|string|max:100',
            'guardian_name'    => 'required|string|max:100',
            'guardian_phone'   => 'required|string|max:20',
            'high_school_name' => 'required|string|max:150',
            'graduation_year'  => 'required|string|max:10',
            'grade'            => 'required|string|size:1',
            'program_id'       => 'required|exists:programs,id',
            'shift'            => 'required|in:Morning,Afternoon,Evening,Weekend',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'  => 'Validation failed',
                'fields' => $validator->errors()->toArray(),
            ], 400);
        }

        if (Admission::where('id_number', $request->id_number)->exists()) {
            return response()->json(['error' => 'This ID number is already registered'], 409);
        }

        $program = Program::findOrFail($request->program_id);

        $admission = DB::transaction(function () use ($request, $program) {
            $admission = Admission::create([
                'application_no'  => 'CU' . date('Y') . random_int(10000, 99999),
                'student_name'    => trim($request->last_name . ' ' . $request->first_name),
                'gender'          => strtolower($request->gender),
                'dob'             => $request->date_of_birth,
                'nationality'     => $request->nationality,
                'id_number'       => $request->id_number,
                'phone'           => $request->phone,
                'email'           => $request->email,
                'province'        => $request->province,
                'guardian_name'   => $request->guardian_name,
                'guardian_phone'  => $request->guardian_phone,
                'high_school'     => $request->high_school_name,
                'graduation_year' => $request->graduation_year,
                'grade'           => strtoupper($request->grade),
                'program'         => $program->name,
                'program_id'      => $program->id,
                'shift'           => $request->shift,
                'status'          => 'pending',
            ]);

            ApplicationHistory::create([
                'admission_id' => $admission->id,
                'event'        => 'application_submitted',
                'actor_id'     => null,
            ]);

            return $admission;
        });

        return response()->json([
            'id'             => $admission->id,
            'application_no' => $admission->application_no,
            'status'         => 'submitted',
        ], 201);
    }

    // GET /api/applications (Admin)
    public function index(Request $request)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $query = Admission::with(['programDetail', 'decider:user_id,user_name,email'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        return response()->json(['data' => $query->paginate(15)]);
    }

    // GET /api/applications/{id}
    public function show(int $id)
    {
        $admission = Admission::with(['programDetail', 'documents', 'histories'])->find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }
        return response()->json(['data' => $admission]);
    }

    // PUT /api/applications/{id}
    public function update(Request $request, int $id)
    {
        $admission = Admission::find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }

        $admission->update($request->only([
            'student_name', 'phone', 'province', 'guardian_name',
            'guardian_phone', 'high_school', 'graduation_year', 'grade', 'shift',
        ]));

        return response()->json(['message' => 'កែសម្រួលពាក្យស្នើសុំជោគជ័យ', 'data' => $admission]);
    }

    // PATCH /api/applications/{id}/status (Admin)
    public function updateStatus(Request $request, int $id)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $request->validate([
            'status'  => 'required|in:pending,under_review,approved,rejected',
            'remarks' => 'nullable|string',
        ]);

        $admission = Admission::find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }

        $adminId = $request->user()->user_id;

        DB::transaction(function () use ($admission, $request, $adminId) {
            $admission->update([
                'status'     => $request->status,
                'remarks'    => $request->remarks ?? $admission->remarks,
                'decided_by' => $adminId,
                'decided_at' => now(),
            ]);

            ApplicationHistory::create([
                'admission_id' => $admission->id,
                'event'        => 'status_changed_to_' . $request->status,
                'actor_id'     => $adminId,
            ]);

            $user = User::where('email', $admission->email)->first();

            // បង្កើតទិន្នន័យនិស្សិតស្វ័យប្រវត្តិពេល Admin សម្រេច Approved
            if ($request->status === 'approved' && !Student::where('admission_id', $admission->id)->exists()) {
                $parts = explode(' ', trim($admission->student_name), 2);
                Student::create([
                    'user_id'        => $user?->user_id,
                    'admission_id'   => $admission->id,
                    'program_id'     => $admission->program_id,
                    'student_no'     => 'CLU' . date('y') . random_int(10000, 99999),
                    'first_name'     => $parts[1] ?? $parts[0],
                    'last_name'      => $parts[0],
                    'gender'         => $admission->gender ? ucfirst($admission->gender) : null,
                    'date_of_birth'  => $admission->dob,
                    'nationality'    => $admission->nationality ?? 'Cambodian',
                    'id_number'      => $admission->id_number,
                    'address'        => $admission->province,
                    'guardian_name'  => $admission->guardian_name,
                    'guardian_phone' => $admission->guardian_phone,
                    'status'         => 'active',
                    'max_credit'     => 18,
                ]);
            }

            if ($user) {
                Notification::create([
                    'user_id'   => $user->user_id,
                    'title'     => 'ស្ថានភាពពាក្យស្នើសុំត្រូវបានធ្វើបច្ចុប្បន្នភាព',
                    'body_text' => "ពាក្យស្នើសុំ ({$admission->application_no}) របស់អ្នកមានស្ថានភាព៖ {$request->status}",
                ]);
            }
        });

        return response()->json(['message' => 'ធ្វើបច្ចុប្បន្នភាពស្ថានភាពជោគជ័យ', 'data' => $admission->fresh()]);
    }

   // GET /api/my-application (Student / Applicant)
    public function myApplication(Request $request)
    {
        $admission = Admission::with(['programDetail', 'intake', 'documents', 'histories'])
            ->where('email', $request->user()->email)
            ->latest()
            ->first();

        return response()->json(['data' => $admission]);
    }

    // POST /api/applications/{id}/documents (Upload or Replace)
    public function uploadDocument(Request $request, int $id)
    {
        $request->validate([
            'doc_type' => 'required|in:national_id,certificate,transcript,photo',
            'file'     => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $admission = Admission::find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }

        // Remove old file if replacing an existing document type
        $existing = ApplicationDocument::where('admission_id', $id)
            ->where('doc_type', $request->doc_type)
            ->first();

        if ($existing) {
            $oldPath = str_replace('/storage/', '', $existing->file_url);
            Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('file')->store('admissions/documents', 'public');

        $doc = ApplicationDocument::updateOrCreate(
            [
                'admission_id' => $id,
                'doc_type'     => $request->doc_type,
            ],
            [
                'file_url' => '/storage/' . $path,
                'status'   => 'pending',
            ]
        );

        ApplicationHistory::create([
            'admission_id' => $id,
            'event'        => 'document_uploaded_' . $request->doc_type,
            'actor_id'     => $request->user()?->user_id,
        ]);

        return response()->json(['message' => 'Upload ឯកសារជោគជ័យ', 'data' => $doc], 201);
    }

    // POST /api/applications/{id}/submit (Student / Applicant)
    public function submit(Request $request, int $id)
    {
        $admission = Admission::with('documents')->find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }

        $uploadedTypes = $admission->documents->pluck('doc_type')->toArray();
        $required = ['national_id', 'certificate', 'photo'];

        if (count(array_diff($required, $uploadedTypes)) > 0) {
            return response()->json([
                'error' => 'សូម Upload ឯកសារចាំបាច់ទាំង ៣ មុនពេលដាក់ពាក្យ (Please upload all 3 required documents).',
            ], 422);
        }

        DB::transaction(function () use ($request, $admission) {
            $admission->update(['status' => 'under_review']);

            ApplicationHistory::create([
                'admission_id' => $admission->id,
                'event'        => 'application_submitted_for_review',
                'actor_id'     => $request->user()->user_id,
            ]);
        });

        return response()->json([
            'message' => 'ដាក់ពាក្យស្នើសុំជោគជ័យ',
            'data'    => $admission->fresh(['programDetail', 'intake', 'documents', 'histories']),
        ]);
    }

    // PATCH /api/documents/{id}/verify (Admin)
    public function verifyDocument(Request $request, int $id)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $doc = ApplicationDocument::find($id);
        if (!$doc) {
            return response()->json(['error' => 'រកមិនឃើញឯកសារទេ'], 404);
        }

        $doc->update([
            'status'      => $request->input('status', 'verified'),
            'verified_by' => $request->user()->user_id,
        ]);

        return response()->json(['message' => 'ផ្ទៀងផ្ទាត់ឯកសារជោគជ័យ', 'data' => $doc]);
    }

    // GET /api/applications/{id}/history (Admin)
    public function history(int $id)
    {
        $rows = ApplicationHistory::where('admission_id', $id)->latest()->get();
        return response()->json(['data' => $rows]);
    }

    // DELETE /api/applications/{id} (Admin)
    public function destroy(Request $request, int $id)
    {
        if ($request->user()->user_role !== 'admin') {
            return response()->json(['error' => 'សម្រាប់តែ Admin ប៉ុណ្ណោះ'], 403);
        }

        $admission = Admission::find($id);
        if (!$admission) {
            return response()->json(['error' => 'រកមិនឃើញពាក្យស្នើសុំទេ'], 404);
        }

        $admission->delete();
        return response()->json(['message' => 'លុបពាក្យស្នើសុំជោគជ័យ']);
    }

    







}