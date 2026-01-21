<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\EyeVisionDiagnosis;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Resources\user\EyeVisionDiagnosisResource;

class EyeVisionDiagnosisController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من وجود رقم المريض
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $data = EyeVisionDiagnosis::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => EyeVisionDiagnosisResource::collection($data)
        ]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',

                'od' => 'required|array',
                'od.*' => 'required|array',
                'od.*.*' => 'required|integer',

                'os' => 'required|array',
                'os.*' => 'required|array',
                'os.*.*' => 'required|integer',

                'notes' => 'nullable|array',
                'notes.*' => 'nullable|string',

                'eom' => 'nullable|string',
                'coverUncover' => 'nullable|string',
                'tbut' => 'nullable|string',
                'diagnosis' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }


        $record = EyeVisionDiagnosis::create([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'vision_data' => [
                'od' => $request->od,
                'os' => $request->os,
                'notes' => $request->notes,
            ],
            'eom' => $request->eom,
            'coverUncover' => $request->coverUncover,
            'tbut' => $request->tbut,
            'diagnosis' => $request->diagnosis,
        ]);

        return response()->json([
            'status' => true,
            'data' => new EyeVisionDiagnosisResource($record)
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $record = EyeVisionDiagnosis::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new EyeVisionDiagnosisResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = EyeVisionDiagnosis::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'od' => 'required|array',
                'os' => 'required|array',
                'notes' => 'required|array',
                'eom' => 'nullable|string',
                'coverUncover' => 'nullable|string',
                'tbut' => 'nullable|string',
                'diagnosis' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'vision_data' => [
                'od' => $request->od,
                'os' => $request->os,
                'notes' => $request->notes,
            ],
            'eom' => $request->eom,
            'coverUncover' => $request->coverUncover,
            'tbut' => $request->tbut,
            'diagnosis' => $request->diagnosis,
        ]);

        return response()->json([
            'status' => true,
            'data' => new EyeVisionDiagnosisResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = EyeVisionDiagnosis::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Record deleted successfully.'
        ]);
    }
}
