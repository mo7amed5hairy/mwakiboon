<?php

namespace App\Http\Controllers\user;

use App\Models\admin\Clinic;
use Illuminate\Http\Request;
use App\Models\user\InsuranceClaim;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\user\InsuranceResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class InsuranceResponseController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $responses = InsuranceResponse::with(['clinic', 'claim'])
            ->where('clinic_id', $clinicId)
            ->get()
            ->map(function ($res) {
                return [
                    'id' => $res->id,
                    'clinic' => $res->clinic->name ?? null,
                    'claim' => 'Claim #' . $res->claim->id,
                    'status' => $res->status,
                    'notes' => $res->notes,
                ];
            });

        return response()->json($responses);
    }



    public function store(Request $request)
    {
        try {
            // نستخدم clinic_id من المستخدم المسجل فقط
            $data = $request->all();
            $data['clinic_id'] = Auth::user()->clinic_id;

            $validated = validator($data, [
                'clinic_id' => 'required|exists:clinics,id',
                'claim_id' => 'required|exists:insurance_claims,id',
                'status' => 'required|in:approved,rejected',
                'notes' => 'nullable|string',
                'send_email' => 'sometimes|boolean',
            ]);

            if ($validated->fails()) {
                throw new ValidationException($validated);
            }
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422));
        }

        // منع التكرار
        $exists = InsuranceResponse::where('clinic_id', $data['clinic_id'])
            ->where('claim_id', $data['claim_id'])
            ->first();

        if ($exists) {
            throw new HttpResponseException(response()->json([
                'message' => 'هذه المطالبة تم الرد عليها بالفعل.',
            ], 422));
        }

        $response = InsuranceResponse::create($validated->validated());

        // إرسال الميل لو مطلوب
        if ($request->boolean('send_email')) {
            $clinic = Clinic::find($data['clinic_id']);

            if ($clinic && $clinic->email) {
                Mail::raw(
                    "تم الرد على المطالبة رقم {$response->claim_id} بالحالة: {$response->status}\nملاحظات: {$response->notes}",
                    function ($message) use ($clinic) {
                        $message->to($clinic->email)
                            ->subject('رد على مطالبة تأمين');
                    }
                );
            }
        }

        return response()->json([
            'id' => $response->id,
            'clinic' => $response->clinic->clinic_name ?? null,
            'claim' => 'Claim #' . $response->claim->id,
            'status' => $response->status,
            'notes' => $response->notes,
        ]);
    }



    public function show($id)
    {
        $response = InsuranceResponse::with(['clinic', 'claim'])->find($id);

        if (!$response || $response->clinic_id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json(['message' => 'رد المطالبة غير موجود'], 404));
        }

        return response()->json([
            'id' => $response->id,
            'clinic' => $response->clinic->name ?? null,
            'claim' => 'Claim #' . $response->claim->id,
            'status' => $response->status,
            'notes' => $response->notes,
        ]);
    }


    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;

        // نبحث عن الرد بناءً على المعرف والعيادة الخاصة بالمستخدم فقط
        $response = InsuranceResponse::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$response) {
            throw new HttpResponseException(response()->json(['message' => 'رد المطالبة غير موجود أو غير مسموح لك بتعديله'], 404));
        }

        $validated = $request->validate([
            'status' => 'sometimes|in:approved,rejected',
            'notes' => 'sometimes|string|nullable', // ممكن تضيف تعديل الملاحظات لو مطلوب
        ]);

        $response->update($validated);

        return response()->json([
            'id' => $response->id,
            'clinic' => $response->clinic->clinic_name ?? null,
            'claim' => 'Claim #' . $response->claim->id,
            'notes' => $response->notes ?: ($response->status == 'approved' ? 'تمت الموافقة على المطالبة' : 'تم رفض المطالبة'),
            'status' => $response->status == 'approved',
        ]);
    }



    public function destroy($id)
    {
        $response = InsuranceResponse::find($id);

        if (!$response) {
            throw new HttpResponseException(response()->json(['message' => 'رد المطالبة غير موجود'], 404));
        }

        $response->delete();

        return response()->json(['message' => 'تم حذف الرد بنجاح']);
    }
}
