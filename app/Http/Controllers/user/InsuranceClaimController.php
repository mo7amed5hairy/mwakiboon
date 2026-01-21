<?php

namespace App\Http\Controllers\user;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Models\user\InsuranceClaim;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\user\InsuranceCompany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class InsuranceClaimController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // ✅ التحقق يدويًا لتخصيص رسالة الخطأ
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

$claims = InsuranceClaim::with(['clinic', 'patient', 'company', 'patientInvoice'])
    ->where('clinic_id', $clinicId)
    ->where('company_id', $companyId)
    ->get();


$formatted = $claims->map(function ($claim) {
    return [
        'id' => $claim->id,
        'clinic' => $claim->clinic->clinic_name ?? null,
        'patient' => $claim->patient->patient_name ?? null,
        'company' => $claim->company->name ?? null,
        'invoice_no' => $claim->patientInvoice->invoice_no ?? null, // ← هنا الضافة الجديدة
        'claim_date' => $claim->claim_date,
        'amount' => $claim->amount,
        'status' => $claim->status,
        'response_date' => $claim->response_date,
        'response_notes' => $claim->response_notes,
        'created_at' => $claim->created_at,
    ];
});

        return response()->json([
            'status' => true,
            'data' => $formatted,
        ]);
    }




    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                // حذفنا 'clinic_id' من الفاليديشن لأنه سيأخذ من المستخدم
                'patient_id' => 'required|exists:patients,id',
                'company_id' => 'required|exists:insurance_companies,id',
                'patient_invoice_id' => 'required|exists:patients_invoices,id',
                'claim_date' => 'required|date',
                'amount' => 'required|numeric|min:0',
                'status' => 'in:pending,approved,rejected',
                'response_date' => 'nullable|date',
                'response_notes' => 'nullable|string',
            ]);

            $clinicId = Auth::user()->clinic_id;

            // منع التكرار باستخدام clinic_id من المستخدم
            $exists = InsuranceClaim::where('clinic_id', $clinicId)
                ->where('patient_id', $validated['patient_id'])
                ->where('company_id', $validated['company_id'])
                ->where('claim_date', $validated['claim_date'])
                ->where('patient_invoice_id', $validated['patient_invoice_id'])
                ->first();

            if ($exists) {
                return response()->json([
                    'message' => 'Claim already exists for this patient, clinic, date and invoice',
                    'status' => false,
                ], 409);
            }

            // نضيف clinic_id للبيانات
            $validated['clinic_id'] = $clinicId;

            $claim = InsuranceClaim::create($validated);

            // جلب أسماء العيادة والمريض والشركة
            $clinic = Clinic::find($clinicId);
            $patient = Patient::find($validated['patient_id']);
            $company = InsuranceCompany::find($validated['company_id']);

            if ($company && $company->email) {
                $emailBody = "تم مخاطبتكم بطلب مطالبة تأمين جديدة:\n"
                    . "اسم العيادة: " . ($clinic->clinic_name ?? 'غير معروف') . "\n"
                    . "اسم المريض: " . ($patient->patient_name ?? 'غير معروف') . "\n"
                    . "تاريخ المطالبة: {$validated['claim_date']}\n"
                    . "المبلغ: {$validated['amount']}\n"
                    . "الحالة: " . ($validated['status'] ?? 'pending') . "\n"
                    . "ملاحظات الرد: " . ($validated['response_notes'] ?? '-') . "\n";

                Mail::raw($emailBody, function ($message) use ($company) {
                    $message->to($company->email)
                        ->subject('إشعار مطالبة تأمين جديدة');
                });
            }

            return response()->json([
                'message' => 'Claim created successfully and email sent',
                'status' => true,
                'claim' => $claim
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }
    }





    public function show($id)
    {
        $claim = InsuranceClaim::with(['clinic', 'patient', 'company'])->find($id);

        if (!$claim || $claim->clinic_id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(
                response()->json(['message' => 'Claim not found'], 404)
            );
        }

        return response()->json([
            'id' => $claim->id,
            'clinic' => $claim->clinic->clinic_name ?? null,
            'patient' => $claim->patient->patient_name ?? null,
            'company' => $claim->company->name ?? null,
            'claim_date' => $claim->claim_date,
            'amount' => $claim->amount,
            'status' => $claim->status,
            'response_date' => $claim->response_date,
            'response_notes' => $claim->response_notes,
        ]);
    }


    public function update(Request $request, $id)
    {
        $claim = InsuranceClaim::find($id);

        if (!$claim) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Claim not found',
                    'status' => false
                ], 404)
            );
        }

        $validated = $request->validate([
            // حذفنا 'clinic_id' لأنه لا يجب تغييره أو يتم أخذه من المستخدم
            'patient_id' => 'sometimes|exists:patients,id',
            'company_id' => 'sometimes|exists:insurance_companies,id',
            'patient_invoice_id' => 'sometimes|exists:patients_invoices,id',
            'claim_date' => 'sometimes|date',
            'amount' => 'sometimes|numeric',
            'status' => 'sometimes|in:pending,approved,rejected',
            'response_date' => 'nullable|date',
            'response_notes' => 'nullable|string',
        ]);

        // يمكن التحقق أن هذا الـ claim ينتمي للعيادة الخاصة بالمستخدم (لو تحب)
        $clinicId = Auth::user()->clinic_id;
        if ($claim->clinic_id !== $clinicId) {
            return response()->json([
                'message' => 'غير مسموح بتعديل مطالبة لعيادة أخرى',
                'status' => false,
            ], 403);
        }

        $claim->update($validated);

        $claim->load(['clinic', 'patient', 'company']);

        return response()->json([
            'id' => $claim->id,
            'clinic' => $claim->clinic->clinic_name ?? null,
            'patient' => $claim->patient->patient_name ?? null,
            'company' => $claim->company->name ?? null,
            'claim_date' => $claim->claim_date,
            'amount' => $claim->amount,
            'status' => $claim->status,
            'response_date' => $claim->response_date,
            'response_notes' => $claim->response_notes,
        ]);
    }





    public function destroy($id)
    {
        $claim = InsuranceClaim::find($id);

        if (!$claim) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Claim not found',
                    'status' => false
                ], 404)
            );
        }

        $claim->delete();

        return response()->json([
            'message' => 'Claim deleted successfully',
            'status' => true
        ]);
    }
}
