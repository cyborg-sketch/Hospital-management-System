<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after:today',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
        ]);

        $doctor = Doctor::query()
            ->where('id', $data['doctor_id'])
            ->where('is_active',true)
            ->first();

        if(!$doctor){
            return response()->json([
                'message'=> 'Selected doctor is not available'
            ],400);
        }

        $overlap = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->where('appointment_date', $data['appointment_date'])
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                    ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']]);
            })
            ->exists();

        if($overlap){
            return response()->json([
                'message' => 'Time slot already booked'
            ],409);
        }

        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => auth()->user()->id,
            'appointment_date' => $data['appointment_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => 'pending',
        ]);

        return response()->json([$appointment], 201);
    }

    public function index()
    {
        $patient = auth()->user();

        $appointments = Appointment::query()
            ->where('patient_id', $patient->id)
            ->get();

        return response()->json($appointments);
    }

    public function cancel(Appointment $appointment)
    {
       $patient = auth()->user();

       if($appointment->patient_id !== $patient->id){
           return response()->json([
               'message' => 'Unauthorized access'
           ],403);
       }

       if($appointment->status === 'cancelled'){
           return response()->json([
               'message' => 'Already cancelled'
           ],422);
       }

        $appointmentDateTime = Carbon::parse(
            $appointment->appointment_date . ' ' . $appointment->start_time
        );


        if ($appointmentDateTime->isPast()) {
            return response()->json([
                'message' => 'Cannot cancel past appointments'
            ], 422);
        }

        $appointment->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Appointment cancelled',
            'appointment' => $appointment
        ]);
    }
}
