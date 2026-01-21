<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\ToothImplant;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\ToothImplantResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class ToothImplantController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من صحة patient_id
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'رقم المريض غير صحيح أو غير موجود.',
                'errors' => $e->errors(),
            ], 422));
        }

        // جلب البيانات الخاصة بالعيادة والمريض
        $records = ToothImplant::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ToothImplantResource::collection($records),
        ]);
    }


    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = ToothImplant::where('clinic_id', $clinicId)
            ->with('doctor')
            ->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found for this clinic.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new ToothImplantResource($record),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'type_brand' => 'nullable|integer',
                'cement_options' => 'required|string',
                'diameter_options' => 'required|string',
                'length_options' => 'required|string',
                'prosthesis_options' => 'required|string',
                'abutment' => 'nullable|integer',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();

        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'Doctor not authorized.',
            ], 403);
        }

        $record = ToothImplant::create([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'doctor_id' => $doctor->id,
            'type_brand' => $request->type_brand,
            'cement_options' => $request->cement_options,
            'diameter_options' => $request->diameter_options,
            'length_options' => $request->length_options,
            'prosthesis_options' => $request->prosthesis_options,
            'abutment' => $request->abutment,
        ]);

        return response()->json([
            'status' => true,
            'data' => new ToothImplantResource($record),
        ]);
    }

    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = ToothImplant::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.',
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'sometimes|exists:patients,id',
                'type_brand' => 'nullable|integer',
                'cement_options' => 'sometimes|string',
                'diameter_options' => 'sometimes|string',
                'length_options' => 'sometimes|string',
                'prosthesis_options' => 'sometimes|string',
                'abutment' => 'nullable|integer',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Record updated successfully.',
            'data' => new ToothImplantResource($record),
        ]);
    }


    public function destroy($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = ToothImplant::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.',
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Record deleted successfully.',
        ]);
    }
}
