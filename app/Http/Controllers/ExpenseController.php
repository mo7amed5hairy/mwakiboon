<?php

namespace App\Http\Controllers;

use App\Models\user\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ExpenseController extends Controller
{
    public function index()
    {
        $clinic_id = Auth::user()->clinic_id;

        $expenses = Expense::with([
            'clinic:id,clinic_name',
            'employee:id,name',
            'paymentMethod:id,name',
            'clause:id,name'
        ])
            ->where('clinic_id', $clinic_id)
            ->get()
            ->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'clinic_id' => $expense->clinic_id,
                    'clinic_name' => $expense->clinic->clinic_name ?? null,
                    'employee_id' => $expense->employee_id,
                    'employee_name' => $expense->employee->name ?? null,
                    'payment_method_id' => $expense->payment_method_id,
                    'payment_method_name' => $expense->paymentMethod->name ?? null,
                    'amount' => $expense->amount,
                    'clause_id' => $expense->clause_id,
                    'clause_name' => $expense->clause->name ?? null,
                    'notes' => $expense->notes,
                    'deleted_at' => $expense->deleted_at,
                    'created_at' => $expense->created_at,
                ];
            });

        return response()->json(['status' => 1, 'data' => $expenses]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $clinic_id = Auth::user()->clinic_id;

            $validator = Validator::make($data, [
                'employee_id' => 'required|exists:employees,id',
                'payment_method_id' => 'required|exists:payment_methods,id',
                'amount' => 'required|numeric|min:0',
                'clause_id' => 'required|exists:clauses,id',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $expense = Expense::create([
                'clinic_id' => $clinic_id,
                'employee_id' => $data['employee_id'],
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $data['amount'],
                'clause_id' => $data['clause_id'],
                'notes' => $data['notes'] ?? null,
            ]);

            return $this->formatExpenseResponse($expense);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => 0,
                'message' => $e->errors() ? collect($e->errors())->first()[0] : 'البيانات غير صالحة'
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'حدث خطأ أثناء الحفظ: ' . $e->getMessage()
            ], 500);
        }
    }


    public function show($id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $expense = Expense::with([
            'clinic:id,clinic_name',
            'employee:id,name',
            'paymentMethod:id,name',
            'clause:id,name'
        ])
            ->where('clinic_id', $clinic_id)
            ->find($id);

        if (!$expense) {
            return response()->json([
                'status' => 0,
                'message' => 'لم يتم العثور على المصروف.'
            ], 404);
        }

        return response()->json([
            'status' => 1,
            'data' => [
                'id' => $expense->id,
                'clinic_id' => $expense->clinic_id,
                'clinic_name' => $expense->clinic->clinic_name ?? null,
                'employee_id' => $expense->employee_id,
                'employee_name' => $expense->employee->name ?? null,
                'payment_method_id' => $expense->payment_method_id,
                'payment_method_name' => $expense->paymentMethod->name ?? null,
                'amount' => $expense->amount,
                'clause_id' => $expense->clause_id,
                'clause_name' => $expense->clause->name ?? null,
                'notes' => $expense->notes,
                'deleted_at' => $expense->deleted_at,
                'created_at' => $expense->created_at,
            ]
        ]);
    }


    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $clinic_id = Auth::user()->clinic_id;
            $employee_id=Auth::user()->employee_id;

            $expense = Expense::where('clinic_id', $clinic_id)->findOrFail($id);

            $validator = Validator::make($data, [
                'payment_method_id' => 'required|exists:payment_methods,id',
                'amount' => 'required|numeric|min:0',
                'clause_id' => 'required|exists:clauses,id',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $expense->update([
                'employee_id' => $employee_id,
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $data['amount'],
                'clause_id' => $data['clause_id'],
                'notes' => $data['notes'] ?? null,
            ]);

            return $this->formatExpenseResponse($expense);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 0,
                'message' => 'لم يتم العثور على المصروف.'
            ], 404);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => 0,
                'message' => $e->errors() ? collect($e->errors())->first()[0] : 'البيانات غير صالحة'
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'حدث خطأ أثناء التحديث: ' . $e->getMessage()
            ], 500);
        }
    }


    public function destroy($id)
    {
        $expense = Expense::find($id);

        if (!$expense) {
            return response()->json(['status' => 0, 'message' => 'المصروف غير موجود']);
        }

        $expense->delete();

        return response()->json(['status' => 1, 'message' => 'تم حذف المصروف']);
    }

    private function formatExpenseResponse($expense)
    {
        $expense->load(['clinic:id,clinic_name', 'employee:id,name', 'paymentMethod:id,name', 'clause:id,name']);

        return response()->json([
            'status' => 1,
            'data' => [
                'id' => $expense->id,
                'clinic_id' => $expense->clinic_id,
                'clinic_name' => $expense->clinic->clinic_name ?? null,
                'employee_id' => $expense->employee_id,
                'employee_name' => $expense->employee->name ?? null,
                'payment_method_id' => $expense->payment_method_id,
                'payment_method_name' => $expense->paymentMethod->name ?? null,
                'amount' => $expense->amount,
                'clause_id' => $expense->clause_id,
                'clause_name' => $expense->clause->name ?? null,
                'notes' => $expense->notes,
                'deleted_at' => $expense->deleted_at,
                'created_at' => $expense->created_at,
            ]
        ]);
    }
}
