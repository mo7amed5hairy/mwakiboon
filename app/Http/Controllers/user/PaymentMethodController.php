<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PaymentMethodController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::all();
        return response()->json([
            'status' => true,
            'data' => $methods
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:payment_methods,name',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422));
        }

        $method = PaymentMethod::create($validated);

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء طريقة الدفع بنجاح',
            'data' => $method,
        ]);
    }

    public function show($id)
    {
        $method = PaymentMethod::find($id);

        if (!$method) {
            return response()->json([
                'status' => false,
                'message' => 'طريقة الدفع غير موجودة'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $method
        ]);
    }

    public function update(Request $request, $id)
    {
        $method = PaymentMethod::find($id);

        if (!$method) {
            return response()->json([
                'status' => false,
                'message' => 'طريقة الدفع غير موجودة'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:payment_methods,name,' . $id,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422));
        }

        $method->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'تم التحديث بنجاح',
            'data' => $method
        ]);
    }

    public function destroy($id)
    {
        $method = PaymentMethod::find($id);

        if (!$method) {
            return response()->json([
                'status' => false,
                'message' => 'طريقة الدفع غير موجودة'
            ], 404);
        }

        $method->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم الحذف بنجاح'
        ]);
    }
}