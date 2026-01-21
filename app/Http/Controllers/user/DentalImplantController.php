<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\DentalImplant;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\DentalImplantResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class DentalImplantController extends Controller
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

        // جلب بيانات الزراعة الخاصة بالمريض والعيادة
        $data = DentalImplant::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => DentalImplantResource::collection($data),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'Zinc_Oxide' => 'required|string',
                'build_up_material' => 'required|string',
                'post_type' => 'required|string',
                'select_material_crown' => 'required|string',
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
                'message' => 'Only doctors can add dental implants.'
            ], 403);
        }

        $implantData = collect($request->all())
            ->except(['patient_id'])
            ->toArray();

        $record = DentalImplant::create([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'implant_data' => $implantData,
        ]);

        return response()->json([
            'status' => true,
            'data' => new DentalImplantResource($record)
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = DentalImplant::with('doctor')->where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new DentalImplantResource($record)
        ]);
    }



    public function update(Request $request, $id)
    {
        $record = DentalImplant::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found or unauthorized.'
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
                'message' => 'Only doctors can update dental implants.'
            ], 403);
        }

        $implantData = collect($request->all())
            ->except(['patient_id'])
            ->toArray();

        $record->update([
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'implant_data' => $implantData,
        ]);

        return response()->json([
            'status' => true,
            'data' => new DentalImplantResource($record)
        ]);
    }



    public function destroy($id)
    {
        $record = DentalImplant::find($id);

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
