<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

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
   });

    //Doctor only
    Route::middleware('role:doctor')->group(function (){
        Route::get('/doctor/test', fn () =>
        response()->json(['message' => 'Doctor access granted'])
        );
    });

    //Patient only
    Route::middleware('role:patient')->group(function (){
        Route::get('/patient/test', fn () =>
        response()->json(['message' => 'Patient access granted'])
        );
    });
});

