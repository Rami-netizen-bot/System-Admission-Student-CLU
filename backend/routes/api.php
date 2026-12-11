


<?php

use App\Http\Controllers\Api\AdminManagementController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProfileController;
// 1. Authentication (Public)
Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);
Route::post('/auth/login', [UserController::class, 'login']);

// ២. Public Endpoints (Dropdowns & ដាក់ពាក្យស្នើសុំ)
Route::get('/departments', [CatalogController::class, 'departments']);
Route::get('/programs', [CatalogController::class, 'programs']);
Route::get('/site-settings', [AdminManagementController::class, 'getSiteSettings']);
Route::post('/applications', [ApplicationController::class, 'store']);

// 3. Protected Routes ( Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [UserController::class, 'me']);
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/auth/me', [UserController::class, 'me']);
    Route::post('/auth/logout', [UserController::class, 'logout']);

    // semester and subject 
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
    Route::get('/my-application', [ApplicationController::class, 'myApplication']);
    Route::post('/applications/{id}/submit', [ApplicationController::class, 'submit']);
    Route::get('/applications/{id}/history', [ApplicationController::class, 'history']);

    // ការចុះឈ្មោះរៀនមុខវិជ្ជា
    Route::post('/enrollments', [EnrollmentController::class, 'enroll']);
    Route::delete('/enrollments/{id}', [EnrollmentController::class, 'drop']);
    Route::get('/students/{id}/enrollments', [EnrollmentController::class, 'studentEnrollments']);
    Route::get('/my-schedule', [EnrollmentController::class, 'mySchedule']);

    // ការជូនដំណឹង
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::put('/notification-settings', [NotificationController::class, 'updateSettings']);

    // និស្សិត និងសេចក្តីជូនដំណឹង (Admin Students & Announcements)
    Route::get('/students', [AdminManagementController::class, 'students']);
    Route::patch('/students/{id}/status', [AdminManagementController::class, 'updateStudentStatus']);
    Route::post('/announcements', [AdminManagementController::class, 'sendAnnouncement']);

    // គ្រប់គ្រងអ្នកប្រើប្រាស់ (Admin Users)
    Route::get('/users', [AdminManagementController::class, 'users']);
    Route::post('/users', [AdminManagementController::class, 'storeUser']);
    Route::put('/users/{id}', [AdminManagementController::class, 'updateUser']);
    Route::delete('/users/{id}', [AdminManagementController::class, 'destroyUser']);

    // ការគ្រប់គ្រងមហាវិទ្យាល័យ ជំនាញ ឆមាស សាស្ត្រាចារ្យ បន្ទប់រៀន និងការកំណត់
    Route::post('/departments', [AdminManagementController::class, 'storeDepartment']);
    Route::put('/departments/{id}', [AdminManagementController::class, 'updateDepartment']);
    Route::delete('/departments/{id}', [AdminManagementController::class, 'destroyDepartment']);

    Route::post('/programs', [AdminManagementController::class, 'storeProgram']);
    Route::put('/programs/{id}', [AdminManagementController::class, 'updateProgram']);
    Route::delete('/programs/{id}', [AdminManagementController::class, 'destroyProgram']);

    Route::post('/semesters', [AdminManagementController::class, 'storeSemester']);
    Route::put('/semesters/{id}', [AdminManagementController::class, 'updateSemester']);
    Route::delete('/semesters/{id}', [AdminManagementController::class, 'destroySemester']);

    Route::get('/add-drop-periods', [AdminManagementController::class, 'addDropPeriods']);
    Route::post('/add-drop-periods', [AdminManagementController::class, 'storeAddDropPeriod']);
    Route::put('/add-drop-periods/{id}', [AdminManagementController::class, 'updateAddDropPeriod']);
    Route::patch('/add-drop-periods/{id}/close', [AdminManagementController::class, 'closeAddDropPeriod']);
    Route::delete('/add-drop-periods/{id}', [AdminManagementController::class, 'destroyAddDropPeriod']);

    Route::get('/instructors', [AdminManagementController::class, 'instructors']);
    Route::post('/instructors', [AdminManagementController::class, 'storeInstructor']);
    Route::put('/instructors/{id}', [AdminManagementController::class, 'updateInstructor']);
    Route::delete('/instructors/{id}', [AdminManagementController::class, 'destroyInstructor']);

    Route::get('/classrooms', [AdminManagementController::class, 'classrooms']);
    Route::post('/classrooms', [AdminManagementController::class, 'storeClassroom']);
    Route::put('/classrooms/{id}', [AdminManagementController::class, 'updateClassroom']);
    Route::delete('/classrooms/{id}', [AdminManagementController::class, 'destroyClassroom']);

    Route::get('/course-schedules', [AdminManagementController::class, 'schedules']);
    Route::post('/course-schedules', [AdminManagementController::class, 'storeSchedule']);
    Route::put('/course-schedules/{id}', [AdminManagementController::class, 'updateSchedule']);
    Route::delete('/course-schedules/{id}', [AdminManagementController::class, 'destroySchedule']);

    Route::put('/site-settings', [AdminManagementController::class, 'saveSiteSettings']);

    // Inside Route::middleware('auth:sanctum')->group(function () { ... });
    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::post('/details', [ProfileController::class, 'updateDetails']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
        Route::patch('/notifications', [ProfileController::class, 'updateNotifications']);
    });
});
