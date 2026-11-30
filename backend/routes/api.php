<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminManagementController;

// ១. Authentication (Public)
Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);
Route::post('/auth/login', [UserController::class, 'login']);

// ២. Public Endpoints (Dropdowns & ដាក់ពាក្យស្នើសុំ)
Route::get('/departments', [CatalogController::class, 'departments']);
Route::get('/programs', [CatalogController::class, 'programs']);
Route::get('/site-settings', [AdminManagementController::class, 'getSiteSettings']);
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


    // Public: ទាញឈ្មោះ និង Logo សាកលវិទ្យាល័យ


// ដាក់បន្ថែមចូលក្នុង Route::middleware('auth:sanctum')->group(function () { ... });
Route::post('/departments', [AdminManagementController::class, 'storeDepartment']);
Route::delete('/departments/{id}', [AdminManagementController::class, 'destroyDepartment']);

Route::post('/programs', [AdminManagementController::class, 'storeProgram']);
Route::delete('/programs/{id}', [AdminManagementController::class, 'destroyProgram']);

Route::post('/semesters', [AdminManagementController::class, 'storeSemester']);
Route::delete('/semesters/{id}', [AdminManagementController::class, 'destroySemester']);

Route::get('/add-drop-periods', [AdminManagementController::class, 'addDropPeriods']);
Route::post('/add-drop-periods', [AdminManagementController::class, 'storeAddDropPeriod']);
Route::delete('/add-drop-periods/{id}', [AdminManagementController::class, 'destroyAddDropPeriod']);

Route::get('/instructors', [AdminManagementController::class, 'instructors']);
Route::post('/instructors', [AdminManagementController::class, 'storeInstructor']);
Route::delete('/instructors/{id}', [AdminManagementController::class, 'destroyInstructor']);

Route::get('/classrooms', [AdminManagementController::class, 'classrooms']);
Route::post('/classrooms', [AdminManagementController::class, 'storeClassroom']);
Route::delete('/classrooms/{id}', [AdminManagementController::class, 'destroyClassroom']);

Route::get('/course-schedules', [AdminManagementController::class, 'schedules']);
Route::post('/course-schedules', [AdminManagementController::class, 'storeSchedule']);
Route::delete('/course-schedules/{id}', [AdminManagementController::class, 'destroySchedule']);

Route::put('/site-settings', [AdminManagementController::class, 'saveSiteSettings']);
});