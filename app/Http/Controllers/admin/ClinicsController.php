<?php

namespace App\Http\Controllers\admin;


use App\Models\User;
use Illuminate\Support\Str;
use App\Models\admin\Clinic;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\ClinicSchedule;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\admin\MainPermission;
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
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicsController extends Controller
{


    public function create()
    {
        // هنا ترجع الفيو الخاص بإنشاء العيادة
        return view('admin.clinics.create');
    }

    public function users_of_clinic()
    {
        // هنا ترجع المستخدمين الخاصين  بالعيادة
        return view('admin.users.clinic_users');
    }


    public function fetchClinics()
    {
        $clinics = Clinic::withTrashed()->paginate(6); // 6 عيادات في الصفحة

        $clinics->getCollection()->transform(function ($clinic) {
            return [
                'id' => $clinic->id,
                'clinic_name' => $clinic->clinic_name,
                'description' => $clinic->description,
                'address' => $clinic->address,
                'mobile' => $clinic->mobile,
                'logo' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'landline' => $clinic->landline,
                'email' => $clinic->email,
                'created_at' => $clinic->created_at,
                'updated_at' => $clinic->updated_at,
                'deleted_at' => $clinic->deleted_at, // مهم عشان نعرف soft delete
            ];
        });

        return response()->json($clinics);
    }


    public function index()
    {
        $clinics = Clinic::all()->map(function ($clinic) {
            return [
                'id' => $clinic->id,
                'clinic_name' => $clinic->clinic_name,
                'description' => $clinic->description,
                'address' => $clinic->address,
                'mobile' => $clinic->mobile,
                'logo' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'landline' => $clinic->landline,
                'email' => $clinic->email,
                'created_at' => $clinic->created_at,
                'updated_at' => $clinic->updated_at,
            ];
        });

        return response()->json([
            'clinics' => $clinics
        ]);
    }






    // public function store(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'clinic_name' => 'required|string|max:255',
    //         'description' => 'nullable|string',
    //         'address' => 'nullable|string',
    //         'mobile' => 'nullable|string',
    //         'specializations' => 'required|array',
    //         'specializations.*' => 'required|integer|exists:main_specilizations,id',
    //         'permissions' => 'nullable|array',
    //         'permissions.*' => 'integer|exists:main_permissions,id',
    //         'subpermissions' => 'nullable|array',
    //         'subpermissions.*' => 'integer|exists:sub_permissions,id',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'errors' => $validator->errors()
    //         ], 422));
    //     }

    //     $validated = $validator->validated();
        
    //     if ($request->hasFile('attachments')) {
    //         $files = $request->file('attachments');
    //         $paths = [];
        
    //         // لو الملف الواحد مش array نحوله array لتسهيل المعالجة
    //         if (!is_array($files)) {
    //             $files = [$files];
    //         }
        
    //         foreach ($files as $file) {
    //             $extension = $file->getClientOriginalExtension();
    //             $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        
    //             if (!in_array(strtolower($extension), $allowed)) {
    //                 throw new HttpResponseException(response()->json([
    //                     'errors' => ['attachments' => ['نوع الملف غير مدعوم.']]
    //                 ], 422));
    //             }
        
    //             $paths[] = $file->store('clinic_attachments', 'public');
    //         }
        
    //         // نخزن أول مرفق فقط (عشان الـ frontend مربط كده) أو كلهم بصيغة JSON
    //         $validated['attachments'] = count($paths) > 1 ? json_encode($paths) : $paths[0];
    //     }



    //     // منع التكرار: لو العيادة موجودة بالفعل بالاسم ده
    //     $existingClinic = Clinic::where('clinic_name', $validated['clinic_name'])->first();
    //     if ($existingClinic) {
    //         throw new HttpResponseException(response()->json([
    //             'errors' => [
    //                 'clinic_name' => ['هذه العيادة موجودة بالفعل.']
    //             ]
    //         ], 422));
    //     }

    //   DB::beginTransaction();

    //     try {
    //         // إنشاء العيادة
    //         $clinic = Clinic::create([
    //             'clinic_name' => $validated['clinic_name'],
    //             'description' => $validated['description'] ?? null,
    //             'address' => $validated['address'] ?? null,
    //             'mobile' => $validated['mobile'] ?? null,
    //             'logo' => null,   // قيمة dummy
    //             'landline' => null, // قيمة dummy
    //             'email' => null,    // قيمة dummy
    //             'attachments' => $validated['attachments'] ?? null,
    //             'currency_id' => $request->input('currency_id') ?? null, // 🔹 هنا ضفنا الـ foreign key
    //         ]);
        
    //         // باقي الكود كما هو بدون أي تعديل
    //         // إنشاء التخصصات
    //         foreach ($validated['specializations'] as $specId) {
    //             ClinicsSpecilization::create([
    //                 'main_specilization_id' => $specId,
    //                 'clinic_specilization_name' => MainSpecilization::find($specId)->specilization_name,
    //                 'clinic_id' => $clinic->id,
    //             ]);
    //         }
        
    //         // إنشاء الموظف
    //         $employee = Employee::create([
    //             'clinic_id' => $clinic->id,
    //             'department_id' => 1,
    //             'specilazation_id' => $validated['specializations'][0] ?? 1,
    //             'is_dr' => '1',
    //             'is_admin' => '1',
    //             'title' => 'DR',
    //             'name' => $request->input('employee_name', 'موظف مؤقت'),
    //             'job' => 'طبيب',
    //             'gender' => $request->input('employee_gender', 'male'),
    //             'duty_start_date' => $request->input('duty_start_date', '09:00:00'),
    //             'duty_end_date' => $request->input('duty_end_date', '17:00:00'),
    //             'address' => $request->input('address', null),
    //             'mobile' => $request->input('mobile', null),
    //             'email' => $request->input('email', null),
    //             'join_date' => $request->input('join_date', date('Y-m-d')),
    //         ]);
        
    //         // إدخال قسم dummy
    //         ClinicsDepartment::create([
    //             'main_department_id' => 1,
    //             'clinic_department_name' => 'قسم Admin',
    //             'clinic_id' => $clinic->id,
    //             'added_by' => $employee->id,
    //         ]);
        
    //         // إنشاء المستخدم
    //         User::create([
    //             'employee_id' => $employee->id,
    //             'clinic_id' => $clinic->id,
    //             'name' => 'USER_' . $clinic->id . '_' . $employee->id . '_' . Str::random(5),
    //             'email' => 'USER_' . $clinic->id . '_' . Str::random(6) . '@SB.com',
    //             'password' => Crypt::encryptString('123'), // تشفير قابل للفك
    //             'is_admin' => '0',
    //         ]);
        
    //         // إدخال الصلاحيات الرئيسية مع status
    //         $allPermissions = MainPermission::all();
    //         foreach ($allPermissions as $perm) {
    //             DB::table('employee_main_permissions')->insert([
    //                 'employee_id'   => $employee->id,
    //                 'permission_id' => $perm->id,
    //                 'clinic_id'     => $clinic->id,
    //                 'status'        => in_array($perm->id, $validated['permissions'] ?? []) ? 1 : 0,
    //                 'created_at'    => now(),
    //                 'updated_at'    => now(),
    //             ]);
    //         }
        
    //         // إدخال الصلاحيات الفرعية
    //         if (!empty($validated['subpermissions'])) {
    //             foreach ($validated['subpermissions'] as $subPermId) {
    //                 DB::table('employee_sub_permissions')->insert([
    //                     'employee_id' => $employee->id,
    //                     'clinic_id' => $clinic->id,
    //                     'sub_permission_id' => $subPermId,
    //                     'created_at' => now(),
    //                     'updated_at' => now(),
    //                 ]);
    //             }
    //         }
        
    //         DB::commit();
        
    //         return response()->json([
    //             'message' => 'Clinic and related data created successfully',
    //             'status' => true,
    //             'clinic_id' => $clinic->id,
    //         ], 201);
        
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Error occurred while creating clinic data',
    //             'status' => false,
    //             'error' => $e->getMessage()
    //         ], 500));
    //     }
    // }


    
    
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'clinic_name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'address' => 'nullable|string',
        'mobile' => 'nullable|string',
        'specializations' => 'required|array',
        'specializations.*' => 'required|integer|exists:main_specilizations,id',
        'permissions' => 'nullable|array',
        'permissions.*' => 'integer|exists:main_permissions,id',
        'subpermissions' => 'nullable|array',
        'subpermissions.*' => 'integer|exists:sub_permissions,id',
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
    
        $validated['attachments'] = count($paths) > 1 ? json_encode($paths) : $paths[0];
    }

    $existingClinic = Clinic::where('clinic_name', $validated['clinic_name'])->first();
    if ($existingClinic) {
        throw new HttpResponseException(response()->json([
            'errors' => [
                'clinic_name' => ['هذه العيادة موجودة بالفعل.']
            ]
        ], 422));
    }

    DB::beginTransaction();

    try {
        // إنشاء العيادة
        $clinic = Clinic::create([
            'clinic_name' => $validated['clinic_name'],
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'] ?? null,
            'mobile' => $validated['mobile'] ?? null,
            'logo' => null,
            'landline' => null,
            'email' => null,
            'attachments' => $validated['attachments'] ?? null,
            'currency_id' => $request->input('currency_id') ?? null,
        ]);

        /* =======================
           🔹 إضافة مواعيد العيادة
           ======================= */
        $days = [
            'Saturday',
            'Sunday',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
        ];

        foreach ($days as $day) {
            ClinicSchedule::create([
                'clinic_id' => $clinic->id,
                'day' => $day,
                'work_status' => $day === 'Friday' ? 'off-duty' : 'on-duty',
            ]);
        }
        /* ======================= */

        // إنشاء التخصصات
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

        ClinicsDepartment::create([
            'main_department_id' => 1,
            'clinic_department_name' => 'قسم Admin',
            'clinic_id' => $clinic->id,
            'added_by' => $employee->id,
        ]);

        User::create([
            'employee_id' => $employee->id,
            'clinic_id' => $clinic->id,
            'name' => 'USER_' . $clinic->id . '_' . $employee->id . '_' . Str::random(5),
            'email' => 'USER_' . $clinic->id . '_' . Str::random(6) . '@SB.com',
            'password' => Crypt::encryptString('123'),
            'is_admin' => '0',
        ]);

        $allPermissions = MainPermission::all();
        foreach ($allPermissions as $perm) {
            DB::table('employee_main_permissions')->insert([
                'employee_id'   => $employee->id,
                'permission_id' => $perm->id,
                'clinic_id'     => $clinic->id,
                'status'        => in_array($perm->id, $validated['permissions'] ?? []) ? 1 : 0,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        if (!empty($validated['subpermissions'])) {
            foreach ($validated['subpermissions'] as $subPermId) {
                DB::table('employee_sub_permissions')->insert([
                    'employee_id' => $employee->id,
                    'clinic_id' => $clinic->id,
                    'sub_permission_id' => $subPermId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::commit();

        return response()->json([
            'message' => 'Clinic and related data created successfully',
            'status' => true,
            'clinic_id' => $clinic->id,
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        throw new HttpResponseException(response()->json([
            'message' => 'Error occurred while creating clinic data',
            'status' => false,
            'error' => $e->getMessage()
        ], 500));
    }
}


    
    
//   public function update(Request $request, $id)
// {
//     $clinic = Clinic::find($id);
//     if (!$clinic) {
//         return response()->json(['message' => 'Clinic not found', 'status' => false], 404);
//     }

//     DB::beginTransaction();
//     try {
//         // 🔹 تحديث بيانات العيادة
//         $clinic->clinic_name = $request->clinic_name ?? $clinic->clinic_name;
//         $clinic->description = $request->description ?? $clinic->description;
//         $clinic->address = $request->address ?? $clinic->address;
//         $clinic->mobile = $request->mobile ?? $clinic->mobile;
//         $clinic->email = $request->email ?? $clinic->email;
//         $clinic->currency_id = $request->currency_id ?? $clinic->currency_id; // 🔹 إضافة تحديث العملة
//         $clinic->save();

//         // 🔹 تحديث الموظف الأساسي للعيادة (أول موظف مرتبط)
//         $employee = $clinic->employees()->first();
//         if ($employee) {
//             $employee->name = $request->employee_name ?? $employee->name;
//             $employee->gender = $request->employee_gender ?? $employee->gender;
//             $employee->duty_start_date = $request->duty_start_date ?? $employee->duty_start_date;
//             $employee->duty_end_date = $request->duty_end_date ?? $employee->duty_end_date;
//             $employee->save();

//             // 🔹 تحديث صلاحيات الأدمن وصلاحيات باقي الموظفين
//             if ($request->has('permissions')) {
//                 $newPermIds = $request->permissions; // الصلاحيات المفعّلة حالياً
//                 $allPermissions = MainPermission::pluck('id')->toArray();

//                 foreach ($allPermissions as $permId) {
//                     $status = in_array($permId, $newPermIds) ? 1 : 0;

//                     if ($status == 1) {
//                         EmployeeMainPermission::updateOrCreate(
//                             [
//                                 'employee_id'   => $employee->id,
//                                 'clinic_id'     => $clinic->id,
//                                 'permission_id' => $permId,
//                             ],
//                             [
//                                 'status' => 1,
//                             ]
//                         );

//                         $otherEmployees = Employee::where('clinic_id', $clinic->id)
//                             ->where('id', '!=', $employee->id)
//                             ->get();

//                         foreach ($otherEmployees as $emp) {
//                             EmployeeMainPermission::firstOrCreate(
//                                 [
//                                     'employee_id'   => $emp->id,
//                                     'clinic_id'     => $clinic->id,
//                                     'permission_id' => $permId,
//                                 ],
//                                 [
//                                     'status' => 0,
//                                 ]
//                             );
//                         }
//                     } else {
//                         EmployeeMainPermission::where('clinic_id', $clinic->id)
//                             ->where('permission_id', $permId)
//                             ->delete();
//                     }
//                 }
//             }
//         }

//         // 🔹 تحديث التخصصات
//         if ($request->has('specializations')) {
//             $clinic->specializations()->delete();
//             foreach ($request->specializations as $specId) {
//                 ClinicsSpecilization::create([
//                     'main_specilization_id' => $specId,
//                     'clinic_specilization_name' => MainSpecilization::find($specId)->specilization_name,
//                     'clinic_id' => $clinic->id,
//                 ]);
//             }
//         }

//         DB::commit();
//         return response()->json([
//             'message' => 'Clinic updated successfully',
//             'status' => true,
//             'clinic' => $clinic
//         ]);
//     } catch (\Exception $e) {
//         DB::rollBack();
//         return response()->json([
//             'message' => 'Error updating clinic',
//             'status' => false,
//             'error' => $e->getMessage()
//         ], 500);
//     }
// }




public function update(Request $request, $id)
{
    $clinic = Clinic::find($id);
    if (!$clinic) {
        return response()->json(['message' => 'Clinic not found', 'status' => false], 404);
    }

    DB::beginTransaction();
    try {
        // 🔹 تحديث بيانات العيادة
        $clinic->clinic_name = $request->clinic_name ?? $clinic->clinic_name;
        $clinic->description = $request->description ?? $clinic->description;
        $clinic->address = $request->address ?? $clinic->address;
        $clinic->mobile = $request->mobile ?? $clinic->mobile;
        $clinic->email = $request->email ?? $clinic->email;
        $clinic->currency_id = $request->currency_id ?? $clinic->currency_id;
        $clinic->save();

        /* ===============================
           🔹 تحديث / إنشاء مواعيد العيادة
           =============================== */
        $days = [
            'Saturday',
            'Sunday',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
        ];

        foreach ($days as $day) {
            ClinicSchedule::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'day' => $day,
                ],
                [
                    'work_status' => $day === 'Friday' ? 'off-duty' : 'on-duty',
                ]
            );
        }
        /* =============================== */

        // 🔹 تحديث الموظف الأساسي للعيادة (أول موظف مرتبط)
        $employee = $clinic->employees()->first();
        if ($employee) {
            $employee->name = $request->employee_name ?? $employee->name;
            $employee->gender = $request->employee_gender ?? $employee->gender;
            $employee->duty_start_date = $request->duty_start_date ?? $employee->duty_start_date;
            $employee->duty_end_date = $request->duty_end_date ?? $employee->duty_end_date;
            $employee->save();

            // 🔹 تحديث صلاحيات الأدمن وصلاحيات باقي الموظفين
            if ($request->has('permissions')) {
                $newPermIds = $request->permissions;
                $allPermissions = MainPermission::pluck('id')->toArray();

                foreach ($allPermissions as $permId) {
                    $status = in_array($permId, $newPermIds) ? 1 : 0;

                    if ($status == 1) {
                        EmployeeMainPermission::updateOrCreate(
                            [
                                'employee_id'   => $employee->id,
                                'clinic_id'     => $clinic->id,
                                'permission_id' => $permId,
                            ],
                            [
                                'status' => 1,
                            ]
                        );

                        $otherEmployees = Employee::where('clinic_id', $clinic->id)
                            ->where('id', '!=', $employee->id)
                            ->get();

                        foreach ($otherEmployees as $emp) {
                            EmployeeMainPermission::firstOrCreate(
                                [
                                    'employee_id'   => $emp->id,
                                    'clinic_id'     => $clinic->id,
                                    'permission_id' => $permId,
                                ],
                                [
                                    'status' => 0,
                                ]
                            );
                        }
                    } else {
                        EmployeeMainPermission::where('clinic_id', $clinic->id)
                            ->where('permission_id', $permId)
                            ->delete();
                    }
                }
            }
        }

        // 🔹 تحديث التخصصات
        if ($request->has('specializations')) {
            $clinic->specializations()->delete();
            foreach ($request->specializations as $specId) {
                ClinicsSpecilization::create([
                    'main_specilization_id' => $specId,
                    'clinic_specilization_name' => MainSpecilization::find($specId)->specilization_name,
                    'clinic_id' => $clinic->id,
                ]);
            }
        }

        DB::commit();
        return response()->json([
            'message' => 'Clinic updated successfully',
            'status' => true,
            'clinic' => $clinic
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Error updating clinic',
            'status' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}



    public function show($id)
    {
        $clinic = Clinic::with('specializations')->find($id);

        if (!$clinic) {
            return response()->json([
                'message' => 'Clinic not found',
                'status' => false,
            ], 404);
        }

        // جلب الموظف الأساسي (أول موظف)
        $employee = $clinic->employees()->first();

        if ($employee) {
            // جلب الصلاحيات الخاصة بالموظف لهذه العيادة فقط
            $permissions = $employee->employeeMainPermissions()
                ->where('clinic_id', $clinic->id)
                ->get()
                ->map(function ($perm) {
                    return [
                        'id' => $perm->id,
                        'permission_id' => $perm->permission_id,
                        'employee_id' => $perm->employee_id,
                        'clinic_id' => $perm->clinic_id,
                        'status' => $perm->status,
                        'ar' => $perm->permission->ar ?? '', // اسم الصلاحية بالعربي
                    ];
                });

            $employee->permissions = $permissions;
        }

        return response()->json([
            'status' => true,
            'clinic' => $clinic,
            'main_employee' => $employee
        ]);
    }











    // Soft Delete
    public function softDelete(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string',
        ]);
    
        $user = Auth::user(); // المستخدم الحالي
    
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'كلمة المرور غير صحيحة',
                'status' => false,
            ], 403);
        }
    
        // منع الأدمن من مسح عيادته إذا كان مرتبط بها
        if ($user->clinic_id && $user->clinic_id == $id) {
            return response()->json([
                'message' => 'لا يمكن توقيف أو مسح العيادة الخاصة بك',
                'status' => false,
            ], 403);
        }
    
        // جلب العيادة (مع التراشد لو سوفت ديليت قبل كده)
        $clinic = Clinic::withTrashed()->find($id);
        if (!$clinic) {
            return response()->json([
                'message' => 'العيادة غير موجودة',
                'status' => false,
            ], 404);
        }
    
        // ✅ أول حاجة: سوفت ديليت للعيادة
        $clinic->delete();
    
        // ✅ بعد كده: سوفت ديليت لكل المستخدمين التابعين للعيادة
        User::where('clinic_id', $id)->delete(); // ده هيعمل soft delete لأن User بيستخدم SoftDeletes
    
        return response()->json([
            'message' => 'تم توقيف العيادة وجميع المستخدمين التابعين لها بنجاح',
            'status' => true,
        ], 200);
    }
    
    
    
    public function restore(Request $request, $id)
{
    $request->validate([
        'password' => 'required|string',
    ]);

    $user = Auth::user(); // المستخدم الحالي

    if (!Hash::check($request->password, $user->password)) {
        return response()->json([
            'message' => 'كلمة المرور غير صحيحة',
            'status' => false,
        ], 403);
    }

    // منع الأدمن من إعادة تفعيل عيادته لو حابب نفس الشرط
    if ($user->clinic_id && $user->clinic_id == $id) {
        return response()->json([
            'message' => 'لا يمكن إعادة تفعيل العيادة الخاصة بك بنفسك',
            'status' => false,
        ], 403);
    }

    // جلب العيادة حتى لو soft deleted
    $clinic = Clinic::withTrashed()->find($id);
    if (!$clinic) {
        return response()->json([
            'message' => 'العيادة غير موجودة',
            'status' => false,
        ], 404);
    }

    // ✅ أول حاجة: استرجاع العيادة
    $clinic->restore();

    // ✅ بعد كده: استرجاع كل المستخدمين التابعين للعيادة
    User::withTrashed()->where('clinic_id', $id)->restore();

    return response()->json([
        'message' => 'تم إعادة تفعيل العيادة وجميع المستخدمين التابعين لها بنجاح',
        'status' => true,
    ], 200);
}



    // Hard Delete (Force Delete)
    public function destroy(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $admin = Auth::user();
        if (!Hash::check($request->password, $admin->password)) {
            return response()->json([
                'status' => false,
                'message' => 'كلمة المرور غير صحيحة'
            ], 403);
        }

        // منع الأدمن من مسح عيادته الخاصة
        if ($admin->clinic_id && $admin->clinic_id == $id) {
            return response()->json([
                'message' => 'لا يمكن مسح العيادة الخاصة بك',
                'status' => false,
            ], 403);
        }

        try {
            // تعطيل الـ foreign key checks مؤقتًا
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            // جلب كل الجداول التي فيها عمود clinic_id
            $tables = DB::select("
            SELECT TABLE_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE COLUMN_NAME = 'clinic_id' 
              AND TABLE_SCHEMA = DATABASE()
        ");

            // حذف كل الريكورد المرتبطة بالعيادة في كل جدول
            foreach ($tables as $table) {
                DB::table($table->TABLE_NAME)->where('clinic_id', $id)->delete();
            }

            // حذف العيادة نفسها نهائيًا
            $clinic = Clinic::withTrashed()->find($id);
            if ($clinic) {
                $clinic->forceDelete();
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1');

            return response()->json([
                'message' => 'تم الحذف النهائي للعيادة وكل البيانات المرتبطة بها',
                'status' => true
            ]);
        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()
            ], 400);
        }
    }
}
