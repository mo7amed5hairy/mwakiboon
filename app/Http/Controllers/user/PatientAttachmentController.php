<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientAttachment;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PatientAttachmentController extends Controller
{
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'title' => 'required|string|max:255',
                'attachment' => 'required',
                'attachment.' => 'file|mimes:jpg,jpeg,png,pdf|max:10240',
            ]);


            $data['clinic_id'] = Auth::user()->clinic_id;
            $path = $data['attachment']->store('patient_attachments', 'public');


            // إنشاء السجل
            $attachment = PatientAttachment::create([
                'clinic_id'   => $data['clinic_id'],
                'patient_id'  => $data['patient_id'],
                'title'       => $data['title'],
                'attachment'  => $path,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'تم الحفظ بنجاح',
                'data' => [
                    'id' => $attachment->id,
                    'clinic_id' => $attachment->clinic_id,
                    'patient_id' => $attachment->patient_id,
                    'title' => $attachment->title,
                    'attachment' => $attachment->attachment,
                    'created_at' => $attachment->created_at,
                ]
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'يوجد أخطاء في البيانات المُدخلة.',
                'errors' => $e->errors()
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع.',
                'error' => $e->getMessage(),
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    public function index(Request $request)
    {
        return PatientAttachment::where('clinic_id', Auth::user()->clinic_id)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();
    }


    public function show($id)
    {
        $attachment = PatientAttachment::findOrFail($id);

        if ($attachment->clinic_id !== Auth::user()->clinic_id) {
            abort(404);
        }

        return $attachment;
    }


    public function destroy($id)
    {
        $attachment = PatientAttachment::findOrFail($id);
        $attachment->delete();

        return response()->json(['message' => 'تم الحذف بنجاح']);
    }
}
