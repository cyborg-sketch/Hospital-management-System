<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use OpenApi\Attributes as OA;

class DoctorAppointmentController extends Controller
{
    #[OA\Get(
        path: '/doctor/appointments',
        summary: 'Get all appointments for the logged-in doctor',
        security: [['bearerAuth' => []]],
        tags: ['Doctor - Operations'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of doctor appointments',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object'))
            ),
            new OA\Response(response: 401, description: 'Unauthenticated')
        ]
    )]
    public function index()
    {
        $doctor = auth()->user()->doctor;

        $appointments = Appointment::where('doctor_id', $doctor->id)
            ->orderBy('appointment_date')
            ->get();

        return response()->json($appointments);
    }

    #[OA\Patch(
        path: '/appointments/{appointment}/approve',
        summary: 'Approve a pending appointment',
        security: [['bearerAuth' => []]],
        tags: ['Doctor - Operations'],
        parameters: [
            new OA\Parameter(
                name: 'appointment',
                description: 'The ID of the appointment',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Appointment approved successfully'),
            new OA\Response(response: 403, description: 'Access denied (not your appointment)'),
            new OA\Response(response: 422, description: 'Invalid status transition (appointment not pending)')
        ]
    )]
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

    #[OA\Patch(
        path: '/appointments/{appointment}/reject',
        summary: 'Reject/Cancel a pending appointment',
        security: [['bearerAuth' => []]],
        tags: ['Doctor - Operations'],
        parameters: [
            new OA\Parameter(
                name: 'appointment',
                description: 'The ID of the appointment',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Appointment rejected successfully'),
            new OA\Response(response: 403, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Invalid status transition')
        ]
    )]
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
