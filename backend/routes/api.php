<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// ១. Authentication (Public)
Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);
Route::post('/auth/login', [UserController::class, 'login']);

// ២. Public Endpoints (Dropdowns & ដាក់ពាក្យស្នើសុំ)
Route::get('/departments', [CatalogController::class, 'departments']);
Route::get('/programs', [CatalogController::class, 'programs']);
Route::post('/applications', [ApplicationController::class, 'store']);

// ៣. Protected Routes (ត្រូវការ Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [UserController::class, 'me']);
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/auth/me', [UserController::class, 'me']);
    Route::post('/auth/logout', [UserController::class, 'logout']);

    // ឆមាស និងមុខវិជ្ជា
    Route::get('/semesters', [CatalogController::class, 'semesters']);
    Route::get('/courses', [CatalogController::class, 'courses']);
    Route::post('/courses', [CatalogController::class, 'storeCourse']);
    Route::put('/courses/{id}', [CatalogController::class, 'updateCourse']);
    Route::delete('/courses/{id}', [CatalogController::class, 'destroyCourse']);

    // ពាក្យស្នើសុំ ឯកសារ និងប្រវត្តិ
    Route::get('/applications', [ApplicationController::class, 'index']);
    Route::get('/applications/{id}', [ApplicationController::class, 'show']);
    Route::put('/applications/{id}', [ApplicationController::class, 'update']);
    Route::patch('/applications/{id}/status', [ApplicationController::class, 'updateStatus']);
    Route::delete('/applications/{id}', [ApplicationController::class, 'destroy']);
    Route::post('/applications/{id}/documents', [ApplicationController::class, 'uploadDocument']);
    Route::patch('/documents/{id}/verify', [ApplicationController::class, 'verifyDocument']);
    Route::get('/applications/{id}/history', [ApplicationController::class, 'history']);

    // ការចុះឈ្មោះរៀនមុខវិជ្ជា
    Route::post('/enrollments', [EnrollmentController::class, 'enroll']);
    Route::delete('/enrollments/{id}', [EnrollmentController::class, 'drop']);
    Route::get('/students/{id}/enrollments', [EnrollmentController::class, 'studentEnrollments']);

    // ការជូនដំណឹង
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::put('/notification-settings', [NotificationController::class, 'updateSettings']);
});