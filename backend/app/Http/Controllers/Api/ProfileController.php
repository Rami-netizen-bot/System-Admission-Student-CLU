<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * GET /api/profile
     * Load user, student profile, and notification preferences.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $student = $user->student; // Assumes hasOne(Student::class, 'user_id', 'user_id')
        $notifications = NotificationSetting::firstOrCreate(
            ['user_id' => $user->user_id],
            ['app' => true, 'email' => true, 'sms' => true]
        );

        return response()->json([
            'user_id'   => $user->user_id,
            'full_name' => $student
                ? trim("{$student->first_name} {$student->last_name}")
                : $user->user_name,
            'email'     => $user->email,
            'phone'     => $student?->phone ?? $student?->guardian_phone ?? '',
            'address'   => $student?->address ?? '',
            'photo_url' => $student?->photo_url ?? null,
            'notifications' => [
                'app'   => (bool) $notifications->app,
                'email' => (bool) $notifications->email,
                'sms'   => (bool) $notifications->sms,
            ],
        ]);
    }

    /**
     * POST /api/profile/details (supports multipart/form-data for photo upload)
     * Update personal details & profile avatar.
     */
    public function updateDetails(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email'     => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'phone'     => 'nullable|string|max:30',
            'address'   => 'nullable|string|max:255',
            'photo'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        return DB::transaction(function () use ($request, $user, $validated) {
            $user->update([
                'user_name' => $validated['full_name'],
                'email'     => $validated['email'],
            ]);

            if ($user->student) {
                $nameParts = explode(' ', trim($validated['full_name']), 2);
                $studentData = [
                    'first_name'     => $nameParts[0],
                    'last_name'      => $nameParts[1] ?? '',
                    'address'        => $validated['address'] ?? $user->student->address,
                    'guardian_phone' => $validated['phone'] ?? $user->student->guardian_phone,
                ];

                if ($request->hasFile('photo')) {
                    // Delete old photo if stored locally
                    if ($user->student->photo_url) {
                        $oldPath = str_replace('/storage/', '', $user->student->photo_url);
                        Storage::disk('public')->delete($oldPath);
                    }
                    $path = $request->file('photo')->store("students/{$user->student->id}", 'public');
                    $studentData['photo_url'] = '/storage/' . $path;
                }

                $user->student->update($studentData);
            }

            return response()->json([
                'message' => 'Personal details updated successfully.',
            ]);
        });
    }

    /**
     * PUT /api/profile/password
     * Update password using your `password_hash` column.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password_hash)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
            ], 422);
        }

        $user->update([
            'password_hash' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * PATCH /api/profile/notifications
     * Save notification preferences to `notification_settings`.
     */
    public function updateNotifications(Request $request)
    {
        $validated = $request->validate([
            'app'   => 'required|boolean',
            'email' => 'required|boolean',
            'sms'   => 'required|boolean',
        ]);

        $settings = NotificationSetting::updateOrCreate(
            ['user_id' => $request->user()->user_id],
            $validated
        );

        return response()->json([
            'message' => 'Notification preferences saved.',
            'data'    => $settings,
        ]);
    }
}