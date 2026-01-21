<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AppointmentController extends Controller
{
    #[OA\Post(
        path: '/appointments',
        summary: 'Book a new appointment',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['doctor_id', 'appointment_date', 'start_time', 'end_time'],
                properties: [
                    new OA\Property(property: 'doctor_id', type: 'integer', example: 1),
                    new OA\Property(property: 'appointment_date', type: 'string', format: 'date', example: '2026-05-20'),
                    new OA\Property(property: 'start_time', type: 'string', format: 'time', example: '09:00'),
                    new OA\Property(property: 'end_time', type: 'string', format: 'time', example: '10:00'),
                ]
            )
        ),
        tags: ['Appointments'],
        responses: [
            new OA\Response(response: 201, description: 'Appointment created successfully'),
            new OA\Response(response: 400, description: 'Doctor not available'),
            new OA\Response(response: 409, description: 'Time slot already booked'),
            new OA\Response(response: 422, description: 'Validation error')
        ]
    )]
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

    #[OA\Get(
        path: '/appointments',
        summary: 'Get current user appointments',
        security: [['bearerAuth' => []]],
        tags: ['Appointments'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of user appointments',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object'))
            )
        ]
    )]
    public function index()
    {
        $patient = auth()->user();

        $appointments = Appointment::query()
            ->where('patient_id', $patient->id)
            ->get();

        return response()->json($appointments);
    }

    #[OA\Patch(
        path: '/appointments/{appointment}/cancel',
        summary: 'Cancel an appointment',
        security: [['bearerAuth' => []]],
        tags: ['Appointments'],
        parameters: [
            new OA\Parameter(
                name: 'appointment',
                description: 'ID of the appointment to cancel',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Appointment cancelled successfully'),
            new OA\Response(response: 403, description: 'Unauthorized access (not your appointment)'),
            new OA\Response(response: 422, description: 'Cannot cancel past or already cancelled appointments')
        ]
    )]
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
