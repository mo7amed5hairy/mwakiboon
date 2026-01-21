<?php

namespace App\Http\Controllers\user;


use App\Models\User;
use Illuminate\Support\Str;
use App\Models\admin\Clinic;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\admin\ClinicsDepartment;
use App\Models\admin\MainSpecilization;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\ClinicsSpecilization;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class UserClinicController extends Controller
{




    public function show()
    {
        $clinicId = Auth::user()->clinic_id;

        $clinic = Clinic::find($clinicId);

        if (!$clinic) {
            return response()->json([
                'status' => false,
                'message' => 'العيادة غير موجودة',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'clinic' => [
                'id' => $clinic->id,
                'clinic_name' => $clinic->clinic_name,
                'description' => $clinic->description,
                'address' => $clinic->address,
                'mobile' => $clinic->mobile,
                'logo' => $clinic->logo,
                'landline' => $clinic->landline,
                'email' => $clinic->email,
                'created_at' => $clinic->created_at,
                'updated_at' => $clinic->updated_at,
            ]
        ]);
    }



      public function update(Request $request)
        {
            $clinicId = Auth::user()->clinic_id;
            $clinic = Clinic::find($clinicId);
    
            if (!$clinic) {
                return response()->json([
                    'message' => 'Clinic not found',
                    'status' => false,
                ], 404);
            }
    
            if ($request->hasFile('logo')) {
                // حذف القديم لو موجود
                if ($clinic->logo && Storage::disk('public')->exists($clinic->logo)) {
                    Storage::disk('public')->delete($clinic->logo);
                }
    
                // رفع الصورة الجديدة
                $logoPath = $request->file('logo')->store('clinics', 'public');
                $clinic->logo = $logoPath;
            } else {
                Log::info('No logo file found in request');
            }
    
            // الحقول الأخرى
            $clinic->clinic_name = $request->clinic_name ?? $clinic->clinic_name;
            $clinic->description = $request->description ?? $clinic->description;
            $clinic->address = $request->address ?? $clinic->address;
            $clinic->landline = $request->landline ?? $clinic->landline;
            $clinic->mobile = $request->mobile ?? $clinic->mobile;
            $clinic->email = $request->email ?? $clinic->email;
            $clinic->slot_interval = $request->slot_interval ?? 15;
    
            $clinic->save();
    
            return response()->json([
                'message' => 'Clinic updated successfully',
                'status' => true,
                'clinic' => $clinic,
            ]);
        }



    public function softDelete($id)
    {
        $clinic = Clinic::find($id);

        if (!$clinic) {
            throw new HttpResponseException(response()->json([
                'message' => 'Clinic not found',
                'status' => false,
            ], 404));
        }

        // تحقق من صلاحية المستخدم
        if ($clinic->id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'Unauthorized: You cannot delete this clinic',
                'status' => false,
            ], 403));
        }

        $clinic->delete();

        throw new HttpResponseException(response()->json([
            'message' => 'Clinic soft-deleted successfully',
            'status' => true,
        ], 200));
    }


    public function destroy($id)
    {
        $clinic = Clinic::withTrashed()->find($id);

        if (!$clinic) {
            throw new HttpResponseException(response()->json([
                'message' => 'Clinic not found',
                'status' => false,
            ], 404));
        }

        // تحقق من صلاحية المستخدم
        if ($clinic->id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'Unauthorized: You cannot permanently delete this clinic',
                'status' => false,
            ], 403));
        }

        if ($clinic->logo && Storage::disk('public')->exists($clinic->logo)) {
            Storage::disk('public')->delete($clinic->logo);
        }

        $clinic->forceDelete();

        throw new HttpResponseException(response()->json([
            'message' => 'Clinic permanently deleted',
            'status' => true,
        ], 200));
    }
}
