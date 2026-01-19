<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;

class DoctorAvailabilityController extends Controller
{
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
