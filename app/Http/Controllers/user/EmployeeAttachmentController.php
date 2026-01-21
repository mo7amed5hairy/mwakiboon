<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\EmployeeAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmployeeAttachmentController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $attachments = EmployeeAttachment::with('clinic', 'employee')
            ->where('clinic_id', $clinicId)
            ->get();

        $result = $attachments->map(function ($item) {
            return [
                'id' => $item->id,
                'clinic_name' => $item->clinic->clinic_name ?? null,
                'employee_name' => $item->employee->name ?? null,
                'title' => $item->title,
                'attachment' => $item->attachment,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return response()->json($result);
    }

    public function store(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id;
            if (!$clinicId) {
                return response()->json([
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                    'status' => false,
                ], 403);
            }

            $request->validate([
                // 'clinic_id' => 'required|exists:clinics,id',  // نحذف هذا السطر
                'employee_id' => 'required|exists:employees,id',
                'attachments' => 'required|array',
                'attachments.*' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:2048',
                'titles' => 'required|string', // عنوان لكل ملف مفصول بفواصل
            ]);

            $titlesArray = array_map('trim', explode(',', $request->titles));

            if (count($request->file('attachments')) !== count($titlesArray)) {
                throw new HttpResponseException(response()->json([
                    'message' => 'عدد العناوين لا يطابق عدد الملفات.',
                    'status' => false
                ], 422));
            }

            $storedAttachments = [];

            foreach ($request->file('attachments') as $index => $file) {
                $title = $titlesArray[$index];

                // Check for duplicates before storing
                $exists = EmployeeAttachment::where('clinic_id', $clinicId)
                    ->where('employee_id', $request->employee_id)
                    ->where('title', $title)
                    ->exists();

                if ($exists) {
                    throw new HttpResponseException(response()->json([
                        'message' => "المرفق بعنوان '{$title}' موجود بالفعل لهذا الموظف والعيادة.",
                        'status' => false
                    ], 409));
                }

                $path = $file->store('employee_attachments', 'public');

                $storedAttachments[] = EmployeeAttachment::create([
                    'clinic_id' => $clinicId,
                    'employee_id' => $request->employee_id,
                    'title' => $title,
                    'attachment' => $path,
                ]);
            }

            return response()->json([
                'message' => 'تم حفظ المرفقات بنجاح',
                'status' => true,
                'data' => $storedAttachments
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في البيانات',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء الحفظ',
                'status' => false,
                'error' => $e->getMessage()
            ], 500));
        }
    }





    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $attachment = EmployeeAttachment::with('clinic', 'employee')
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$attachment) {
            throw new HttpResponseException(response()->json([
                'message' => 'المرفق غير موجود',
                'status' => false
            ], 404));
        }

        return response()->json([
            'id' => $attachment->id,
            'clinic_name' => $attachment->clinic->clinic_name ?? null,
            'employee_name' => $attachment->employee->name ?? null,
            'title' => $attachment->title,    // أضفنا حقل العنوان
            'attachment' => $attachment->attachment,
            'created_at' => $attachment->created_at,
            'updated_at' => $attachment->updated_at,
        ]);
    }


    public function destroy($employeeId)
    {
        try {
            $attachments = EmployeeAttachment::where('employee_id', $employeeId)->get();

            foreach ($attachments as $attachment) {
                // حذف الملف من التخزين
                if ($attachment->attachment && Storage::disk('public')->exists($attachment->attachment)) {
                    Storage::disk('public')->delete($attachment->attachment);
                }

                // حذف السجل من قاعدة البيانات بشكل دائم
                $attachment->forceDelete();
            }

            return response()->json([
                'message' => 'تم حذف المرفقات  بنجاح.',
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
