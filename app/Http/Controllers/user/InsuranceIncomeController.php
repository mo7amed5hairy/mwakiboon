<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\user\InsuranceIncome;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\InsuranceIncomeResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class InsuranceIncomeController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $validator = Validator::make($request->all(), [
            'company_id' => 'required|exists:insurance_companies,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل التحقق من البيانات.',
                'errors' => $validator->errors(),
            ], 422));
        }

        $companyId = $request->company_id;

        // نحصل على كل فواتير الدخل المرتبطة بالشركة والعيادة
        $incomes = InsuranceIncome::with(['clinic', 'company', 'payment_method'])
            ->where('clinic_id', $clinicId)
            ->where('company_id', $companyId)
            ->get();

        return response()->json([
            'status' => true,
            'data' => InsuranceIncomeResource::collection($incomes),
        ]);
    }




    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $income = InsuranceIncome::with(['clinic', 'company', 'payment_method'])
            ->where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$income) {
            return response()->json([
                'message' => 'Insurance income not found or access denied',
                'status' => false
            ], 404);
        }

        return new InsuranceIncomeResource($income);
    }


    // public function store(Request $request)
    // {
    //     try {
    //         $validated = $request->validate([
    //             'company_id' => 'required|exists:insurance_companies,id',
    //             'claim_id' => 'required|exists:insurance_claims,id',
    //             'amount_received' => 'required|numeric|min:0',
    //             'received_date' => 'required|date',
    //             'reference_number' => 'required|string|unique:insurance_income,reference_number',
    //             'payment_method' => 'required|exists:payment_methods,id',
    //         ]);

    //         $clinicId = Auth::user()->clinic_id;
    //         $validated['clinic_id'] = $clinicId;

    //         // تحقق من الازدواجية
    //         $exists = InsuranceIncome::where('clinic_id', $clinicId)
    //             ->where(function ($query) use ($validated) {
    //                 $query->where('reference_number', $validated['reference_number'])
    //                     ->orWhere(function ($q) use ($validated) {
    //                         $q->where('claim_id', $validated['claim_id'])
    //                             ->where('received_date', $validated['received_date'])
    //                             ->where('amount_received', $validated['amount_received']);
    //                     });
    //             })->first();

    //         if ($exists) {
    //             return response()->json([
    //                 'message' => 'Reference number already used or duplicate income record',
    //                 'status' => false
    //             ], 409);
    //         }

    //         $income = InsuranceIncome::create($validated);

    //         return response()->json([
    //             'message' => 'Insurance income created successfully',
    //             'status' => true,
    //             'income' => new InsuranceIncomeResource($income)
    //         ], 201);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Validation failed',
    //             'status' => false,
    //             'errors' => $e->errors()
    //         ], 422));
    //     }
    // }




    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'company_id' => 'required|exists:insurance_companies,id',
                'claim_id' => 'required|array',
                'claim_id.*' => 'required|exists:insurance_claims,id',
                'amount_received' => 'required|numeric|min:0',
                'received_date' => 'required|date',
                'payment_method' => 'required|exists:payment_methods,id',
                'reference_number' => [
                    'nullable',
                    'string',
                    Rule::requiredIf(function () use ($request) {
                        return in_array($request->payment_method, [2, 3]);
                    }),
                ],
                'supplier_name' => 'nullable|string|max:255',
                'receiver_name' => 'nullable|string|max:255',
            ]);

            $clinicId = Auth::user()->clinic_id;
            $created = [];

            foreach ($validated['claim_id'] as $claimId) {
                // تحقق من التكرار لنفس claim بنفس التاريخ والمبلغ
                $exists = InsuranceIncome::where('clinic_id', $clinicId)
                    ->where('claim_id', $claimId)
                    ->where('received_date', $validated['received_date'])
                    ->where('amount_received', $validated['amount_received'])
                    ->first();

                if ($exists) {
                    return response()->json([
                        'message' => "Duplicate entry for claim ID: $claimId",
                        'status' => false
                    ], 409);
                }

                $income = InsuranceIncome::create([
                    'company_id'       => $validated['company_id'],
                    'claim_id'         => $claimId,
                    'amount_received'  => $validated['amount_received'],
                    'received_date'    => $validated['received_date'],
                    'payment_method'   => $validated['payment_method'],
                    'reference_number' => $validated['reference_number'] ?? null,
                    'supplier_name'    => $validated['supplier_name'] ?? null,
                    'receiver_name'    => $validated['receiver_name'] ?? null,
                    'clinic_id'        => $clinicId,
                ]);

                $created[] = $income;
            }

            return response()->json([
                'message' => 'Insurance incomes created successfully',
                'status' => true,
                'data' => InsuranceIncomeResource::collection($created)
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }









    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;

        $income = InsuranceIncome::where('id', $id)->where('clinic_id', $clinicId)->first();

        if (!$income) {
            return response()->json(['message' => 'Insurance income not found or access denied'], 404);
        }

        try {
            $validated = $request->validate([
                'company_id' => 'sometimes|exists:insurance_companies,id',
                'claim_id' => 'sometimes|exists:insurance_claims,id',
                'amount_received' => 'sometimes|numeric|min:0',
                'received_date' => 'sometimes|date',
                'reference_number' => 'sometimes|string|unique:insurance_income,reference_number,' . $income->id,
                'payment_method' => 'sometimes|exists:payment_methods,id',
                'supplier_name' => 'nullable|string|max:255',
                'receiver_name' => 'nullable|string|max:255',
            ]);

            $validated['clinic_id'] = $clinicId;

            $income->update($validated);

            return response()->json([
                'message' => 'Insurance income updated successfully',
                'status' => true,
                'income' => new InsuranceIncomeResource($income)
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }




    public function destroy($id)
    {
        $income = InsuranceIncome::find($id);
        if (!$income) {
            return response()->json([
                'message' => 'Insurance income not found',
                'status' => false
            ], 404);
        }

        $income->delete();

        return response()->json([
            'message' => 'Insurance income deleted successfully',
            'status' => true,
        ]);
    }
}
