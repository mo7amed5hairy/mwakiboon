<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\MainStore;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class MainStoreController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $items = MainStore::with(['clinic:id,clinic_name', 'category:id,category_name'])
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $items
        ]);
    }



    public function update(Request $request, $id)
    {
        $mainStore = MainStore::find($id);

        if (!$mainStore) {
            return response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود'
            ], 404);
        }

        // لا نسمح للمستخدم بتعديل عنصر خارج عيادته
        if ($mainStore->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'غير مسموح لك بتحديث بيانات هذا المخزن',
            ], 403);
        }

        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' من هنا لأنه لن يُرسل من الواجهة
                'category_id' => 'required|exists:categories,id',
                'product_name' => 'required|string|max:255',
                'product_code' => 'nullable|string|max:255',
                'quantity' => 'required|integer|min:1',
                'purchase_price' => 'nullable|numeric',
                'sale_price' => 'nullable|numeric',
                'total_purchase_price' => 'nullable|numeric',
                'min_stock' => 'nullable|integer',
                'expiration_date' => 'required|date',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        }

        // نضع clinic_id من بيانات المستخدم
        $data['clinic_id'] = Auth::user()->clinic_id;

        $mainStore->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات المخزن بنجاح',
            'data' => $mainStore
        ]);
    }





    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $items = MainStore::with(['clinic:id,clinic_name', 'category:id,category_name'])
            ->where('category_id', $id)
            ->where('clinic_id', $clinicId) // ✅ التحقق من العيادة
            ->get()->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'clinic_name' => optional($entry->clinic)->clinic_name,
                    'product_name' => $entry->product_name,
                    'quantity' => $entry->quantity,
                ];
            });

        if ($items->isEmpty()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'لا توجد منتجات لهذا التصنيف',
            ], 404));
        }

        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }



    public function destroy($id)
    {
        $item = MainStore::find($id);

        if (!$item) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود',
            ], 404));
        }

        $item->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف العنصر بنجاح',
        ]);
    }
}
