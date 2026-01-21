<?php

namespace App\Http\Controllers\user;

// app/Http/Controllers/ExpenseReportController.php

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\ExpenseReport;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ExpenseReportController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom && $dateTo) {
            $startDate = Carbon::parse($dateFrom)->startOfDay();
            $endDate = Carbon::parse($dateTo)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        $reports = ExpenseReport::with(['clinic', 'paymentMethod', 'expenseItem'])
            ->where('clinic_id', $clinicId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        return response()->json([
            'status' => true,
            'data' => $reports->map(function ($item) {
                return [
                    'id' => $item->id,
                    'clinic' => optional($item->clinic)->clinic_name ?? 'غير متوفر',
                    'payment_method' => optional($item->paymentMethod)->name ?? 'غير متوفر',
                    'expense_item' => optional($item->expenseItem)->name ?? 'غير متوفر',
                    'amount' => $item->amount,
                    'created_at' => optional($item->created_at)->toDateTimeString(),
                ];
            }),
        ]);
    }




    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'payment_method_id' => 'required|exists:payment_methods,id',
                'expense_item_id' => 'required|exists:expense_items,id',
                'amount' => 'required|numeric|min:0',
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id;

            $exists = ExpenseReport::where([
                'clinic_id' => $data['clinic_id'],
                'payment_method_id' => $data['payment_method_id'],
                'expense_item_id' => $data['expense_item_id'],
                'amount' => $data['amount'],
            ])->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'duplicate' => ['هذا التقرير موجود بالفعل.'],
                ]);
            }

            $report = ExpenseReport::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة التقرير بنجاح',
                'data' => $report,
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }


    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        try {
            $report = ExpenseReport::with(['clinic', 'paymentMethod', 'expenseItem'])
                ->where('clinic_id', $clinicId)
                ->findOrFail($id);

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => $report->id,
                    'clinic' => $report->clinic->clinic_name ?? 'غير متوفر',
                    'payment_method' => $report->paymentMethod->name ?? 'غير متوفر',
                    'expense_item' => $report->expenseItem->name ?? 'غير متوفر',
                    'amount' => $report->amount,
                    'created_at' => $report->created_at->toDateTimeString(),
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'التقرير غير موجود',
            ], 404);
        }
    }





    public function update(Request $request, $id)
    {
        try {
            $report = ExpenseReport::findOrFail($id);

            // نحذف clinic_id لو أرسل من العميل حتى لا يتم تغييره
            $input = $request->except('clinic_id');

            $data = validator($input, [
                'payment_method_id' => 'sometimes|exists:payment_methods,id',
                'expense_item_id' => 'sometimes|exists:expense_items,id',
                'amount' => 'sometimes|numeric|min:0',
            ])->validate();

            // نثبت clinic_id من المستخدم الحالي
            $data['clinic_id'] = Auth::user()->clinic_id;

            $report->update($data);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث التقرير بنجاح',
                'data' => $report
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'التقرير غير موجود',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function destroy($id)
    {
        try {
            $report = ExpenseReport::findOrFail($id);
            $report->delete();

            return response()->json([
                'status' => true,
                'message' => 'تم حذف التقرير بنجاح',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'التقرير غير موجود',
            ], 404);
        }
    }
}
