<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admission;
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

        [$user, $admission] = DB::transaction(function () use ($validated) {
            $user = User::create([
                'user_name'     => $validated['full_name'],
                'email'         => $validated['email'],
                'password_hash' => Hash::make($validated['password']),
                'user_role'     => 'applicant',
                'max_credit'    => 18,
            ]);

            $admission = Admission::create([
                'application_no' => 'ADM-' . date('Y') . '-' . strtoupper(Str::random(4)),
                'student_name'   => $validated['full_name'],
                'dob'            => $validated['dob'],
                'phone'          => $validated['phone'],
                'email'          => $validated['email'],
                'program'        => $validated['program'],
                'status'         => 'pending',
            ]);

            return [$user, $admission];
        });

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
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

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