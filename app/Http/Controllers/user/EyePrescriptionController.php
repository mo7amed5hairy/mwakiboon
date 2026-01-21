<?php

namespace App\Http\Controllers\user;


use Illuminate\Http\Request;
use App\Models\user\NewGlass;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use App\Models\user\EyePrescription;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\EyePrescriptionResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class EyePrescriptionController extends Controller
{

    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من وجود patient_id فقط من body
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        // جلب البيانات حسب العيادة والمريض
        $data = EyePrescription::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => EyePrescriptionResource::collection($data),
        ]);
    }



    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',

                // validate each section like autoRef, oldGlassDistance, etc...
                'autoRef.od.sphere' => 'nullable|string',
                'autoRef.od.cylinder' => 'nullable|string',
                'autoRef.od.axis' => 'nullable|string',
                'autoRef.od.va' => 'nullable|string',
                'autoRef.od.ph' => 'nullable|string',

                'autoRef.os.sphere' => 'nullable|string',
                'autoRef.os.cylinder' => 'nullable|string',
                'autoRef.os.axis' => 'nullable|string',
                'autoRef.os.va' => 'nullable|string',
                'autoRef.os.ph' => 'nullable|string',

                'autoRef.ou' => 'nullable|string',

                // Repeat this for each section...
                'oldGlassDistance.od.sphere' => 'nullable|string',
                'oldGlassDistance.od.cylinder' => 'nullable|string',
                'oldGlassDistance.od.axis' => 'nullable|string',
                'oldGlassDistance.od.va' => 'nullable|string',
                'oldGlassDistance.od.ph' => 'nullable|string',

                'oldGlassDistance.os.sphere' => 'nullable|string',
                'oldGlassDistance.os.cylinder' => 'nullable|string',
                'oldGlassDistance.os.axis' => 'nullable|string',
                'oldGlassDistance.os.va' => 'nullable|string',
                'oldGlassDistance.os.ph' => 'nullable|string',

                'oldGlassDistance.ou' => 'nullable|string',

                // ... باقي الأقسام: oldGlassNear, manifestRefraction, newGlasses, laserCorrection, add, cyclo
                // مثال:
                'oldGlassNear.od.sphere' => 'nullable|string',
                'oldGlassNear.od.cylinder' => 'nullable|string',
                'oldGlassNear.od.axis' => 'nullable|string',
                'oldGlassNear.od.va' => 'nullable|string',
                'oldGlassNear.od.ph' => 'nullable|string',
                'oldGlassNear.os.sphere' => 'nullable|string',
                'oldGlassNear.os.cylinder' => 'nullable|string',
                'oldGlassNear.os.axis' => 'nullable|string',
                'oldGlassNear.os.va' => 'nullable|string',
                'oldGlassNear.os.ph' => 'nullable|string',
                'oldGlassNear.ou' => 'nullable|string',

                // vasc
                'vasc.od' => 'nullable|string',
                'vasc.os' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();

        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'Only doctors can add refraction reports.'
            ], 403);
        }

        $refractionData = collect($request->all())
            ->except(['patient_id'])
            ->toArray();

        $record = EyePrescription::create([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'refraction_data' => $refractionData,
        ]);

        return response()->json([
            'status' => true,
            'data' => new EyePrescriptionResource($record)
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = EyePrescription::with('doctor')
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new EyePrescriptionResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = EyePrescription::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();

        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'Only doctors can update refraction reports.'
            ], 403);
        }

        $refractionData = collect($request->all())
            ->except(['patient_id'])
            ->toArray();

        $record->update([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'refraction_data' => $refractionData,
        ]);

        return response()->json([
            'status' => true,
            'data' => new EyePrescriptionResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = EyePrescription::find($id);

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
