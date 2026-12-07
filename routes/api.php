<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SpecialtyController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

Route::get('/specialties', [SpecialtyController::class, 'index']);
Route::get('/doctors', [DoctorController::class, 'index']);

Route::middleware('auth:api')->group(function () {
    Route::post('/patients', [PatientController::class, 'store'])->middleware('permission:patients.create');
    Route::post('/patients/{user}/unrestrict', [PatientController::class, 'unrestrict'])->middleware('permission:patients.unrestrict');

    Route::get('/doctors/{doctor}/available-times', [AppointmentController::class, 'available'])
        ->middleware('permission:appointments.view-available-times');

    Route::get('/appointments', [AppointmentController::class, 'index'])->middleware('permission:appointments.view-all');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->middleware('permission:appointments.view-details');

    Route::post('/appointments', [AppointmentController::class, 'store'])
        ->middleware('permission:appointments.book');

    Route::get('/my-appointments', [AppointmentController::class, 'myAppointments'])
        ->middleware('permission:appointments.view-own');

    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->middleware('permission:appointments.cancel');

    Route::get('/doctor/schedule', [AppointmentController::class, 'doctorSchedule'])
        ->middleware('permission:appointments.view-doctor-schedule');

    Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn'])
        ->middleware('permission:appointments.check-in');

    Route::post('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])
        ->middleware('permission:appointments.mark-no-show');

    Route::get('/appointments/{appointment}/medical-record', [MedicalRecordController::class, 'show'])
        ->middleware('permission:medical-records.view');

    Route::put('/appointments/{appointment}/medical-record', [MedicalRecordController::class, 'storeOrUpdate'])
        ->middleware('permission:medical-records.manage');

    Route::middleware('permission:specialties.manage')->group(function () {
        Route::post('/specialties', [SpecialtyController::class, 'store']);
        Route::put('/specialties/{specialty}', [SpecialtyController::class, 'update']);
        Route::delete('/specialties/{specialty}', [SpecialtyController::class, 'destroy']);
    });

    Route::middleware('permission:doctors.manage')->group(function () {
        Route::post('/doctors', [DoctorController::class, 'store']);
        Route::put('/doctors/{doctor}', [DoctorController::class, 'update']);
        Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy']);
        Route::put('/doctors/{doctor}/schedule', [DoctorController::class, 'setSchedule']);
    });

    Route::prefix('admin')->middleware('permission:roles.view')->group(function () {
        Route::get('/roles', [RoleController::class, 'roles']);
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::post('/roles', [RoleController::class, 'storeRole'])->middleware('permission:roles.create');
        Route::put('/roles/{role}', [RoleController::class, 'updateRole'])->middleware('permission:roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'deleteRole'])->middleware('permission:roles.delete');
        Route::post('/roles/{role}/permissions', [RoleController::class, 'givePermission'])->middleware('permission:roles.assign-permissions');
        Route::delete('/roles/{role}/permissions', [RoleController::class, 'revokePermission'])->middleware('permission:roles.assign-permissions');
        Route::post('/users/{user}/roles', [RoleController::class, 'assignRole'])->middleware('permission:users.assign-roles');
    });
});
