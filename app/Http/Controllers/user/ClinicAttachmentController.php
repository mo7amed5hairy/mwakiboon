<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\ClinicAttachment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicAttachmentController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $attachments = ClinicAttachment::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get();

        $result = $attachments->map(function ($item) {
            return [
                'id' => $item->id,
                'clinic_name' => $item->clinic->clinic_name,
                'title' => $item->title,
                'attachment' => $item->attachment,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return response()->json($result, 200);
    }




    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                // حذف clinic_id من الـ validation
                'attachments' => 'nullable|array',
                'attachments.*' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx',
                'titles' => 'required|string',
            ]);

            $titlesArray = array_map('trim', explode(',', $data['titles']));

            if (count($data['attachments']) !== count($titlesArray)) {
                throw new HttpResponseException(response()->json([
                    'message' => 'عدد العناوين لا يطابق عدد الملفات.',
                    'status' => false
                ], 422));
            }

            $clinicId = Auth::user()->clinic_id;

            $saved = [];

            foreach ($data['attachments'] as $index => $file) {
                $title = $titlesArray[$index] ?? null;
                if (!$title) {
                    throw new HttpResponseException(response()->json([
                        'message' => 'عنوان المرفق مفقود للملف رقم ' . ($index + 1),
                        'status' => false
                    ], 422));
                }

                $path = $file->store('clinic_attachments', 'public');

                $saved[] = ClinicAttachment::create([
                    'clinic_id' => $clinicId,
                    'title' => $title,
                    'attachment' => $path,
                ]);
            }

            return response()->json([
                'message' => 'تم حفظ المرفقات بنجاح',
                'status' => true,
                'data' => $saved,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }
    }




    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'attachments' => 'sometimes|array',
                'attachments.*' => 'sometimes|file|mimes:jpg,jpeg,png,pdf,doc,docx',
                'titles' => 'sometimes|string',
            ]);

            $attachmentRecord = ClinicAttachment::where('id', $id)
                ->where('clinic_id', Auth::user()->clinic_id)
                ->first();

            if (!$attachmentRecord) {
                return response()->json([
                    'message' => 'المرفق غير موجود أو لا يتبع العيادة.',
                    'status' => false
                ], 404);
            }

            // تحديث العنوان لو موجود
            if (isset($data['titles'])) {
                $attachmentRecord->title = trim($data['titles']);
            }

            // تحديث المرفق لو فيه ملف جديد
            if (isset($data['attachments'][0])) {
                $file = $data['attachments'][0];
                $path = $file->store('clinic_attachments', 'public');

                // حذف الملف القديم (اختياري)
                if ($attachmentRecord->attachment && Storage::disk('public')->exists($attachmentRecord->attachment)) {
                    Storage::disk('public')->delete($attachmentRecord->attachment);
                }

                $attachmentRecord->attachment = $path;
            }

            $attachmentRecord->save();

            return response()->json([
                'message' => 'تم تعديل المرفق بنجاح',
                'status' => true,
                'data' => $attachmentRecord,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors(),
                'status' => false
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء تعديل المرفق',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }
    }





    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $attachment = ClinicAttachment::with('clinic:id,clinic_name')->find($id);

        if (!$attachment || $attachment->clinic_id != $clinicId) {
            throw new HttpResponseException(response()->json([
                'message' => 'المرفق غير موجود',
                'status' => false
            ], 404));
        }

        $result = [
            'id' => $attachment->id,
            'clinic_name' => $attachment->clinic->clinic_name,
            'title' => $attachment->title,
            'attachment' => $attachment->attachment,
            'created_at' => $attachment->created_at,
            'updated_at' => $attachment->updated_at,
        ];

        return response()->json($result, 200);
    }



    public function soft_delete($id)
    {
        try {
            $attachment = ClinicAttachment::find($id);

            if ($attachment) {
                // حذف الملف من التخزين
                if ($attachment->attachment && Storage::disk('public')->exists($attachment->attachment)) {
                    Storage::disk('public')->delete($attachment->attachment);
                }

                $attachment->delete();
            }

            return response()->json([
                'message' => 'تم الحذف بنجاح',
                'status' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'فشل في الحذف',
                'status' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function destroy($clinicId)
    {
        try {
            $attachments = ClinicAttachment::where('clinic_id', $clinicId)->get();

            foreach ($attachments as $attachment) {
                // حذف الملف من التخزين
                if ($attachment->attachment && Storage::disk('public')->exists($attachment->attachment)) {
                    Storage::disk('public')->delete($attachment->attachment);
                }

                // حذف السجل من قاعدة البيانات بشكل دائم
                $attachment->forceDelete();
            }

            return response()->json([
                'message' => 'تم حذف المرفقات بنجاح.',
                'status' => true
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء الحذف.',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
