<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;

class PatientDoctorController extends Controller
{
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
