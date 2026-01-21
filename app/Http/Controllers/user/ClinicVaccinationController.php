<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\ClinicVaccination;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Resources\user\ClinicVaccinationResource;

class ClinicVaccinationController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $vaccinations = ClinicVaccination::with('clinic')
            ->where('clinic_id', $clinicId)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ClinicVaccinationResource::collection($vaccinations)
        ]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'vaccine_name' => 'required|string|max:255',
                'scheduled_age' => 'required|string|max:255',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }


        $data['clinic_id'] = Auth::user()->clinic_id;

        // Prevent redundancy
        $exists = ClinicVaccination::where('clinic_id', $data['clinic_id'])
            ->where('vaccine_name', $data['vaccine_name'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'This vaccine already exists for the clinic.'
            ], 409);
        }

        $vaccination = ClinicVaccination::create($data);

        return response()->json([
            'status' => true,
            'data' => new ClinicVaccinationResource($vaccination)
        ]);
    }

    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'vaccine_name'  => 'required|string|max:255',
                'scheduled_age' => 'required|string|max:100',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $data['clinic_id'] = Auth::user()->clinic_id;


        $vaccine = ClinicVaccination::find($id);

        if (!$vaccine) {
            return response()->json([
                'status' => false,
                'message' => 'Vaccine not found.'
            ], 404);
        }



        $vaccine->update($data);

        return response()->json([
            'status' => true,
            'data' => new ClinicVaccinationResource($vaccine)
        ]);
    }


    public function show($id)
    {
        $record = ClinicVaccination::with('clinic')->find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Vaccination record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new ClinicVaccinationResource($record)
        ]);
    }


    public function destroy($id)
    {
        $record = ClinicVaccination::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Vaccination record not found.'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Vaccination deleted successfully.'
        ]);
    }
}
