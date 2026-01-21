<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Models\user\SubStore;
use App\Models\admin\Employee;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\admin\MainDepartment;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmployeeController extends Controller
{







    // public function store(Request $request)
    // {
    //     try {
    //         $rules = [
    //             'department_id' => 'required|exists:main_departments,id',
    //             'is_dr' => 'nullable|in:0,1',
    //             'title' => 'nullable|in:DR,MR',
    //             'name' => 'required|string|max:255',
    //             'job' => 'required|string|max:255',
    //             'gender' => 'required|in:male,female',
    //             'commision' => 'required|numeric',
    //             'address' => 'nullable|string|max:255',
    //             'email_employee' => 'required|email',
    //             'mobile' => 'nullable|string|max:255',
    //             'salary' => 'nullable|numeric',
    //             'duty_start_date' => 'required|date_format:H:i',
    //             'duty_end_date' => 'required|date_format:H:i|after:duty_start_date',
    //             'join_date' => 'nullable|date',
    //             'nationality' => 'nullable|string|max:255',
    //             'martial_status' => 'nullable|string|max:255',
    //             'email_user' => 'required|email|unique:users,email',
    //             'password' => 'required|string|min:6',
    //             'is_admin_employee' => 'nullable|in:0,1',
    //             'is_admin_user' => 'nullable|in:0,1',
    //             'sub_store_id' => 'nullable|exists:sub_stores,id',
    //         ];

    //         // جلب اسم القسم
    //         $department = MainDepartment::find($request->department_id);

    //         // لو القسم "طبيب" لازم يملأ specialization_id
    //         if ($department && $department->department_name === 'طبيب') {
    //             $rules['specilazation_id'] = 'required|exists:main_specilizations,id';
    //         } else {
    //             $rules['specilazation_id'] = 'nullable|exists:main_specilizations,id';
    //         }

    //         $validator = Validator::make($request->all(), $rules);


    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Validation Error',
    //                 'errors' => $validator->errors()
    //             ], 422);
    //         }

    //         // تأكد أن الوقت النهاية بعد البداية فعلاً (تحسبًا للساعة 23:00 و 01:00 مثلاً)
    //         $start = Carbon::createFromFormat('H:i', $request->duty_start_date);
    //         $end = Carbon::createFromFormat('H:i', $request->duty_end_date);

    //         if ($end <= $start) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'duty_end_date must be after duty_start_date'
    //             ], 422);
    //         }

    //         // تحقق من وجود موظف بنفس رقم الموبايل في نفس العيادة
    //         $exists = Employee::where('clinic_id', Auth::user()->clinic_id)
    //             ->where('mobile', $request->mobile)
    //             ->exists();

    //         if ($exists) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'يوجد موظف بنفس رقم الهاتف في نفس العيادة بالفعل'
    //             ], 422);
    //         }


    //         // الآن خزّن البيانات بعد التحقق
    //         $employee = new Employee();
    //         $employee->clinic_id = Auth::user()->clinic_id;
    //         $employee->department_id = $request->department_id;
    //         $employee->specilazation_id = $request->specilazation_id;
    //         $employee->is_dr = (string) ($request->is_dr ?? '0');
    //         $employee->title = $request->title;
    //         $employee->name = $request->name;
    //         $employee->job = $request->job;
    //         $employee->gender = $request->gender;
    //         $employee->commision = $request->commision;
    //         $employee->address = $request->address;
    //         $employee->email = $request->email_employee;
    //         $employee->mobile = $request->mobile;
    //         $employee->salary = $request->salary;
    //         $employee->duty_start_date = $start->format('H:i');
    //         $employee->duty_end_date = $end->format('H:i');
    //         $employee->join_date = $request->join_date;
    //         $employee->nationality = $request->nationality;
    //         $employee->martial_status = $request->martial_status;
    //         // $employee->is_admin = (string) ($request->is_admin ?? '0');
    //         $employee->is_admin = (string) ($request->is_admin_employee ?? '0');
    //         $employee->sub_store_id = $request->sub_store_id;

    //         $employee->save();

    //         // Create associated user
    //         $user = new User();
    //         $user->name = $employee->name;
    //         $user->email = $request->email_user;
    //         $user->password = bcrypt($request->password);
    //         $user->clinic_id = Auth::user()->clinic_id;
    //         // $user->is_admin = (string) ($request->is_admin ?? '0');
    //         $user->is_admin = (string) ($request->is_admin_user ?? '0');
    //         $user->employee_id = $employee->id;
    //         $user->save();


    //         if ($employee->is_admin == '0') {
    //             // البحث عن أول أدمن في نفس العيادة
    //             $firstAdmin = Employee::where('clinic_id', $employee->clinic_id)
    //                 ->where('is_admin', 1)
    //                 ->orderBy('created_at', 'asc')
    //                 ->first();

    //             if ($firstAdmin) {
    //                 // جلب صلاحيات الأدمن
    //                 $adminPermissions = DB::table('employee_main_permissions')
    //                     ->where('employee_id', $firstAdmin->id)
    //                     ->where('status', 1)
    //                     ->whereNull('deleted_at')
    //                     ->get();

    //                 // نسخ الصلاحيات للموظف الجديد مع status = 0
    //                 foreach ($adminPermissions as $perm) {
    //                     DB::table('employee_main_permissions')->insert([
    //                         'employee_id' => $employee->id,
    //                         'permission_id' => $perm->permission_id,
    //                         'clinic_id' => $employee->clinic_id,
    //                         'status' => 0,
    //                         'created_at' => now(),
    //                         'updated_at' => now(),
    //                     ]);
    //                 }
    //             }
    //         }


    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Employee created successfully',
    //             'employee' => $employee
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Something went wrong',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    
    
    public function store(Request $request)
{
    try {
        $rules = [
            'department_id' => 'required|exists:main_departments,id',
            'is_dr' => 'nullable|in:0,1',
            'title' => 'nullable|in:DR,MR',
            'name' => 'required|string|max:255',
            'job' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'commision' => 'required|numeric',
            'address' => 'nullable|string|max:255',
            'email_employee' => 'required|email',
            'mobile' => 'nullable|string|max:255',
            'salary' => 'nullable|numeric',
            'duty_start_date' => 'required|date_format:H:i',
            'duty_end_date' => 'required|date_format:H:i', // حذفنا after:duty_start_date
            'join_date' => 'nullable|date',
            'nationality' => 'nullable|string|max:255',
            'martial_status' => 'nullable|string|max:255',
            'email_user' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'is_admin_employee' => 'nullable|in:0,1',
            'is_admin_user' => 'nullable|in:0,1',
            'sub_store_id' => 'nullable|exists:sub_stores,id',
        ];

        $department = MainDepartment::find($request->department_id);

        if ($department && $department->department_name === 'طبيب') {
            $rules['specilazation_id'] = 'required|exists:main_specilizations,id';
        } else {
            $rules['specilazation_id'] = 'nullable|exists:main_specilizations,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        $start = Carbon::createFromFormat('H:i', $request->duty_start_date);
        $end = Carbon::createFromFormat('H:i', $request->duty_end_date);

        // تعديل هنا لقبول الشفتات الليلية
        if ($end->equalTo($start)) {
            return response()->json([
                'status' => false,
                'message' => 'duty_end_date must be different from duty_start_date'
            ], 422);
        }

        // تحقق من وجود موظف بنفس رقم الموبايل في نفس العيادة
        $exists = Employee::where('clinic_id', Auth::user()->clinic_id)
            ->where('mobile', $request->mobile)
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'يوجد موظف بنفس رقم الهاتف في نفس العيادة بالفعل'
            ], 422);
        }

        $employee = new Employee();
        $employee->clinic_id = Auth::user()->clinic_id;
        $employee->department_id = $request->department_id;
        $employee->specilazation_id = $request->specilazation_id;
        $employee->is_dr = (string) ($request->is_dr ?? '0');
        $employee->title = $request->title;
        $employee->name = $request->name;
        $employee->job = $request->job;
        $employee->gender = $request->gender;
        $employee->commision = $request->commision;
        $employee->address = $request->address;
        $employee->email = $request->email_employee;
        $employee->mobile = $request->mobile;
        $employee->salary = $request->salary;
        $employee->duty_start_date = $start->format('H:i');
        $employee->duty_end_date = $end->format('H:i');
        $employee->join_date = $request->join_date;
        $employee->nationality = $request->nationality;
        $employee->martial_status = $request->martial_status;
        $employee->is_admin = (string) ($request->is_admin_employee ?? '0');
        $employee->sub_store_id = $request->sub_store_id;

        $employee->save();

        $user = new User();
        $user->name = $employee->name;
        $user->email = $request->email_user;
        $user->password = bcrypt($request->password);
        $user->clinic_id = Auth::user()->clinic_id;
        $user->is_admin = (string) ($request->is_admin_user ?? '0');
        $user->employee_id = $employee->id;
        $user->save();

        if ($employee->is_admin == '0') {
            $firstAdmin = Employee::where('clinic_id', $employee->clinic_id)
                ->where('is_admin', 1)
                ->orderBy('created_at', 'asc')
                ->first();

            if ($firstAdmin) {
                $adminPermissions = DB::table('employee_main_permissions')
                    ->where('employee_id', $firstAdmin->id)
                    ->where('status', 1)
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($adminPermissions as $perm) {
                    DB::table('employee_main_permissions')->insert([
                        'employee_id' => $employee->id,
                        'permission_id' => $perm->permission_id,
                        'clinic_id' => $employee->clinic_id,
                        'status' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Employee created successfully',
            'employee' => $employee
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Something went wrong',
            'error' => $e->getMessage()
        ], 500);
    }
}






    public function index()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $employees = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
                ->where('id','!=',Auth::user()->employee_id)
                ->where('clinic_id', $clinicId)
                ->get();

            $result = $employees->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'clinic_name' => $employee->clinic?->clinic_name,
                    'department_name' => $employee->MainDepartment?->department_name,
                    'specilization_name' => $employee->MainSpecilization?->specilization_name,
                    'department_id' => $employee->department_id,
                    'specilazation_id' => $employee->specilazation_id,
                    'is_dr' => $employee->is_dr,
                    'is_admin' => '0',
                    // 'title' => $employee->title,
                    'name' => $employee->name,
                    'job' => $employee->job,
                    'gender' => $employee->gender,
                    'commision' => $employee->commision,
                    'address' => $employee->address,
                    'email' => $employee->email,
                    'mobile' => $employee->mobile,
                    'salary' => $employee->salary,
                    'duty_start_date' => $employee->duty_start_date ? \Carbon\Carbon::parse($employee->duty_start_date)->format('H:i') : null,
                    'duty_end_date' => $employee->duty_end_date ? \Carbon\Carbon::parse($employee->duty_end_date)->format('H:i') : null,
                    'join_date' => $employee->join_date,
                    'nationality' => $employee->nationality,
                    'martial_status' => $employee->martial_status,
                    'created_at' => $employee->created_at,
                    'updated_at' => $employee->updated_at,
                ];
            });

            return response()->json($result);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'error' => 'Failed to fetch employees.',
                'status' => false,
                'message' => $e->getMessage()
            ], 500));
        }
    }





    public function doctorsByClinic()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $doctors = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
                ->where('is_dr', '1')
                ->where('clinic_id', $clinicId)
                ->get();

            $result = $doctors->map(function ($doctor) {
                return [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                     'specilization_name' => $doctor->MainSpecilization?->specilization_name,
                    // 'clinic_name' => $doctor->clinic?->clinic_name,
                    // 'department_name' => $doctor->MainDepartment?->department_name,
                    // 'is_dr' => $doctor->is_dr,
                    // 'title' => $doctor->title,
                    // 'job' => $doctor->job,
                    // 'gender' => $doctor->gender,
                    // 'commision' => $doctor->commision,
                    // 'address' => $doctor->address,
                    // 'email' => $doctor->email,
                    // 'mobile' => $doctor->mobile,
                    // 'salary' => $doctor->salary,
                    // 'duty_start_date' => $doctor->duty_start_date,
                    // 'duty_end_date' => $doctor->duty_end_date,
                    // 'join_date' => $doctor->join_date,
                    // 'nationality' => $doctor->nationality,
                    // 'martial_status' => $doctor->martial_status,
                    // 'created_at' => $doctor->created_at,
                    // 'updated_at' => $doctor->updated_at,
                ];
            });

            return response()->json([
                'status' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'error' => 'Failed to fetch doctors.',
                'status' => false,
                'message' => $e->getMessage()
            ], 500));
        }
    }




    public function doctorsByID(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $query = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
                ->where('is_dr', '1')
                ->where('clinic_id', $clinicId);

            if ($request->has('doctor_id')) {
                $doctor = $query->where('id', $request->doctor_id)->first();

                if (!$doctor) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Doctor not found',
                    ], 404);
                }

                return response()->json([
                    'status' => true,
                    'data' => [
                        'id' => $doctor->id,
                        'name' => $doctor->name,
                        'duty_start_time' => $doctor->duty_start_date,
                        'duty_end_time' => $doctor->duty_end_date,
                        // باقي الحقول حسب الحاجة
                    ]
                ]);
            }

            $doctors = $query->get();

            $result = $doctors->map(function ($doctor) {
                return [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    // باقي الحقول حسب الحاجة
                ];
            });

            return response()->json([
                'status' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    // public function show($id)
    // {
    //     try {
    //         $clinicId = Auth::user()->clinic_id;

    //         $employee = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
    //             ->where('clinic_id', $clinicId)
    //             ->findOrFail($id);

    //         return response()->json([
    //             'id' => $employee->id,
    //             'clinic_name' => $employee->clinic?->clinic_name,
    //             'department_name' => $employee->MainDepartment?->department_name,
    //             'specilization_name' => $employee->MainSpecilization?->specilization_name,
    //             'department_id' => $employee->department_id,
    //             'specilazation_id' => $employee->specilazation_id,
    //             'is_dr' => $employee->is_dr,
    //             'title' => $employee->title,
    //             'name' => $employee->name,
    //             'job' => $employee->job,
    //             'gender' => $employee->gender,
    //             'commision' => $employee->commision,
    //             'address' => $employee->address,
    //             'email' => $employee->email,
    //             'mobile' => $employee->mobile,
    //             'salary' => $employee->salary,
    //             'duty_start_date' => $employee->duty_start_date ? \Carbon\Carbon::parse($employee->duty_start_date)->format('H:i') : null,
    //             'duty_end_date' => $employee->duty_end_date ? \Carbon\Carbon::parse($employee->duty_end_date)->format('H:i') : null,
    //             'join_date' => $employee->join_date,
    //             'nationality' => $employee->nationality,
    //             'martial_status' => $employee->martial_status,
    //             'created_at' => $employee->created_at,
    //             'updated_at' => $employee->updated_at,
    //         ]);
    //     } catch (\Exception $e) {
    //         throw new HttpResponseException(response()->json([
    //             'error' => 'Employee not found.',
    //             'status' => false,
    //             'message' => $e->getMessage()
    //         ], 404));
    //     }
    // }
    
    
    
    
        public function show($id)
        {
            try {
                $clinicId = Auth::user()->clinic_id;
        
                $employee = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization', 'user'])
                    ->where('clinic_id', $clinicId)
                    ->findOrFail($id);
        
                $employeeData = [
                    'id'      => $employee->id,
                    'department_id'      => $employee->department_id,
                    'specilazation_id'   => $employee->specilazation_id,
                    'is_dr'              => $employee->is_dr,
                    // 'title'              => $employee->title,
                    'name'               => $employee->name,
                    'job'                => $employee->job,
                    'gender'             => $employee->gender,
                    'commision'          => $employee->commision,
                    'address'            => $employee->address,
                    // 'email_employee'     => $employee->email,
                    'mobile'             => $employee->mobile,
                    'salary'             => $employee->salary,
                    'duty_start_date'    => $employee->duty_start_date ? \Carbon\Carbon::parse($employee->duty_start_date)->format('H:i') : null,
                    'duty_end_date'      => $employee->duty_end_date ? \Carbon\Carbon::parse($employee->duty_end_date)->format('H:i') : null,
                    'join_date'          => $employee->join_date,
                    'nationality'        => $employee->nationality,
                    'martial_status'     => $employee->martial_status,
                    'email_user'         => $employee->user->email ?? null,
                    // 'is_admin_employee'  => $employee->is_admin ?? 0,
                    // 'is_admin_user'      => $employee->user->is_admin ?? 0,
                    'sub_store_id'       => $employee->sub_store_id,
                ];
        
                return response()->json([
                    'status'   => true,
                    'message'  => 'Employee data retrieved successfully',
                    'employee' => $employeeData
                ]);
            } catch (\Exception $e) {
                throw new HttpResponseException(response()->json([
                    'status'  => false,
                    'message' => 'Employee not found.',
                    'error'   => $e->getMessage()
                ], 404));
            }
        }
        
    

    public function update(Request $request, $id)
    {
        try {
            $employee = Employee::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'is_dr' => ['sometimes', 'nullable', Rule::in(['0', '1'])],
                'is_admin' => ['sometimes', 'nullable', Rule::in(['0', '1'])],
                'title' => ['sometimes', 'nullable', Rule::in(['DR', 'MR'])],
                'name' => ['sometimes', 'nullable', 'string', 'max:255'],
                'job' => ['sometimes', 'nullable', 'string', 'max:255'],
                'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
                'commision' => ['sometimes', 'nullable', 'numeric', 'min:0'],
                'address' => ['sometimes', 'nullable', 'string', 'max:255'],
                'email' => ['sometimes', 'nullable', 'email', 'max:255'],
                'mobile' => ['sometimes', 'nullable', 'string', 'max:255'],
                'salary' => ['sometimes', 'nullable', 'numeric', 'min:0'],
                'duty_start_date' => ['sometimes', 'nullable', 'date_format:H:i'],
                'duty_end_date' => ['sometimes', 'nullable', 'date_format:H:i', 'after_or_equal:duty_start_date'],
                'join_date' => ['sometimes', 'nullable', 'date'],
                'nationality' => ['sometimes', 'nullable', 'string', 'max:255'],
                'martial_status' => ['sometimes', 'nullable', 'string', 'max:255'],
                'sub_store_id' => ['sometimes', 'nullable', 'exists:sub_stores,id'],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation Error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $employee->update($request->all());

            return response()->json([
                'status' => true,
                'message' => 'Employee updated successfully',
                'data' => $employee
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }




    public function destroy($id)
    {
        try {
            $employee = Employee::findOrFail($id);
            $employee->delete();

            return response()->json(['message' => 'Employee deleted successfully']);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'error' => 'Failed to delete employee.',
                'status' => false,
                'message' => $e->getMessage()
            ], 400));
        }
    }
}
