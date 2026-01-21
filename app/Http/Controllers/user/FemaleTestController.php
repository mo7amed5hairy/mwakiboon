<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\FemaleTest;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\user\FemaleTestResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class FemaleTestController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $tests = FemaleTest::where('clinic_id', $clinicId)->latest()->get();

        return response()->json([
            'status' => true,
            'data' => $tests->map(function ($test) {
                return [
                    'id' => $test->id,
                    'name' => $test->name,
                    'test_type' => $test->test_type,
                    'created_at' => $test->created_at->format('Y-m-d H:i:s'),
                ];
            })
        ]);
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'test_type' => 'required|in:Pregnancy_Follow_up,Gynecology',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        // تأكد من عدم التكرار داخل نفس العيادة
        $exists = FemaleTest::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(name) = ?', [strtolower($request->name)])
            ->withTrashed()
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا الاختبار موجود بالفعل في نفس العيادة.',
            ], 409);
        }

        $test = FemaleTest::create([
            'name' => $request->name,
            'test_type' => $request->test_type,
            'clinic_id' => $clinicId,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم إضافة الاختبار بنجاح',
            'data' => $test,
        ], 201);
    }



    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $test = FemaleTest::where('clinic_id', $clinicId)->find($id);

        if (!$test) {
            return response()->json([
                'status' => false,
                'message' => 'الاختبار غير موجود أو لا يتبع نفس العيادة',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $test->id,
                'name' => $test->name,
                'test_type' => $test->test_type,
            ]
        ]);
    }



    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;

        $test = FemaleTest::where('clinic_id', $clinicId)->find($id);

        if (!$test) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الاختبار غير موجود أو لا يتبع نفس العيادة'
            ], 404));
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'test_type' => 'required|in:Pregnancy_Follow_up,Gynecology',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422));
        }

        // منع التكرار داخل نفس العيادة
        $exists = FemaleTest::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(name) = ?', [strtolower($request->name)])
            ->where('id', '!=', $id)
            ->withTrashed()
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'اسم الاختبار موجود بالفعل في نفس العيادة.',
            ], 409);
        }

        $test->update([
            'name' => $request->name,
            'test_type' => $request->test_type,
        ]);

        return new FemaleTestResource($test);
    }



    public function destroy($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $test = FemaleTest::where('clinic_id', $clinicId)->find($id);

        if (!$test) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الاختبار غير موجود أو لا يتبع نفس العيادة'
            ], 404));
        }

        $test->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الاختبار بنجاح',
        ]);
    }
}
