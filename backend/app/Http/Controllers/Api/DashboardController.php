<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function getSummary()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'total_records' => 0,
                'pending_requests' => 0,
                'approved_requests' => 0,
            ]
        ], 200);
    }
}
