<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class DoctorAppointmentController extends Controller
{
    public function index()
    {
        $doctor = auth()->user()->doctor;

        $appointments = Appointment::where('doctor_id', $doctor->id)
            ->orderBy('appointment_date')
            ->get();

        return response()->json($appointments);
    }

    public function approve(Appointment $appointment){
        $doctor = auth()->user()->doctor;

        if($appointment->doctor_id !== $doctor->id){
            return response()->json([
                'message' => 'Access denied'
            ],403);
        }

        if($appointment->status !== 'pending'){
            return response()->json([
                'message' => 'Invalid status transition'
            ],422);
        }

        $appointment->update([
            'status' => 'approved'
        ]);

        return response()->json([
            'message' => 'Appointment approved',
            'appointment' => $appointment
        ]);
    }

    public function reject(Appointment $appointment)
    {
        $doctor = auth()->user()->doctor;

        if ($appointment->doctor_id !== $doctor->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($appointment->status !== 'pending') {
            return response()->json(['message' => 'Invalid status transition'], 422);
        }

        $appointment->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Appointment rejected',
            'appointment' => $appointment
        ]);
    }


}
