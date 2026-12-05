<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::apiResource('students', StudentController::class)->names('api.students');
Route::apiResource('courses', CourseController::class)->middleware('auth:sanctum')->names('api.courses');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
