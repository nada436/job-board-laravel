<?php

use App\Http\Controllers\JobController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TechnologyController;
use App\Http\Controllers\ApplicationController;

Route::get('/jobs', [JobController::class, 'index']);
// GET http://localhost/api/jobs/search?keyword=Laravel
// GET http://localhost/api/jobs/search?location=New York&work_type=remote&experience_level=senior
// GET http://localhost/api/jobs/search?min_salary=50000&max_salary=100000
// GET http://localhost/api/jobs/search?category_id=1
// GET http://localhost/api/jobs/search?technology=PHP
Route::get('/jobs/search', [JobController::class, 'search']);
Route::get('/jobs/categories', [CategoryController::class, 'index']);
Route::get('/jobs_in_Category/{id}', [JobController::class, 'get_jobs_bycategory']);
Route::get('/jobs/{id}', [JobController::class, 'show']);

// AUTH API
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// PROTECTED ROUTES
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/employer/jobs', [JobController::class, 'employerJobs']);
    Route::post('/jobs', [JobController::class, 'store']);
    Route::delete('/logout', [AuthController::class, 'logout']);
    Route::patch('/jobs/{id}/status', [JobController::class, 'updateStatus']);

    Route::middleware('CheckJobOwner')->group(function () {
        Route::put('/jobs/{id}', [JobController::class, 'update']);
        Route::delete('/jobs/{id}', [JobController::class, 'destroy']);
        Route::post('/jobs/{id}/technology', [TechnologyController::class, 'addTechnology']);
        Route::delete('/jobs/{id}/technology/{techId}', [TechnologyController::class, 'removeTechnology']);
    });

    // Application Routes
    Route::post('/applications', [ApplicationController::class, 'store']);
    Route::get('/my-applications', [ApplicationController::class, 'myApplications']);
    Route::delete('/applications/{id}', [ApplicationController::class, 'withdraw']);

    Route::get('/jobs/{jobId}/applications', [ApplicationController::class, 'jobApplications']);
    Route::patch('/applications/{id}/status', [ApplicationController::class, 'updateStatus']);
});