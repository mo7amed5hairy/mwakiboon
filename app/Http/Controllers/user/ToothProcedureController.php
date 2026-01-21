<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\ToothProcedure;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\ToothProcedureResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class ToothProcedureController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // ✅ التحقق من صحة patient_id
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

        $records = ToothProcedure::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ToothProcedureResource::collection($records),
        ]);
    }


    // public function store(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'patient_id' => 'required|exists:patients,id',
    //         ]);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'errors' => $e->errors()
    //         ], 422));
    //     }

    //     $doctorId = Auth::user()->employee_id;

    //     $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();
    //     if (!$isDoctor) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'You are not authorized You must be a doctor.'
    //         ], 403);
    //     }

    //     // اجمع كل السنين والإجراءات ما عدا patient_id
    //     $procedures = collect($request->all())->except('patient_id')->toArray();

    //     $record = ToothProcedure::create([
    //         'clinic_id' => Auth::user()->clinic_id,
    //         'patient_id' => $request->patient_id,
    //         'doctor_id' => $doctorId,
    //         'procedures' => $procedures,
    //     ]);

    //     return response()->json([
    //         'status' => true,
    //         'data' => new ToothProcedureResource($record)
    //     ]);
    // }




    public function store(Request $request)
    {
        $data = $request->all();

        // القواعد الأساسية
        $rules = [
            'patient_id' => 'required|exists:patients,id',
        ];

        // أضف قواعد لكل سن (بخلاف patient_id)
        foreach ($data as $key => $value) {
            if ($key !== 'patient_id') {
                $rules[$key] = 'required|array';
                $rules["$key.*"] = 'required|integer'; // تأكد أن كل ID صحيح وموجود
            }
        }

        try {
            Validator::make($data, $rules)->validate();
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
                'message' => 'You are not authorized. You must be a doctor.'
            ], 403);
        }

        $procedures = collect($data)->except('patient_id')->toArray();

        $record = ToothProcedure::create([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $data['patient_id'],
            'doctor_id' => $doctorId,
            'procedures' => $procedures,
        ]);

        return response()->json([
            'status' => true,
            'data' => new ToothProcedureResource($record)
        ]);
    }




    public function show($id)
    {
        $record = ToothProcedure::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new ToothProcedureResource($record)
        ]);
    }


    public function update(Request $request, $id)
    {
        $record = ToothProcedure::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $procedures = collect($request->all())->except('patient_id')->toArray();

        $record->update([
            'patient_id' => $request->patient_id,
            'procedures' => $procedures,
        ]);

        return response()->json([
            'status' => true,
            'data' => new ToothProcedureResource($record)
        ]);
    }


    public function destroy($id)
    {
        $record = ToothProcedure::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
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
