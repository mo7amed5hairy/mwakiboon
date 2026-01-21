<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\ClinicsSpecilization;
use App\Http\Resources\ClinicsSpecilizationResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicsSpecilizationController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = ClinicsSpecilization::with(['clinic', 'main_specilization'])
            ->where('clinic_id', $clinicId)
            ->get();

        return ClinicsSpecilizationResource::collection($data);
    }



    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'main_specilization_id' => 'required|exists:main_specilizations,id',
            'clinic_specilization_name' => 'required|string|max:255',
            'clinic_id' => 'required|exists:clinics,id', // أضفنا التحقق من العيادة
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'errors' => $validator->errors()
            ], 422));
        }

        $clinicId = $request->clinic_id;

        $exists = ClinicsSpecilization::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(clinic_specilization_name) = ?', [strtolower($request->clinic_specilization_name)])
            ->withTrashed()
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا التخصص موجود بالفعل في نفس العيادة.',
            ], 409);
        }

        $record = ClinicsSpecilization::create([
            'main_specilization_id' => $request->main_specilization_id,
            'clinic_specilization_name' => $request->clinic_specilization_name,
            'clinic_id' => $clinicId,
        ]);

        return new ClinicsSpecilizationResource($record);
    }



    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'main_specilization_id' => 'required|exists:main_specilizations,id',
            'clinic_specilization_name' => 'required|string|max:255',
            'clinic_id' => 'required|exists:clinics,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'errors' => $validator->errors()
            ], 422));
        }

        $record = ClinicsSpecilization::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على التخصص المطلوب.',
            ], 404);
        }

        // التحقق من التكرار مع استبعاد السجل الحالي
        $exists = ClinicsSpecilization::where('clinic_id', $request->clinic_id)
            ->whereRaw('LOWER(clinic_specilization_name) = ?', [strtolower($request->clinic_specilization_name)])
            ->where('id', '!=', $id)
            ->withTrashed()
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا التخصص موجود بالفعل في نفس العيادة.',
            ], 409);
        }

        $record->update([
            'main_specilization_id' => $request->main_specilization_id,
            'clinic_specilization_name' => $request->clinic_specilization_name,
            'clinic_id' => $request->clinic_id,
        ]);

        return new ClinicsSpecilizationResource($record);
    }


    public function show($id)
    {
        $data = ClinicsSpecilization::with(['clinic', 'main_specilization'])->find($id);

        if (!$data || $data->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على التخصص المطلوب.',
            ], 404);
        }

        return new ClinicsSpecilizationResource($data);
    }


    public function destroy($id)
    {
        $data = ClinicsSpecilization::find($id);

        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على التخصص المطلوب.',
            ], 404);
        }

        $data->delete();

        return response()->json(['message' => 'تم الحذف بنجاح']);
    }
}
