<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminDoctorController extends Controller
{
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
