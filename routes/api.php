<?php

use App\Http\Controllers\Api\AdminDoctorController;
use App\Http\Controllers\Api\DoctorAvailabilityController;
use App\Http\Controllers\Api\PatientDoctorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\DoctorAppointmentController;

//Route::get('/user', function (Request $request) {
//    return $request->user();
//})->middleware('auth:sanctum');


Route::get('/test', function (){
    return response()->json([
        'status' => 'ok',
        'message' => 'Hospital management api is running'
    ]);
});

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/auth/logout', [AuthController::class, 'logout']);

Route::middleware('auth:sanctum')->group(function (){

   //Admin only
   Route::middleware('role:admin')->group(function (){
       Route::get('/admin/test', fn () =>
       response()->json(['message' => 'Admin access granted'])
       );

       Route::post('/doctors', [AdminDoctorController::class, 'store']);
       Route::put('/doctors/{doctor}', [AdminDoctorController::class, 'update']);
       Route::delete('/doctors/{doctor}', [AdminDoctorController::class, 'destroy']);
       Route::patch('/doctors/{doctor}/toggle-status', [AdminDoctorController::class, 'toggleStatus']);
       Route::post('/doctors/{doctor}/specializations', [AdminDoctorController::class, 'assignSpecializations']);
       Route::post(
           '/doctors/{doctor}/availabilities',
           [DoctorAvailabilityController::class, 'store']
       );
   });

    //Doctor only
    Route::middleware('role:doctor')->group(function (){
        Route::get('/doctor/test', fn () =>
        response()->json(['message' => 'Doctor access granted'])
        );

        Route::get('/doctor/appointments', [DoctorAppointmentController::class, 'index']);
        Route::patch('/appointments/{appointment}/approve', [DoctorAppointmentController::class, 'approve']);
        Route::patch('/appointments/{appointment}/reject', [DoctorAppointmentController::class, 'reject']);
    });

    //Patient only
    Route::middleware('role:patient')->group(function (){
        Route::get('/patient/test', fn () =>
        response()->json(['message' => 'Patient access granted'])
        );

        Route::post('/appointments', [AppointmentController::class,'store']);
        Route::get('/appointments', [AppointmentController::class,'index']);
        Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class,'cancel']);
        Route::get('/doctors', [PatientDoctorController::class, 'index']);

    });
});

