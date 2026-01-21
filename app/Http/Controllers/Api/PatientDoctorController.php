<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;


class PatientDoctorController extends Controller
{
    #[OA\Get(
        path: '/doctors',
        summary: 'Get all doctors',
        security: [['bearerAuth' => []]],
        tags: ['Doctors'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            )
        ]
    )]
    public function index()
    {
        $doctors = Doctor::query()
            ->where('is_active', true)
            ->whereHas('availabilities')
            ->with([
                'user:id,name',
                'specializations:id,name',
                'availabilities:id,doctor_id,day_of_week,start_time,end_time'
            ])
            ->paginate(10);

        return response()->json($doctors);
    }

}
