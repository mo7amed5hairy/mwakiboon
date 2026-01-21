<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\user\InsuranceCompanyAttachment;
use Illuminate\Http\Exceptions\HttpResponseException;

class InsuranceCompanyAttachmentController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $request->validate([
            'company_id' => 'required|exists:insurance_companies,id',
        ]);

        $companyId = $request->company_id;

        $attachments = InsuranceCompanyAttachment::with('clinic', 'company')
            ->where('clinic_id', $clinicId)
            ->where('company_id', $companyId) // ✅ فلتر حسب شركة التأمين
            ->get();

        $result = $attachments->map(function ($item) {
            return [
                'id' => $item->id,
                'clinic_name' => $item->clinic->clinic_name ?? null,
                'company_name' => $item->company->name ?? null,
                'title' => $item->title,
                'attachment' => $item->attachment,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $result
        ]);
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                // 'clinic_id' => 'required|exists:clinics,id', // نحذف هذا السطر
                'company_id' => 'required|exists:insurance_companies,id',
                'attachments' => 'required|array',
                'attachments.*' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:2048',
                'titles' => 'required|string', // عناوين مفصولة بفواصل
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id; // نضيف clinic_id من المستخدم

            $titlesArray = array_map('trim', explode(',', $data['titles']));

            if (count($request->file('attachments')) !== count($titlesArray)) {
                throw new HttpResponseException(response()->json([
                    'message' => 'عدد العناوين لا يساوي عدد الملفات',
                    'status' => false,
                ], 422));
            }

            foreach ($request->file('attachments') as $index => $file) {
                $path = $file->store('insurance_company_attachments', 'public');

                InsuranceCompanyAttachment::create([
                    'clinic_id' => $data['clinic_id'],
                    'company_id' => $data['company_id'],
                    'title' => $titlesArray[$index],
                    'attachment' => $path,
                ]);
            }

            return response()->json([
                'message' => 'تم رفع المرفقات بنجاح',
                'status' => true,
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء حفظ المرفقات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function update(Request $request, $id)
    {
        $attachment = InsuranceCompanyAttachment::find($id);

        if (!$attachment) {
            return response()->json(['message' => 'Attachment not found'], 404);
        }

        $request->validate([
            // 'clinic_id' => 'sometimes|exists:clinics,id', // نحذف هذا السطر
            'company_id' => 'sometimes|exists:insurance_companies,id',
            'title' => 'sometimes|string',
            'attachment' => 'sometimes|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:2048',
        ]);

        // نستخدم clinic_id من المستخدم دائماً
        $attachment->clinic_id = Auth::user()->clinic_id;

        // حذف الملف القديم لو هيبدل attachment
        if ($request->hasFile('attachment') && $attachment->attachment) {
            if (Storage::disk('public')->exists($attachment->attachment)) {
                Storage::disk('public')->delete($attachment->attachment);
            }

            $file = $request->file('attachment');
            $filePath = $file->store('insurance_attachments', 'public');
            $attachment->attachment = $filePath;
        }

        if ($request->has('company_id')) {
            $attachment->company_id = $request->company_id;
        }

        if ($request->has('title')) {
            $attachment->title = $request->title;
        }

        $attachment->save();

        return response()->json(['message' => 'تم التعديل بنجاح', 'data' => $attachment]);
    }




    public function show($id)
    {
        $attachment = InsuranceCompanyAttachment::with('clinic', 'company')->find($id);

        if (!$attachment || $attachment->clinic_id !== Auth::user()->clinic_id) {
            return response()->json(['message' => 'Attachment not found'], 404);
        }

        return response()->json([
            'id' => $attachment->id,
            'clinic_name' => $attachment->clinic->clinic_name ?? null,
            'company_name' => $attachment->company->name ?? null,
            'title' => $attachment->title,
            'attachment' => $attachment->attachment,
            'created_at' => $attachment->created_at,
            'updated_at' => $attachment->updated_at,
        ]);
    }


    public function destroy($id)
    {
        $attachment = InsuranceCompanyAttachment::withTrashed()->find($id);

        if (!$attachment) {
            return response()->json(['message' => 'Attachment not found'], 404);
        }

        // حذف الملف من التخزين إذا موجود
        if ($attachment->attachment && Storage::disk('public')->exists($attachment->attachment)) {
            Storage::disk('public')->delete($attachment->attachment);
        }

        $attachment->forceDelete(); // حذف دائم

        return response()->json(['message' => 'تم حذف المرفق نهائياً']);
    }
}
