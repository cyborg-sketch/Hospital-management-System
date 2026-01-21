<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DoctorAvailabilityController extends Controller
{

    #[OA\Post(
        path: '/doctors/{doctor}/availabilities',
        description: 'Defines a recurring time slot for a doctor based on the day of the week (1-7). Checks for overlaps and doctor activity status.',
        summary: 'Set weekly availability for a doctor',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['day_of_week', 'start_time', 'end_time'],
                properties: [
                    new OA\Property(property: 'day_of_week', description: '1 for Monday, 7 for Sunday', type: 'integer', maximum: 7, minimum: 1, example: 1),
                    new OA\Property(property: 'start_time', description: 'Format: HH:mm', type: 'string', format: 'time', example: '08:00'),
                    new OA\Property(property: 'end_time', description: 'Format: HH:mm (Must be after start_time)', type: 'string', format: 'time', example: '12:00')
                ]
            )
        ),
        tags: ['Admin - Doctor Availability'],
        parameters: [
            new OA\Parameter(
                name: 'doctor',
                description: 'The ID of the doctor',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Availability created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Doctor availability created'),
                        new OA\Property(property: 'data', type: 'object')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation Error or Logic Conflict',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Overlapping availability exists')
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Doctor not found'),
            new OA\Response(response: 401, description: 'Unauthenticated')
        ]
    )]
    public function store(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'day_of_week' => 'required|integer|between:1,7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        if (! $doctor->is_active) {
            return response()->json([
                'message' => 'This doctor is inactive'
            ], 422);
        }

        $exists = $doctor->availabilities()
            ->where('day_of_week', $data['day_of_week'])
            ->where(function ($q) use ($data) {
                $q->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            })
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Overlapping availability exists'
            ], 422);
        }

        $availability = $doctor->availabilities()->create($data);

        return response()->json([
            'message' => 'Doctor availability created',
            'data' => $availability
        ], 201);
    }}
