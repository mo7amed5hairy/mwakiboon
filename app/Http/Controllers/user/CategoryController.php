<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\Category;
use App\Models\user\MainStore;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class CategoryController extends Controller
{
    public function index()
    {

        $categories = Category::with('clinic:id,clinic_name')
            ->get()
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'clinic_id' => $entry->clinic_id,
                    'clinic_name' => optional($entry->clinic)->clinic_name,
                    'category_name' => $entry->category_name,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ];
            });

        return response()->json(['status' => true, 'data' => $categories]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'category_name' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id; // هنا جبنا العيادة من اليوزر

        // تحقق من التكرار لنفس العيادة
        $exists = Category::where('category_name', $data['category_name'])
            ->exists();

        if ($exists) {
            throw new HttpResponseException(response()->json([
                'message' => 'هذه الفئة موجودة بالفعل لنفس العيادة',
                'status' => false,
            ], 409));
        }

        $category = Category::create([
            'category_name' => $data['category_name'],
        ]);


        return response()->json([
            'message' => 'تم إنشاء الفئة بنجاح',
            'status' => true,
            'data' => $category
        ], 201);
    }




    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $category = Category::find($id);

        if (!$category || $category->clinic_id != $clinicId) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفئة غير موجودة',
                'status' => false,
            ], 404));
        }

        $formattedCategory = [
            'id' => $category->id,
            'category_name' => $category->category_name,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
        ];

        return response()->json([
            'status' => true,
            'data' => $formattedCategory
        ]);
    }


    public function update(Request $request, $id)
    {

        $category = Category::where('id', $id)->first();

        if (!$category) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفئة غير موجودة أو لا تتبع العيادة الخاصة بك',
                'status' => false,
            ], 404));
        }

        try {
            $data = $request->validate([
                'category_name' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $category->update([
            'category_name' => $data['category_name'],
        ]);


        return response()->json([
            'message' => 'تم تحديث الفئة بنجاح',
            'status' => true,
            'data' => $category
        ]);
    }


    public function destroy($id)
    {
        $category = Category::find($id);

        if (!$category) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفئة غير موجودة',
                'status' => false,
            ], 404));
        }

        $category->delete();

        return response()->json([
            'message' => 'تم حذف الفئة بنجاح',
            'status' => true,
        ]);
    }

    public function getProductsByCategoryAndStatus(Request $request)
    {
         $clinicId = Auth::user()->clinic_id;
        try {
            $data = $request->validate([
                'category_id' => 'required|exists:categories,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $products = MainStore::where('category_id', $data['category_id'])
            ->where('clinic_id',$clinicId)
            ->select('product_name', 'product_code')
            ->get()
            ->unique('product_code') // ✅ منع التكرار بناءً على الكود
            ->values(); // إعادة ترتيب المفاتيح بعد استخدام unique

        return response()->json([
            'status' => true,
            'products' => $products,
        ]);
    }
}
