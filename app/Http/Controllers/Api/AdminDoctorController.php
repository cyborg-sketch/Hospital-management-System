<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;


class AdminDoctorController extends Controller
{
    #[OA\Post(
        path: '/doctors',
        summary: 'Create a new doctor',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Dr. Smith'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'smith@clinic.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123')
                ]
            )
        ),
        tags: ['Admin - Doctors'],
        responses: [
            new OA\Response(response: 201, description: 'Doctor created successfully'),
            new OA\Response(response: 422, description: 'Validation error')
        ]
    )]
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        return response()->json($doctor, 201);
    }

    #[OA\Patch(
        path: '/doctors/{doctor}/toggle-status',
        summary: 'Toggle doctor active status',
        security: [['bearerAuth' => []]],
        tags: ['Admin - Doctors'],
        parameters: [
            new OA\Parameter(name: 'doctor', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Status updated')
        ]
    )]
    public function toggleStatus(Doctor $doctor)
    {
        $doctor->update([
            'is_active' => ! $doctor->is_active
        ]);

        return response()->json([
            'message' => 'Doctor status updated',
            'is_active' => $doctor->is_active
        ]);
    }

    #[OA\Post(
        path: '/doctors/{doctor}/specializations',
        summary: 'Assign specializations to a doctor',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'specialization_ids',
                        type: 'array',
                        items: new OA\Items(type: 'integer'),
                        example: [1, 2, 5]
                    )
                ]
            )
        ),
        tags: ['Admin - Doctors'],
        parameters: [
            new OA\Parameter(name: 'doctor', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Specializations assigned'),
            new OA\Response(response: 404, description: 'Doctor not found')
        ]
    )]
    public function assignSpecializations(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'specialization_ids' => 'required|array|min:1',
            'specialization_ids.*' => 'integer|exists:specializations,id',
        ]);

        $doctor->specializations()->sync($data['specialization_ids']);

        return response()->json([
            'message' => 'Specializations assigned successfully',
            'doctor' => $doctor->load('specializations')
        ]);
    }

    #[OA\Put(
        path: '/doctors/{doctor}',
        summary: 'Update doctor details',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'password', type: 'string', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean')
                ]
            )
        ),
        tags: ['Admin - Doctors'],
        parameters: [
            new OA\Parameter(name: 'doctor', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Doctor updated successfully'),
            new OA\Response(response: 404, description: 'Doctor not found')
        ]
    )]
    public function update(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string',
            'email' => 'sometimes|required|email|unique:users,email,' . $doctor->user_id,
            'password' => 'nullable|min:6',
            'is_active' => 'sometimes|boolean',
        ]);

        $user = $doctor->user;

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['email'])) {
            $user->email = $data['email'];
        }

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        if (isset($data['is_active'])) {
            $doctor->is_active = $data['is_active'];
            $doctor->save();
        }

        return response()->json([
            'message' => 'Doctor updated successfully',
            'doctor' => $doctor->load('user','specializations')
        ]);
    }

    #[OA\Delete(
        path: '/doctors/{doctor}',
        summary: 'Delete a doctor',
        security: [['bearerAuth' => []]],
        tags: ['Admin - Doctors'],
        parameters: [
            new OA\Parameter(name: 'doctor', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Doctor deleted'),
            new OA\Response(response: 422, description: 'Doctor has active appointments'),
            new OA\Response(response: 404, description: 'Doctor not found')
        ]
    )]
    public function destroy(Doctor $doctor)
    {
        if ($doctor->appointments()->whereIn('status',['pending','approved'])->exists()) {
            return response()->json([
                'message' => 'Doctor has active appointments'
            ], 422);
        }

        $doctor->user()->delete();

        return response()->json([
            'message' => 'Doctor deleted successfully'
        ]);
    }

}
