<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\GlassesPrescription;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class GlassesPrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من أن المريض موجود
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $data = GlassesPrescription::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $data->map(function ($item) {
                return [
                    'prescription_data' => array_merge(
                        ['id' => $item->id],
                        $item->prescription_data ?? []
                    ),
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                ];
            }),
        ]);
    }




    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'prescription_date' => 'nullable|date',

                'leftEye' => 'nullable|array',
                'leftEye.distance.sph' => 'nullable|integer',
                'leftEye.distance.cyl' => 'nullable|integer',
                'leftEye.distance.axis' => 'nullable|integer',
                'leftEye.distance.va' => 'nullable|integer',
                'leftEye.near.sph' => 'nullable|integer',
                'leftEye.near.cyl' => 'nullable|integer',
                'leftEye.near.axis' => 'nullable|integer',
                'leftEye.near.va' => 'nullable|integer',
                'leftEye.add' => 'nullable|string',

                'rightEye' => 'required|array',
                'rightEye.distance.sph' => 'nullable|integer',
                'rightEye.distance.cyl' => 'nullable|integer',
                'rightEye.distance.axis' => 'nullable|integer',
                'rightEye.distance.va' => 'nullable|integer',
                'rightEye.near.sph' => 'nullable|integer',
                'rightEye.near.cyl' => 'nullable|integer',
                'rightEye.near.axis' => 'nullable|integer',
                'rightEye.near.va' => 'nullable|integer',
                'rightEye.add' => 'nullable|string',

                'ipd' => 'nullable|integer',
                'npd' => 'nullable|integer',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }


        $prescription = GlassesPrescription::create([
            'clinic_id' => Auth::user()->clinic_id, // ✅ من الـ user
            'patient_id' => $request->patient_id,
            'prescription_date' => $request->prescription_date,
            'prescription_data' => [
                'leftEye' => $request->leftEye,
                'rightEye' => $request->rightEye,
                'ipd' => $request->ipd,
                'npd' => $request->npd,
            ],
        ]);

        return response()->json([
            'status' => true,
            'data' => $prescription->prescription_data,
        ]);
    }



    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $prescription = GlassesPrescription::where('clinic_id', $clinicId)->find($id);

        if (!$prescription) {
            return response()->json([
                'status' => false,
                'message' => 'Prescription not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $prescription->prescription_data,
        ]);
    }


    public function update(Request $request, $id)
    {
        $prescription = GlassesPrescription::find($id);

        if (!$prescription) {
            return response()->json([
                'status' => false,
                'message' => 'Prescription not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'prescription_date' => 'nullable|date',

                'leftEye' => 'required|array',
                'rightEye' => 'required|array',
                'ipd' => 'nullable|string',
                'npd' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $prescription->update([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'prescription_date' => $request->prescription_date,
            'prescription_data' => [
                'leftEye' => $request->leftEye,
                'rightEye' => $request->rightEye,
                'ipd' => $request->ipd,
                'npd' => $request->npd,
            ],
        ]);

        return response()->json([
            'status' => true,
            'data' => $prescription->prescription_data,
        ]);
    }

    public function destroy($id)
    {
        $prescription = GlassesPrescription::find($id);

        if (!$prescription) {
            return response()->json([
                'status' => false,
                'message' => 'Prescription not found.'
            ], 404);
        }

        $prescription->delete();

        return response()->json([
            'status' => true,
            'message' => 'Prescription deleted successfully.'
        ]);
    }
}
