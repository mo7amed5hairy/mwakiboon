<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\admin\MainPermission;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class MainPermissionController extends Controller
{
    
        public function create()
    {
        return view('admin.main_permissions.index');
    }
 
    public function fetchAllPermissions(Request $request)
    {
        $permissions = MainPermission::paginate(6); // عدد العناصر في الصفحة

        $permissions->getCollection()->transform(function ($item) {
            $decodedName = json_decode($item->permission_name, true);
            return [
                'id' => $item->id,
                'permission_name' => [
                    'ar' => $decodedName['ar'] ?? '',
                    'en' => $decodedName['en'] ?? ''
                ],
                'description' => $item->description,
                'permission_value' => $item->permission_value,
            ];
        });

        return response()->json($permissions);
    }



    public function index(Request $request)
    {
        $lang = $request->query('lang', 'ar'); // لو مفيش lang في الكويري، استخدم ar كافتراضي

        $permissions = MainPermission::all()->map(function ($item) use ($lang) {
            $decoded = json_decode($item->permission_name, true);
            $item->permission_name = $decoded[$lang] ?? $decoded['ar'] ?? null;
            $item->permission_value = $item->permission_value; // إظهاره كما هو
            return $item;
        });

        return response()->json($permissions);
    }



    // public function store(Request $request)
    // {
    //     $data = $request->all();

    //     // إذا كان الإدخال مجموعة صلاحيات (batch)
    //     if (array_keys($data) === range(0, count($data) - 1)) {
    //         $createdPermissions = [];

    //         foreach ($data as $permissionData) {
    //             $validated = Validator::make($permissionData, [
    //                 'permission_name.en' => 'required|string',
    //                 'permission_name.ar' => 'required|string',
    //                 'description' => 'nullable|string',
    //                 'permission_value' => 'nullable|boolean', // 0 أو 1
    //             ]);

    //             if ($validated->fails()) {
    //                 return response()->json(['errors' => $validated->errors()], 422);
    //             }

    //             $createdPermissions[] = MainPermission::create([
    //                 'permission_name' => json_encode($permissionData['permission_name'], JSON_UNESCAPED_UNICODE),
    //                 'description' => $permissionData['description'] ?? null,
    //                 'permission_value' => $permissionData['permission_value'] ?? 0,
    //             ]);
    //         }

    //         return response()->json($createdPermissions, 201);
    //     }

    //     // إدخال فردي
    //     $validated = $request->validate([
    //         'permission_name.en' => 'required|string',
    //         'permission_name.ar' => 'required|string',
    //         'description' => 'nullable|string',
    //         'permission_value' => 'nullable|boolean', // 0 أو 1
    //     ]);

    //     $permission = MainPermission::create([
    //         'permission_name' => json_encode($request->permission_name, JSON_UNESCAPED_UNICODE),
    //         'description' => $request->description,
    //         'permission_value' => $request->permission_value ?? 0,
    //     ]);

    //     return response()->json($permission, 201);
    // }
    
    
       public function store(Request $request)
{
    $data = $request->all();

    // Batch insert
    if (array_keys($data) === range(0, count($data) - 1)) {
        $createdPermissions = [];

        foreach ($data as $permissionData) {
            $validated = Validator::make($permissionData, [
                'permission_name.en' => 'required|string',
                'permission_name.ar' => 'required|string',
                'description' => 'nullable|string',
                'permission_value' => 'nullable|boolean',
            ]);

            if ($validated->fails()) {
                return response()->json(['errors' => $validated->errors()], 422);
            }

            $permission = MainPermission::create([
                'permission_name' => json_encode($permissionData['permission_name'], JSON_UNESCAPED_UNICODE),
                'description' => $permissionData['description'] ?? null,
                'permission_value' => $permissionData['permission_value'] ?? 0,
            ]);

            // لو الصلاحية مفعلة -> نديها للموظفين اللي في employee_main_permissions و is_admin =1
            if ($permission->permission_value == 1) {
                $adminEmployees = Employee::where('is_admin', 1)
                    ->whereIn('id', function ($query) {
                        $query->select('employee_id')
                            ->from('employee_main_permissions');
                    })
                    ->get();

                foreach ($adminEmployees as $admin) {
                    EmployeeMainPermission::firstOrCreate([
                        'employee_id'   => $admin->id,
                        'clinic_id'     => $admin->clinic_id,
                        'permission_id' => $permission->id,
                    ], [
                        'status' => 1,
                    ]);
                }
            }

            $createdPermissions[] = $permission;
        }

        return response()->json($createdPermissions, 201);
    }

    // Single insert
    $validated = $request->validate([
        'permission_name.en' => 'required|string',
        'permission_name.ar' => 'required|string',
        'description' => 'nullable|string',
        'permission_value' => 'nullable|boolean',
    ]);

    $permission = MainPermission::create([
        'permission_name' => json_encode($request->permission_name, JSON_UNESCAPED_UNICODE),
        'description' => $request->description,
        'permission_value' => $request->permission_value ?? 0,
    ]);

    // لو الصلاحية مفعلة -> نديها للموظفين اللي في employee_main_permissions و is_admin =1
    if ($permission->permission_value == 1) {
        $adminEmployees = Employee::where('is_admin', '1')
            ->whereIn('id', function ($query) {
                $query->select('employee_id')
                    ->from('employee_main_permissions');
            })
            ->get();

        foreach ($adminEmployees as $admin) {
            EmployeeMainPermission::firstOrCreate([
                'employee_id'   => $admin->id,
                'clinic_id'     => $admin->clinic_id,
                'permission_id' => $permission->id,
            ], [
                'status' => 1,
            ]);
        }
    }

    return response()->json($permission, 201);
}




    public function show($id)
    {
        $permission = MainPermission::findOrFail($id);

        return response()->json([
            'id' => $permission->id,
            'permission_name' => $permission->permission_name,
            'permission_name_en' => $permission->permission_name['en'] ?? null,
            'permission_name_ar' => $permission->permission_name['ar'] ?? null,
            'description' => $permission->description,
            'permission_value' => $permission->permission_value, // الجديد فقط
        ]);
    }



    public function update(Request $request, $id)
    {
        // تحقق إن الرقم موجود في جدول main_permissions
        if (!MainPermission::where('id', $id)->exists()) {
            return response()->json([
                'message' => 'Permission not found.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'permission_name.en' => 'required|string',
            'permission_name.ar' => 'required|string',
            'description' => 'nullable|string',
            'permission_value' => 'nullable|in:0,1', // 0 أو 1 فقط
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'errors' => $validator->errors()
            ], 422));
        }

        $permission = MainPermission::find($id); // آمن لأننا تحققنا أنه موجود

        $permission->update([
            'permission_name' => json_encode($request->permission_name, JSON_UNESCAPED_UNICODE),
            'description' => $request->description,
            'permission_value' => $request->has('permission_value')
                ? $request->permission_value
                : $permission->permission_value,
        ]);

        return response()->json($permission);
    }




    public function destroy($id)
    {
        $permission = MainPermission::findOrFail($id);
        $permission->delete();

        return response()->json([
            'message' => 'تم حذف الإذن بنجاح.',
            'status' => true,
            'id' => $id,
        ], 200);
    }
}
