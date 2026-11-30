<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\NotificationSetting;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $rows = Notification::where('user_id', $request->user()->user_id)->latest()->get();
        return response()->json(['data' => $rows]);
    }

    public function markRead(Request $request, int $id)
    {
        Notification::where('id', $id)
            ->where('user_id', $request->user()->user_id)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'បានសម្គាល់ថាអានរួច']);
    }

    public function updateSettings(Request $request)
    {
        $setting = NotificationSetting::updateOrCreate(
            ['user_id' => $request->user()->user_id],
            [
                'app'   => $request->boolean('app', true),
                'email' => $request->boolean('email', true),
                'sms'   => $request->boolean('sms', true),
            ]
        );

        return response()->json(['message' => 'បានរក្សាទុកការកំណត់ការជូនដំណឹង', 'data' => $setting]);
    }
}