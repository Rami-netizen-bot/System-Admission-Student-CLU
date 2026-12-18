<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Admission;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
   public function register(Request $request)
{
    $validated = $request->validate([
        'full_name' => 'required|string|max:255',
        'dob'       => 'required|date|before:today',
        'email'     => 'required|email|max:255|unique:users,email',
        'phone'     => 'required|string|max:30',
        'program'   => 'required|string|max:255',
        'password'  => 'required|string|min:8|confirmed',
        'terms'     => 'accepted',
    ], [
        'terms.accepted' => 'You must agree to the admission terms and privacy policy.',
    ]);

    // Check 35-student capacity limit per program (counting ONLY admin-approved students)
    $maxStudents = 35;
    $programModel = Program::where('name', $validated['program'])->first();
    $currentCount = Admission::where('status', 'approved')
        ->where(function ($q) use ($programModel, $validated) {
            if ($programModel) {
                $q->where('program_id', $programModel->id)
                    ->orWhere('program', $validated['program']);
            } else {
                $q->where('program', $validated['program']);
            }
        })
        ->count();

    if ($currentCount >= $maxStudents) {
        $availablePrograms = Program::where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(function ($p) use ($maxStudents) {
                $cnt = Admission::where('status', 'approved')
                    ->where(fn ($q) => $q->where('program_id', $p->id)->orWhere('program', $p->name))
                    ->count();
                return [
                    'id'               => $p->id,
                    'name'             => $p->name,
                    'registered_count' => $cnt,
                    'max_students'     => $maxStudents,
                    'remaining_seats'  => max(0, $maxStudents - $cnt),
                ];
            })
            ->filter(fn ($p) => $p['remaining_seats'] > 0)
            ->values();

        return response()->json([
            'message'            => 'ជំនាញដែលអ្នកបានជ្រើសរើសបានពេញហើយ។ សូមមេត្តាជ្រើសរើសជំនាញផ្សេង',
            'error_en'           => 'The program you selected is full (35/35). Please choose another available program.',
            'is_program_full'    => true,
            'available_programs' => $availablePrograms,
        ], 422);
    }

    $result = DB::transaction(function () use ($validated, $programModel) {
        $user = User::create([
            'user_name'     => $validated['full_name'],
            'email'         => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'user_role'     => 'applicant',
            'max_credit'    => 18,
        ]);

        $admission = Admission::create([
            'application_no' => 'CU' . date('Y') . random_int(10000, 99999),
            'student_name'   => $validated['full_name'],
            'dob'            => $validated['dob'],
            'email'          => $validated['email'],
            'phone'          => $validated['phone'],
            'program'        => $validated['program'],
            'program_id'     => $programModel?->id,
            'status'         => 'pending',
        ]);

        return [$user, $admission];
    });

    [$user, $admission] = $result;
    $token = $user->createToken('clu-admission-token')->plainTextToken;

    return response()->json([
        'status'    => 'success',
        'message'   => 'Applicant account created successfully.',
        'token'     => $token,
        'user'      => $user,
        'admission' => $admission,
    ], 201);
}
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'portal_role' => 'nullable|in:student,admin',
        ]);

        $portalRole = $validated['portal_role'] ?? null;
        $admin = Admin::where('email', $validated['email'])->first();
        $user  = User::where('email', $validated['email'])->first();

        // 1. Admin Portal Login -> authenticate strictly against `admins` table
        if ($portalRole === 'admin') {
            if (! $admin && $user) {
                return response()->json([
                    'message' => 'គណនីនេះជាអ្នកប្រើប្រាស់ធម្មតា (តារាង users) មិនអាចចូលផ្នែក Admin បានទេ។ សូមជ្រើសរើស "និស្សិត / បេក្ខជន" ដើម្បីចូលប្រព័ន្ធ។',
                ], 403);
            }
            if (! $admin || ! Hash::check($validated['password'], $admin->password_hash)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials do not match our records.'],
                ]);
            }
            if (! $request->boolean('remember')) {
                $admin->tokens()->delete();
            }
            $token = $admin->createToken('clu-admin-token')->plainTextToken;

            return response()->json([
                'status'  => 'success',
                'message' => 'Admin signed in successfully.',
                'token'   => $token,
                'user'    => $admin,
            ], 200);
        }

        // 2. Normal User Portal Login -> authenticate strictly against `users` table
        if ($portalRole === 'student') {
            if (! $user && $admin) {
                return response()->json([
                    'message' => 'គណនីនេះជាអ្នកគ្រប់គ្រង (តារាង admins) មិនអាចចូលផ្នែកអ្នកប្រើប្រាស់ធម្មតាបានទេ។ សូមជ្រើសរើស "អ្នកគ្រប់គ្រង" ដើម្បីចូលប្រព័ន្ធ។',
                ], 403);
            }
            if (! $user || ! Hash::check($validated['password'], $user->password_hash)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials do not match our records.'],
                ]);
            }
            if (! $request->boolean('remember')) {
                $user->tokens()->delete();
            }
            $token = $user->createToken('clu-admission-token')->plainTextToken;

            return response()->json([
                'status'  => 'success',
                'message' => 'Signed in successfully.',
                'token'   => $token,
                'user'    => $user,
            ], 200);
        }

        // 3. Fallback when portal_role is omitted: check admins table first, then users table
        $account = $admin ?? $user;
        if (! $account || ! Hash::check($validated['password'], $account->password_hash)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        if (! $request->boolean('remember')) {
            $account->tokens()->delete();
        }

        $tokenName = $account instanceof Admin ? 'clu-admin-token' : 'clu-admission-token';
        $token = $account->createToken($tokenName)->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'Signed in successfully.',
            'token'   => $token,
            'user'    => $account,
        ], 200);
    }

    public function me(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'user'   => $request->user(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out successfully.',
        ]);
    }
}