<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\user\MedicalHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class MedicalHistoryController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $records = MedicalHistory::where('clinic_id', $clinicId)
            ->with('patient:id,patient_name')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب التاريخ الطبي بنجاح',
            'data' => $records
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'medicalConditions' => 'nullable|array',
                'currentMedications' => 'nullable|array',
                'allergies' => 'nullable|array',
                'foodIntolerances' => 'nullable|array',
                'previousSurgeries' => 'nullable|array',
                'familyHistory' => 'nullable|array',
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id;

            $record = MedicalHistory::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة التاريخ الطبي بنجاح',
                'data' => $record
            ], 201);

        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $record = MedicalHistory::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على السجل'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $record
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = MedicalHistory::findOrFail($id);

        $data = $request->validate([
            'medicalConditions' => 'nullable|array',
            'currentMedications' => 'nullable|array',
            'allergies' => 'nullable|array',
            'foodIntolerances' => 'nullable|array',
            'previousSurgeries' => 'nullable|array',
            'familyHistory' => 'nullable|array',
        ]);

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث التاريخ الطبي بنجاح',
            'data' => $record
        ]);
    }

    public function destroy($id)
    {
        $record = MedicalHistory::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على السجل'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف التاريخ الطبي بنجاح'
        ]);
    }
}