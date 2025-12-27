<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorScheduleController;
use App\Http\Controllers\PatientController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register/patient', [AuthController::class, 'registerPatient']);
    Route::post('register/doctor', [AuthController::class, 'registerDoctor']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Patients Routes
    Route::prefix('patients')->group(function () {
        // List patients: Admin only
        Route::get('/', [PatientController::class, 'index'])->middleware('role:admin');

        // Get Detail: Admin or Self (Logic handled in Controller)
        Route::get('/{id}', [PatientController::class, 'show']);

        // Update: Admin or Self (Logic handled in Controller)
        Route::put('/{id}', [PatientController::class, 'update']);
    });
});

// Doctors Routes (Public for List/Show, Auth for Update/Schedules)
Route::prefix('doctors')->group(function () {
    Route::get('/', [DoctorController::class, 'index']);
    Route::get('/{id}', [DoctorController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::put('/{id}', [DoctorController::class, 'update']); // Logic inside controller to allow Admin or Self

        // Schedules Management
        Route::prefix('{id}/schedules')->group(function () {
            Route::get('/', [DoctorScheduleController::class, 'index'])->withoutMiddleware('auth:sanctum'); // Public read
            Route::post('/', [DoctorScheduleController::class, 'store']);
            Route::put('/{schedule_id}', [DoctorScheduleController::class, 'update']);
            Route::delete('/{schedule_id}', [DoctorScheduleController::class, 'destroy']);
        });
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Appointment Routes
    Route::prefix('appointments')->group(function () {
        Route::post('/', [AppointmentController::class, 'store']);
        Route::get('/', [AppointmentController::class, 'index']); // Admin filter by date
        Route::get('/{id}', [AppointmentController::class, 'show']);

        Route::put('/{id}/confirm', [AppointmentController::class, 'confirm']);
        Route::put('/{id}/complete', [AppointmentController::class, 'complete']);
        Route::delete('/{id}', [AppointmentController::class, 'cancel']);
    });

    // Nested Appointment Routes for Patients/Doctors
    Route::get('/patients/{id}/appointments', [AppointmentController::class, 'getForPatient']);
    Route::get('/doctors/{id}/appointments', [AppointmentController::class, 'getForDoctor']);
});
