<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\ExpenseItem;
use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ExpenseItemController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'data' => ExpenseItem::all(),
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|unique:expense_items,name',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        }

        $item = ExpenseItem::create([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء البند بنجاح',
            'data' => $item,
        ]);
    }

        public function show($id)
    {
        $item = ExpenseItem::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'البند غير موجود',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $item,
        ]);
    }


        public function update(Request $request, $id)
    {
        $item = ExpenseItem::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'البند غير موجود',
            ], 404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|unique:expense_items,name,' . $id,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        }

        $item->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'تم التعديل بنجاح',
            'data' => $item,
        ]);
    }

    public function destroy($id)
    {
        $item = ExpenseItem::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'البند غير موجود',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم الحذف بنجاح',
        ]);
    }
}