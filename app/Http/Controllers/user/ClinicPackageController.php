<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\ClinicPackage;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicPackageController extends Controller
{
    public function index()
    {
        $packages = ClinicPackage::with('clinic:id,clinic_name')->get();

        $data = $packages->map(function ($package) {
            return [
                'id' => $package->id,
                'clinic_id' => $package->clinic_id,
                'clinic_name' => optional($package->clinic)->clinic_name,
                'name' => $package->name,
                'sessions_count' => $package->sessions_count,
                'price' => $package->price,
                'created_at' => $package->created_at,
                'updated_at' => $package->updated_at,
            ];
        });

        return response()->json([
            'message' => 'تم جلب الباقات بنجاح',
            'status' => true,
            'data' => $data,
        ]);
    }



    public function store(Request $request)
    {
        $data = $this->validateData($request);

        // نحذف clinic_id من بيانات الريكوست لو كانت موجودة، ونضيف clinic_id من المستخدم
        $data['clinic_id'] = Auth::user()->clinic_id;

        // تحقق من التكرار بنفس العيادة واسم الباقة
        $exists = ClinicPackage::where('clinic_id', $data['clinic_id'])
            ->where('name', $data['name'])
            ->exists();

        if ($exists) {
            throw new HttpResponseException(response()->json([
                'message' => 'هذه الباقة مسجلة بالفعل لنفس العيادة',
                'status' => false,
            ], 409));
        }

        // إنشاء الباقة مع clinic_id من المستخدم
        $package = ClinicPackage::create($data);

        if (!$package) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء حفظ البيانات',
                'status' => false,
            ], 500));
        }

        $package->load(['clinic:id,clinic_name']);

        return response()->json([
            'message' => 'تم إضافة الباقة بنجاح',
            'status' => true,
            'data' => [
                'id' => $package->id,
                'clinic_id' => $package->clinic_id,
                'clinic_name' => $package->clinic->clinic_name,
                'name' => $package->name,
                'sessions_count' => $package->sessions_count,
                'price' => $package->price,
                'created_at' => $package->created_at,
                'updated_at' => $package->updated_at,
            ],
        ], 201);
    }



    public function show($id)
    {
        $package = ClinicPackage::with('clinic:id,clinic_name')->find($id);

        if (!$package) {
            throw new HttpResponseException(response()->json([
                'message' => 'الباقة غير موجودة',
                'status' => false,
                'data' => null,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب بيانات الباقة بنجاح',
            'status' => true,
            'data' => [
                'id' => $package->id,
                'clinic_id' => $package->clinic_id,
                'clinic_name' => optional($package->clinic)->clinic_name,
                'name' => $package->name,
                'sessions_count' => $package->sessions_count,
                'price' => $package->price,
                'created_at' => $package->created_at,
                'updated_at' => $package->updated_at,
            ],
        ]);
    }




    public function update(Request $request, $id)
    {
        $package = ClinicPackage::findOrFail($id);

        $data = $this->validateData($request, $id);

        // نستخدم clinic_id من المستخدم المسجل فقط
        $data['clinic_id'] = Auth::user()->clinic_id;

        $package->update($data);

        return response()->json([
            'message' => 'تم تحديث الباقة بنجاح',
            'status' => true,
            'data' => $package
        ]);
    }



    public function destroy($id)
    {
        $package = ClinicPackage::find($id);

        if (!$package) {
            throw new HttpResponseException(response()->json([
                'message' => 'الباقة غير موجودة',
                'status' => false,
                'data' => null,
            ], 404));
        }

        $package->delete();

        return response()->json([
            'message' => 'تم حذف الباقة بنجاح',
            'status' => true,
        ]);
    }


    protected function validateData(Request $request, $id = null)
    {
        try {
            return $request->validate([
                'name' => 'required|string|max:255',
                'sessions_count' => 'required|integer|min:1',
                'price' => 'required|numeric|min:0',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }
}
