<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\Supplier;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class SupplierController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $suppliers = Supplier::with('clinic:id,clinic_name')
            ->withCount('invoices')
            ->where('clinic_id', $clinicId) // ✅ التحقق من العيادة
            ->get()
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'clinic_id' => $entry->clinic_id,
                    'clinic_name' => optional($entry->clinic)->clinic_name,
                    'supplier_name' => $entry->supplier_name,
                    'representative_name' => $entry->representative_name,
                    'primary_phone' => $entry->primary_phone,
                    'secondary_phone' => $entry->secondary_phone,
                    'invoices_count' => $entry->invoices_count,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $suppliers
        ]);
    }


    public function store(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id; // الحصول على العيادة من المستخدم

        try {
            $data = $request->validate([
                // 'clinic_id' => 'required|exists:clinics,id', // نحذف هذا
                'supplier_name' => 'required|string|max:255',
                'representative_name' => 'nullable|string|max:255',
                'primary_phone' => 'required|string|max:20',
                'secondary_phone' => 'nullable|string|max:20',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        // إضافة clinic_id للبيانات لإنشاء المورد
        $data['clinic_id'] = $clinic_id;

        // التحقق من التكرار حسب عيادة المستخدم
        $exists = Supplier::where('clinic_id', $clinic_id)
            ->where('supplier_name', $data['supplier_name'])
            // ->where('primary_phone', $data['primary_phone'])
            ->exists();

        if ($exists) {
            throw new HttpResponseException(response()->json([
                'message' => 'هذا المورد موجود بالفعل.',
                'status' => false,
            ], 409));
        }

        $supplier = Supplier::create($data);
        $supplier->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة المورد بنجاح',
            'status' => true,
            'data' => $supplier
        ], 201);
    }



    public function show($id)
    {
        $supplier = Supplier::with('clinic:id,clinic_name')->find($id);

        if (!$supplier || $supplier->clinic_id != Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'المورد غير موجود',
                'status' => false,
            ], 404));
        }

        $formattedSupplier = [
            'id' => $supplier->id,
            'clinic_id' => $supplier->clinic_id,
            'clinic_name' => optional($supplier->clinic)->clinic_name,
            'supplier_name' => $supplier->supplier_name,
            'representative_name' => $supplier->representative_name,
            'primary_phone' => $supplier->primary_phone,
            'secondary_phone' => $supplier->secondary_phone,
            'created_at' => $supplier->created_at,
            'updated_at' => $supplier->updated_at,
        ];

        return response()->json([
            'status' => true,
            'data' => $formattedSupplier
        ]);
    }



    public function update(Request $request, $id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $supplier = Supplier::where('id', $id)
            ->where('clinic_id', $clinic_id)
            ->first();

        if (!$supplier) {
            throw new HttpResponseException(response()->json([
                'message' => 'المورد غير موجود أو لا ينتمي لعيادتك',
                'status' => false,
            ], 404));
        }

        try {
            $data = $request->validate([
                // نحذف 'clinic_id' من هنا لأنها ثابتة
                'supplier_name' => 'required|string|max:255',
                'representative_name' => 'nullable|string|max:255',
                'primary_phone' => 'required|string|max:20',
                'secondary_phone' => 'nullable|string|max:20',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        // نعطي قيمة clinic_id مباشرة بدون السماح للمستخدم بتغييرها
        $data['clinic_id'] = $clinic_id;

        $supplier->update($data);
        $supplier->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث بيانات المورد بنجاح',
            'status' => true,
            'data' => $supplier
        ]);
    }



    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return response()->json([
            'message' => 'تم حذف المورد بنجاح',
            'status' => true
        ]);
    }
}
