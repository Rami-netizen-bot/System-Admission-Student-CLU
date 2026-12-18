<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

// Serve uploaded files from storage/app/public inline (avoids Laravel 12's signed storage.local route)
Route::get('/files/{path}', function (string $path) {
    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
    if (!Storage::disk('public')->exists($clean)) {
        abort(404);
    }
    $fullPath = Storage::disk('public')->path($clean);
    return response()->file($fullPath, [
        'Content-Disposition' => 'inline',
        'Access-Control-Allow-Origin' => '*',
    ]);
})->where('path', '.*');
