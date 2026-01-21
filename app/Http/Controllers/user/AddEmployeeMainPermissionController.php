<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use App\Events\ProductExpired;
use App\Models\admin\Employee;
use Illuminate\Support\Facades\DB;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\admin\MainPermission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Events\EmployeePermissionsFetched;
use App\Models\admin\EmployeeSubPermission;
use App\Models\admin\EmployeeMainPermission;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddEmployeeMainPermissionController extends Controller
{





    // Display a listing of the resource.
    public function index()
    {
        $permissions = EmployeeMainPermission::with(['permission', 'employee', 'clinic'])
            ->where('clinic_id', Auth::user()->clinic_id)
            ->get();

        return response()->json([
            'data' => $permissions,
            'status' => true
        ]);
    }




    //اضافة صلاحيات اساسية لموظف




    public function store(Request $request)
    {
        try {
            $request->validate([
                'employee_id' => 'required|exists:employees,id',
                'permission_ids' => 'required|array',
                'permission_ids.*' => 'exists:main_permissions,id',
                'status' => 'nullable|in:0,1',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل التحقق من صحة البيانات.',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        try {
            $employeeId = $request->employee_id;
            $clinicId = Auth::user()->clinic_id;
            $permissionIds = $request->permission_ids;
            $status = $request->status; // ممكن تبقى null أو 0 أو 1

            $inserted = 0;

            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('employee_main_permissions')
                    ->where('employee_id', $employeeId)
                    ->where('clinic_id', $clinicId)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (!$exists) {
                    DB::table('employee_main_permissions')->insert([
                        'employee_id' => $employeeId,
                        'clinic_id' => $clinicId,
                        'permission_id' => $permissionId,
                        'status' => $status, // ممكن تكون null
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $inserted++;
                }
            }

            try {
                event(new ProductExpired(
                    'employee',            // اسم القناة: employee.{employeeId}
                    $employeeId,           // ID الموظف
                    'permission',          // نوع البايلود
                    [
                        'count' => 1,
                        'notifications' => [
                            NotificationHelper::make(
                                'permission',
                                'تم اضافة صلاحيات الموظف',
                                "تم اضافة صلاحيات الموظف رقم {$employeeId}"
                            )
                        ]
                    ],
                    'permission.updated'   // 👈 اسم الحدث اللي هيوصل للفرونت
                ));
            } catch (\Throwable $e) {
                Log::error('Pusher event failed: ' . $e->getMessage());
            }


            return response()->json([
                'status' => true,
                'message' => $inserted > 0
                    ? 'تم إضافة الصلاحيات بنجاح.'
                    : 'الصلاحيات موجودة بالفعل ولم يتم إضافة شيء جديد.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء الحفظ.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }





    // Display the specified resource.
    // public function show(Request $request, $id)
    // {
    //     $lang = $request->query('lang', 'ar'); // لو مبعتش lang يرجع ar

    //     // Get employee info
    //     $employee = Employee::find($id);
    //     if (!$employee || $employee->clinic_id != Auth::user()->clinic_id) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Employee not found',
    //             'status' => false
    //         ], 404));
    //     }

    //     // Get all main permissions
    //     $allPermissions = MainPermission::all();

    //     // Get existing employee permissions from pivot table
    //     $employeePermissions = EmployeeMainPermission::where('employee_id', $id)->get()->keyBy('permission_id');

    //     // Merge all permissions with status info
    //     $permissionsWithStatus = $allPermissions->map(function ($perm) use ($employeePermissions, $lang) {
    //         $decodedName = json_decode($perm->permission_name, true);

    //         return [
    //             'permission_id' => $perm->id,
    //             'permission_name' => $decodedName[$lang] ?? $decodedName['ar'] ?? '',
    //             'permession_code' => $decodedName['en'] ?? '',
    //             'status' => optional($employeePermissions->get($perm->id))->status,
    //         ];
    //     });

    //     $result = [
    //         'employee_id' => $employee->id,
    //         'employee_name' => $employee->name,
    //         'permissions' => $permissionsWithStatus,
    //     ];



    //     return response()->json([
    //         'status' => true,
    //         'data' => $result,
    //     ]);
    // }






public function show(Request $request, $id)
{
    $lang = $request->query('lang', 'ar'); // اللغة الافتراضية

    // جلب بيانات الموظف
    $employee = Employee::find($id);
    if (!$employee || $employee->clinic_id != Auth::user()->clinic_id) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Employee not found',
        ], 404));
    }

    // جلب جميع صلاحيات الموظف + معلوماتها من جدول main_permissions
    $allPermissions = EmployeeMainPermission::where('employee_main_permissions.employee_id', $id)
        ->join('main_permissions', 'employee_main_permissions.permission_id', '=', 'main_permissions.id')
        ->select(
            'employee_main_permissions.permission_id',
            'employee_main_permissions.status',
            'main_permissions.permission_name',
        )
        ->get();

    // جلب صلاحيات الموظف (لتحديد حالة التفعيل)
    $employeePermissions = EmployeeMainPermission::where('employee_id', $id)
        ->get()
        ->keyBy('permission_id');

    // تجهيز الرسبونس
    $permissionsWithStatus = $allPermissions->map(function ($perm) use ($employeePermissions, $lang) {
        $decodedName = json_decode($perm->permission_name, true);

        // لو JSON متخزن كنص (double encoded)
        if (is_string($decodedName)) {
            $decodedName = json_decode($decodedName, true);
        }

        // fallback لو فشل الفك
        if (!is_array($decodedName)) {
            $decodedName = [
                'ar' => $perm->permission_name,
                'en' => $perm->permession_code,
            ];
        }

        return [
            'permission_id' => $perm->permission_id,
            'permission_name' => $decodedName[$lang] ?? $decodedName['ar'] ?? '',
            'permession_code' => $decodedName['en'] ?? '',
            'status' => optional($employeePermissions->get($perm->permission_id))->status ?? $perm->status ?? 0,
        ];
    });

    $result = [
        'employee_id' => $employee->id,
        'employee_name' => $employee->name,
        'permissions' => $permissionsWithStatus,
    ];

    return response()->json([
        'status' => true,
        'data' => $result,
    ]);
}









    // public function update(Request $request, $employeeId)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'permissions' => 'required|array|min:1',
    //         'permissions.*.permission_id' => 'required|integer|exists:main_permissions,id',
    //         'permissions.*.status' => 'required|in:0,1',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Validation failed',
    //             'status' => false,
    //             'errors' => $validator->errors(),
    //         ], 422));
    //     }

    //     $data = $validator->validated();

    //     $employee = Employee::find($employeeId);
    //     if (!$employee || !$employee->clinic_id) {
    //         return response()->json([
    //             'message' => 'Employee not found or missing clinic ID',
    //             'status' => false
    //         ], 404);
    //     }

    //     $clinicId = $employee->clinic_id;

    //     // صلاحيات الموظف الحالية كمصفوفة [permission_id => record]
    //     $existingPermissions = EmployeeMainPermission::where('employee_id', $employeeId)
    //         ->where('clinic_id', $clinicId)
    //         ->get()
    //         ->keyBy('permission_id');

    //     $added = [];
    //     $updated = [];

    //     foreach ($data['permissions'] as $item) {
    //         $permId = $item['permission_id'];
    //         $status = $item['status'];

    //         if ($existingPermissions->has($permId)) {
    //             $record = $existingPermissions[$permId];

    //             if ($record->status != $status) {
    //                 $record->update(['status' => $status]);
    //                 $updated[] = $permId;
    //             }
    //         } else {
    //             EmployeeMainPermission::create([
    //                 'employee_id' => $employeeId,
    //                 'clinic_id' => $clinicId,
    //                 'permission_id' => $permId,
    //                 'status' => $status,
    //             ]);
    //             $added[] = $permId;
    //         }
    //     }

    //     return response()->json([
    //         'message' => 'Permissions processed successfully',
    //         'status' => true,
    //         'added' => $added,
    //         'updated' => $updated,
    //     ]);
    // }




    // تعديل كل الصلاحيات اساسية وفرعية
    // public function update(Request $request, $employeeId)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'permissions' => 'sometimes|array|min:1',
    //         'permissions.*.permission_id' => 'required_with:permissions|integer|exists:main_permissions,id',
    //         'permissions.*.status' => 'required_with:permissions|in:0,1',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Validation failed',
    //             'status' => false,
    //             'errors' => $validator->errors(),
    //         ], 422));
    //     }

    //     $data = $validator->validated();

    //     // الحصول على الموظف وعيادته
    //     $employee = Employee::find($employeeId);
    //     if (!$employee || !$employee->clinic_id) {
    //         return response()->json([
    //             'message' => 'Employee not found or missing clinic ID',
    //             'status' => false
    //         ], 404);
    //     }

    //     $clinicId = $employee->clinic_id;

    //     // ========== التعامل مع الصلاحيات الأساسية فقط ==========
    //     $mainAdded = $mainUpdated = $mainUnchanged = [];

    //     if (!empty($data['permissions'])) {
    //         $existingMainPermissions = EmployeeMainPermission::where('employee_id', $employeeId)
    //             ->where('clinic_id', $clinicId)
    //             ->get()
    //             ->keyBy('permission_id');

    //         foreach ($data['permissions'] as $perm) {
    //             $permId = $perm['permission_id'];
    //             $status = $perm['status'];

    //             if ($existingMainPermissions->has($permId)) {
    //                 $record = $existingMainPermissions[$permId];
    //                 if ($record->status != $status) {
    //                     $record->update(['status' => $status]);
    //                     $mainUpdated[] = $permId;
    //                 } else {
    //                     $mainUnchanged[] = $permId;
    //                 }
    //             } else {
    //                 EmployeeMainPermission::create([
    //                     'employee_id' => $employeeId,
    //                     'clinic_id' => $clinicId,
    //                     'permission_id' => $permId,
    //                     'status' => $status,
    //                 ]);
    //                 $mainAdded[] = $permId;
    //             }
    //         }
    //     }


    //     try {
    //         try {
    //             event(new ProductExpired(
    //                 'employee',            // اسم القناة: employee.{employeeId}
    //                 $employeeId,           // ID الموظف
    //                 'permission',          // نوع البايلود
    //                 [
    //                     'count' => 1,
    //                     'notifications' => [
    //                         NotificationHelper::make(
    //                             'permission',
    //                             'تم تعديل صلاحيات الموظف',
    //                             "تم تعديل صلاحيات الموظف رقم {$employeeId}"
    //                         )
    //                     ]
    //                 ],
    //                 'permission.updated'   // 👈 اسم الحدث اللي هيوصل للفرونت
    //             ));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
    //         }
    //     } catch (\Throwable $e) {
    //         Log::error('Pusher event failed: ' . $e->getMessage());
    //     }

    //     // ========== النتيجة النهائية ==========
    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم تعديل الصلاحيات الأساسية فقط بنجاح',
    //         'main_permissions' => [
    //             'added' => $mainAdded,
    //             'updated' => $mainUpdated,
    //             'unchanged' => $mainUnchanged,
    //         ],
    //     ]);
    // }





public function update(Request $request, $employeeId)
{
    // بداية اللوج
    Log::channel('daily')->info('=== EMPLOYEE PERMISSION UPDATE STARTED ===', [
        'employee_id' => $employeeId,
        'request_source' => $request->header('User-Agent'),
        'ip' => $request->ip(),
        'timestamp' => now()->toDateTimeString()
    ]);

    $validator = Validator::make($request->all(), [
        'permissions' => 'sometimes|array|min:1',
        'permissions.*.permission_id' => 'required_with:permissions|integer|exists:main_permissions,id',
        'permissions.*.status' => 'required_with:permissions|in:0,1',
    ]);

    if ($validator->fails()) {
        Log::channel('daily')->error('VALIDATION FAILED', [
            'errors' => $validator->errors()->toArray(),
            'request_data' => $request->all()
        ]);
        
        throw new HttpResponseException(response()->json([
            'message' => 'Validation failed',
            'status' => false,
            'errors' => $validator->errors(),
        ], 422));
    }

    $data = $validator->validated();
    
    // لوج للبيانات اللي جايه من الفرونت
    Log::channel('daily')->info('REQUEST DATA FROM FRONTEND', [
        'received_data' => $data,
        'raw_request' => $request->all(),
        'content_type' => $request->header('Content-Type')
    ]);

    // الحصول على الموظف وعيادته
    $employee = Employee::find($employeeId);
    if (!$employee || !$employee->clinic_id) {
        Log::channel('daily')->error('EMPLOYEE NOT FOUND', [
            'employee_id' => $employeeId,
            'employee_exists' => !is_null($employee),
            'has_clinic_id' => $employee ? !is_null($employee->clinic_id) : false
        ]);
        
        return response()->json([
            'message' => 'Employee not found or missing clinic ID',
            'status' => false
        ], 404);
    }

    $clinicId = $employee->clinic_id;
    Log::channel('daily')->info('EMPLOYEE FOUND', [
        'employee_id' => $employeeId,
        'clinic_id' => $clinicId,
        'employee_name' => $employee->name
    ]);

    // ========== التعامل مع الصلاحيات الأساسية فقط ==========
    $mainAdded = $mainUpdated = $mainUnchanged = [];

    if (!empty($data['permissions'])) {
        Log::channel('daily')->info('PROCESSING PERMISSIONS', [
            'permissions_count' => count($data['permissions']),
            'permissions_list' => $data['permissions']
        ]);

        $existingMainPermissions = EmployeeMainPermission::where('employee_id', $employeeId)
            ->where('clinic_id', $clinicId)
            ->get()
            ->keyBy('permission_id');

        Log::channel('daily')->info('EXISTING PERMISSIONS IN DB', [
            'existing_count' => $existingMainPermissions->count(),
            'existing_ids' => $existingMainPermissions->keys()->toArray()
        ]);

        foreach ($data['permissions'] as $index => $perm) {
            $permId = $perm['permission_id'];
            $status = $perm['status'];
            
            Log::channel('daily')->info("PROCESSING PERMISSION {$index}", [
                'permission_id' => $permId,
                'status' => $status,
                'exists_in_db' => $existingMainPermissions->has($permId)
            ]);

            if ($existingMainPermissions->has($permId)) {
                $record = $existingMainPermissions[$permId];
                if ($record->status != $status) {
                    $record->update(['status' => $status]);
                    $mainUpdated[] = $permId;
                    Log::channel('daily')->info("PERMISSION UPDATED", [
                        'permission_id' => $permId,
                        'old_status' => $record->getOriginal('status'),
                        'new_status' => $status
                    ]);
                } else {
                    $mainUnchanged[] = $permId;
                    Log::channel('daily')->info("PERMISSION UNCHANGED", [
                        'permission_id' => $permId,
                        'current_status' => $status
                    ]);
                }
            } else {
                EmployeeMainPermission::create([
                    'employee_id' => $employeeId,
                    'clinic_id' => $clinicId,
                    'permission_id' => $permId,
                    'status' => $status,
                ]);
                $mainAdded[] = $permId;
                Log::channel('daily')->info("PERMISSION CREATED", [
                    'permission_id' => $permId,
                    'status' => $status
                ]);
            }
        }
    } else {
        Log::channel('daily')->warning('NO PERMISSIONS IN REQUEST');
    }

    // لوج للنتيجة النهائية
    Log::channel('daily')->info('FINAL RESULT', [
        'main_added' => $mainAdded,
        'main_updated' => $mainUpdated,
        'main_unchanged' => $mainUnchanged,
        'total_processed' => count($mainAdded) + count($mainUpdated) + count($mainUnchanged)
    ]);

    // الـ Pusher events
    try {
        event(new ProductExpired(
            'employee',
            $employeeId,
            'permission',
            [
                'count' => 1,
                'notifications' => [
                    // NotificationHelper::make(...)
                ]
            ],
            'permission.updated'
        ));
        Log::channel('daily')->info('PUSHER EVENT SENT SUCCESSFULLY');
    } catch (\Throwable $e) {
        Log::channel('daily')->error('PUSHER EVENT FAILED', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    Log::channel('daily')->info('=== EMPLOYEE PERMISSION UPDATE COMPLETED ===');

    return response()->json([
        'status' => true,
        'message' => 'تم تعديل الصلاحيات الأساسية فقط بنجاح',
        'main_permissions' => [
            'added' => $mainAdded,
            'updated' => $mainUpdated,
            'unchanged' => $mainUnchanged,
        ],
    ]);
}







    public function destroy($id)
    {
        $permissions = EmployeeMainPermission::where('employee_id', $id)->get();

        if ($permissions->isEmpty()) {
            throw new HttpResponseException(response()->json([
                'message' => 'No permissions found for this employee.',
                'status' => false
            ], 404));
        }

        EmployeeMainPermission::where('employee_id', $id)->delete();

        return response()->json([
            'message' => 'All permissions for the employee deleted successfully.',
            'status' => true
        ]);
    }

    // Optional: Restore soft deleted resource (if needed)
    public function restore($id)
    {
        $permission = EmployeeMainPermission::onlyTrashed()->find($id);

        if (!$permission) {
            throw new HttpResponseException(response()->json([
                'message' => 'record not found or not deleted',
                'status' => false
            ], 404));
        }

        $permission->restore();

        return response()->json([
            'message' => 'record restored successfully',
            'status' => true,
            'data' => $permission,
        ]);
    }
}
