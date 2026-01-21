<?php

namespace App\Http\Controllers\mobile;

use App\Models\User;
use App\Models\user\Patient;
use Illuminate\Support\Str;
use App\Models\admin\Clinic;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\Appointment;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use App\Models\user\ClinicsDepartment;
use App\Models\admin\MainSpecilization;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\ClinicsSpecilization;
use App\Models\admin\EmployeeMainPermission;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Response;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;



    

class MobileClinicController extends Controller
{
  
  
  public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'clinic_name' => 'required|string|max:255',
        'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'user_name' => 'required|string|max:255|unique:users,name',
        'password' => 'required|string|min:6',
         'email' => 'nullable|email|unique:users,email', // لو عايز تخليه اختياري
        'specializations' => 'required|array',
        'specializations.*' => 'required|integer|exists:main_specilizations,id',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'errors' => $validator->errors()
        ], 422));
    }

    $validated = $validator->validated();
    
            if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');
            $paths = [];
        
            // لو الملف الواحد مش array نحوله array لتسهيل المعالجة
            if (!is_array($files)) {
                $files = [$files];
            }
        
            foreach ($files as $file) {
                $extension = $file->getClientOriginalExtension();
                $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        
                if (!in_array(strtolower($extension), $allowed)) {
                    throw new HttpResponseException(response()->json([
                        'errors' => ['attachments' => ['نوع الملف غير مدعوم.']]
                    ], 422));
                }
        
                $paths[] = $file->store('clinic_attachments', 'public');
            }
        
            // نخزن أول مرفق فقط (عشان الـ frontend مربط كده) أو كلهم بصيغة JSON
            $validated['attachments'] = count($paths) > 1 ? json_encode($paths) : $paths[0];
        }


    DB::beginTransaction();

    try {
        // إنشاء العيادة بدون اللوجو أولاً
        $clinic = Clinic::create([
            'clinic_name' => $validated['clinic_name'],
            'logo' => null,
            'attachments' => $validated['attachments'] ?? null,

        ]);

        // رفع اللوجو بعد إنشاء العيادة
        if ($request->hasFile('logo')) {
            if ($clinic->logo && Storage::disk('public')->exists($clinic->logo)) {
                Storage::disk('public')->delete($clinic->logo);
            }
        
            $logoPath = $request->file('logo')->store('clinics', 'public'); // هذا يُخزن الصورة في storage/app/public/clinics
            $clinic->logo = $logoPath;
            $clinic->save();
        
        } else {
            Log::info('No logo file found in request');
        }

        // ربط التخصصات
        foreach ($validated['specializations'] as $specId) {
            ClinicsSpecilization::create([
                'main_specilization_id' => $specId,
                'clinic_specilization_name' => MainSpecilization::find($specId)->specilization_name,
                'clinic_id' => $clinic->id,
            ]);
        }
        
                 // إنشاء الموظف
            $employee = Employee::create([
                'clinic_id' => $clinic->id,
                'department_id' => 1,
                'specilazation_id' => $validated['specializations'][0] ?? 1,
                'is_dr' => '1',
                'is_admin' => '1',
                'is_active' => '0',
                'title' => 'DR',
                'name' => $request->input('employee_name', 'موظف مؤقت'),
                'job' => 'طبيب',
                'gender' => $request->input('employee_gender', 'male'),
                'duty_start_date' => $request->input('duty_start_date', '09:00:00'),
                'duty_end_date' => $request->input('duty_end_date', '17:00:00'),
                'address' => $request->input('address', null),
                'mobile' => $request->input('mobile', null),
                'email' => $request->input('email', null),
                'join_date' => $request->input('join_date', date('Y-m-d')),
            ]);

        // إنشاء موظف
         User::create([
            'clinic_id' => $clinic->id,
            'name' => $validated['user_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']), // ✅ استخدم Hash::make بدل Crypt
             'employee_id' => $employee->id, // ✅ ربط الموظف بالمريض
            'is_admin' => '0',
        ]);


        DB::commit();

        return response()->json([
            'message' => 'تم إنشاء العيادة بنجاح',
            'status' => true,
            'data' => [
                'clinic_id' => $clinic->id,
                'clinic_name' => $clinic->clinic_name,
                'logo_url' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'user_name' => $validated['user_name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'specializations' => $clinic->specializations()->pluck('clinic_specilization_name'),
                'attachments' => $clinic->attachments ? asset('storage/' . $clinic->attachments) : null,
            ]
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();

        return response()->json([
            'message' => 'حدث خطأ أثناء إنشاء العيادة',
            'status' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
}





    public function MobileDeleteClinic(Request $request)
    {
        // 🔍 تحقق من التوكن
        $token = $request->bearerToken();
    
        if (!$token) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'التوكن غير صالح أو انتهت صلاحيته',
            ], 401));
        }
    
        $accessToken = PersonalAccessToken::findToken($token);
    
        if (!$accessToken || !$accessToken->tokenable) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'التوكن غير صالح أو انتهت صلاحيته',
            ], 401));
        }
    
        $user = $accessToken->tokenable;
    
        if (method_exists($user, 'trashed') && $user->trashed()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'التوكن غير صالح لأن المريض تم حذفه',
            ], 401));
        }
    
        // ✅ Validation لكلمة المرور
        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
        ], [
            'password.required' => 'قم بإدخال كلمة المرور',
            'password.string'   => 'كلمة المرور غير صحيحة',
        ]);
    
        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()->first(),
            ], 422));
        }
    
        // التحقق من كلمة المرور
        if (!Hash::check($request->password, $user->password)) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'كلمة المرور غير صحيحة',
            ], 403));
        }
    
        // حذف المريض Soft Delete
        $user->delete();
    
        return response()->json([
            'status' => true,
            'message' => 'تم مسح المريض بنجاح',
        ], 200);
    }
    


public function MobileDeletePatient(Request $request)
{
    $request->headers->set('Accept', 'application/json');

    try {
        // 🔍 التوكن
        $token = $request->bearerToken();
        if (!$token) throw new \Exception('التوكن غير موجود');

        $accessToken = PersonalAccessToken::findToken($token);
        if (!$accessToken) throw new \Exception('التوكن غير صالح');

        if ($accessToken->tokenable_type !== \App\Models\PatientCredential::class) {
            return response()->json([
                'status' => false,
                'message' => 'التوكن لا يخص حساب مريض'
            ], 403);
        }

        $credentialId = $accessToken->tokenable_id;

        $credential = DB::table('patient_credentials')->where('id', $credentialId)->first();
        if (!$credential) throw new \Exception('بيانات الدخول غير موجودة');

        $data = json_decode($request->getContent(), true);
        if (!$data || !isset($data['password'])) {
            return response()->json([
                'status' => false,
                'message' => 'Body الطلب فاضي أو كلمة المرور مش موجودة'
            ], 422);
        }

        if (!Hash::check($data['password'], $credential->password)) {
            return response()->json([
                'status' => false,
                'message' => 'كلمة المرور غير صحيحة'
            ], 403);
        }

        DB::beginTransaction();

        // 👤 جلب patient_id
        $patientId = DB::table('clinic_patient_credentials')
            ->where('credential_id', $credentialId)
            ->value('patient_id');

        if (!$patientId) throw new \Exception('المريض غير مرتبط بأي عيادة');

        // 🧹 حذف كل توكنات المريض
        DB::table('personal_access_tokens')
            ->where('tokenable_id', $credentialId)
            ->where('tokenable_type', \App\Models\PatientCredential::class)
            ->delete();

        // 🧹 حذف الربط مع العيادات
        DB::table('clinic_patient_credentials')
            ->where('credential_id', $credentialId)
            ->delete();

        // 🧹 حذف بيانات الدخول
        DB::table('patient_credentials')
            ->where('id', $credentialId)
            ->delete();



        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف حساب المريض بنجاح',
        ], 200);

    } catch (Throwable $e) {
        DB::rollBack();
        return response()->json([
            'status'  => false,
            'message' => 'حدث خطأ غير متوقع',
            'error'   => $e->getMessage(),
            'line'    => $e->getLine(),
            'file'    => basename($e->getFile()),
        ], 500);
    }
}



}