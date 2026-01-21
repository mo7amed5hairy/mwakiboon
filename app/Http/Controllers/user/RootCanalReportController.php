<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use App\Models\user\RootCanalReport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\RootCanalReportResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class RootCanalReportController extends Controller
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

        // جلب التقارير حسب العيادة والمريض
        $data = RootCanalReport::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => RootCanalReportResource::collection($data),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'measurements' => 'required|array',
                'options' => 'required|array',
                'dropdowns' => 'required|array',
                'Sunni_pulp_cases' => 'required|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctorId = Auth::user()->employee_id;
        $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();

        if (!$isDoctor) {
            return response()->json([
                'status' => false,
                'message' => 'You are not authorized as a doctor.'
            ], 403);
        }

        $record = RootCanalReport::create([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'doctor_id' => $doctorId,
            'Sunni_pulp_cases' => $request->Sunni_pulp_cases,
            'measurements' => $request->measurements,
            'options' => $request->options,
            'dropdowns' => $request->dropdowns
        ]);

        return response()->json([
            'status' => true,
            'data' => new RootCanalReportResource($record)
        ]);
    }

    public function show($id)
    {
        $record = RootCanalReport::find($id);

        if (!$record || $record->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new RootCanalReportResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = RootCanalReport::find($id);

        if (!$record || $record->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'measurements' => 'required|array',
                'options' => 'required|array',
                'dropdowns' => 'required|array',
                'Sunni_pulp_cases' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'patient_id' => $request->patient_id,
            'Sunni_pulp_cases' => $request->Sunni_pulp_cases,
            'measurements' => $request->measurements,
            'options' => $request->options,
            'dropdowns' => $request->dropdowns
        ]);

        return response()->json([
            'status' => true,
            'data' => new RootCanalReportResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = RootCanalReport::find($id);

        if (!$record || $record->clinic_id !== Auth::user()->clinic_id) {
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
