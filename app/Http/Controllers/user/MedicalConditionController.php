<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\user\MedicalCondition;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class MedicalConditionController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'data' => MedicalCondition::all()
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'condition_name' => 'required|string|unique:medical_conditions,condition_name',
            ]);

            $condition = MedicalCondition::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة الحالة الصحية بنجاح',
                'data' => $condition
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
        $condition = MedicalCondition::find($id);

        if (!$condition) {
            return response()->json([
                'status' => false,
                'message' => 'الحالة غير موجودة'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $condition
        ]);
    }

    public function update(Request $request, $id)
    {
        $condition = MedicalCondition::find($id);

        if (!$condition) {
            return response()->json([
                'status' => false,
                'message' => 'الحالة غير موجودة'
            ], 404);
        }

        try {
            $data = $request->validate([
                'condition_name' => 'required|string|unique:medical_conditions,condition_name,' . $condition->id,
            ]);

            $condition->update($data);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الحالة الصحية',
                'data' => $condition
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }

    public function destroy($id)
    {
        $condition = MedicalCondition::find($id);

        if (!$condition) {
            return response()->json([
                'status' => false,
                'message' => 'الحالة غير موجودة'
            ], 404);
        }

        $condition->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الحالة الصحية'
        ]);
    }
}