<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\MainPermission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\EmployeeMainPermission;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmployeeMainPermissionController extends Controller
{
    // Display a listing of the resource.
    
    
    
        public function create()
    {
        return view('admin.employee-main-permissions.index');
    }


    public function fetchAllEmployeeMainPermissions()
    {
        $permissions = EmployeeMainPermission::with(['permission', 'employee', 'clinic'])
            ->paginate(5);

        // تعديل البيانات مع الحفاظ على الـ pagination
        $permissions->getCollection()->transform(function ($item) {
            return [
                'id' => $item->id,
                'permission_id' => $item->permission_id,
                'employee_id' => $item->employee_id,
                'clinic_id' => $item->clinic_id,
                'status' => $item->status,
                'permission_name' => optional($item->permission)->permission_name,
                'employee_name' => optional($item->employee)->name,
                'clinic_name' => optional($item->clinic)->clinic_name,
            ];
        });

        return response()->json($permissions);
    }
  

     public function index()
    {
        $permissions = EmployeeMainPermission::with(['permission', 'employee', 'clinic'])->get();

        return response()->json([
            'data' => $permissions,
            'status' => true
        ]);
    }

    // Display the specified resource.
  public function show($id)
{
    $permissions = EmployeeMainPermission::with(['permission', 'employee'])
        ->where('employee_id', $id)
        ->get();

    if ($permissions->isEmpty()) {
        throw new HttpResponseException(response()->json([
            'message' => 'Employee not found or has no permissions',
            'status' => false
        ], 404));
    }

    // استخراج بيانات الموظف مرة واحدة
    $employee = $permissions->first()->employee;

    // إعداد مصفوفة الصلاحيات في شكل key => value
    $permissionList = $permissions->map(function ($perm) {
        return [
            'permission_id' => $perm->permission_id,
            'permission_name' => optional($perm->permission)->permission_name,
        ];
    });

    $result = [
        'employee_id' => $employee->id,
        'employee_name' => $employee->name,
        'permissions' => $permissionList,
    ];

    return response()->json([
        'status' => true,
        'data' => $result,
    ]);
}


    // Update the specified resource in storage.




    // public function update(Request $request, $employeeId)
    // {
    //     // Validate the incoming permission_ids
    //     $validator = Validator::make($request->all(), [
    //         'permission_ids' => 'required|array|min:1',
    //         'permission_ids.*' => 'integer|exists:main_permissions,id',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors(),
    //         ], 422));
    //     }

    //     // Retrieve employee and ensure clinic_id exists
    //     $employee = EmployeeMainPermission::where('employee_id', $employeeId)->first();
    //     if (!$employee || !$employee->clinic_id) {
    //         return response()->json([
    //             'message' => 'Employee not found or missing clinic ID',
    //         ], 404);
    //     }

    //     $clinicId = $employee->clinic_id;
    //     $newPermissionIds = array_unique($validator->validated()['permission_ids']);

    //     // Get current permissions
    //     $currentPermissionIds = EmployeeMainPermission::where('employee_id', $employeeId)
    //         ->where('clinic_id', $clinicId)
    //         ->pluck('permission_id')
    //         ->toArray();

    //     $toAdd = array_diff($newPermissionIds, $currentPermissionIds);
    //     $toDelete = array_diff($currentPermissionIds, $newPermissionIds);

    //     // Delete removed permissions
    //     if (!empty($toDelete)) {
    //         EmployeeMainPermission::where('employee_id', $employeeId)
    //             ->where('clinic_id', $clinicId)
    //             ->whereIn('permission_id', $toDelete)
    //             ->delete();
    //     }

    //     // Add new permissions
    //     foreach ($toAdd as $permId) {
    //         if (!EmployeeMainPermission::where('employee_id', $employeeId)
    //             ->where('clinic_id', $clinicId)
    //             ->where('permission_id', $permId)
    //             ->exists()
    //         ) {
    //             EmployeeMainPermission::create([
    //                 'employee_id' => $employeeId,
    //                 'clinic_id' => $clinicId,
    //                 'permission_id' => $permId,
    //             ]);
    //         }
    //     }

    //     return response()->json([
    //         'message' => 'Permissions updated successfully',
    //         'employee_id' => $employeeId,
    //         'clinic_id' => $clinicId,
    //         'permissions' => EmployeeMainPermission::where('employee_id', $employeeId)
    //             ->where('clinic_id', $clinicId)
    //             ->pluck('permission_id'),
    //     ]);
    // }




    public function update(Request $request, $employeeId)
    {
        // Validate the incoming permission_ids
        $validator = Validator::make($request->all(), [
            'permission_ids' => 'required|array|min:1',
            'permission_ids.*' => 'integer|exists:main_permissions,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $validator->errors(),
            ], 422));
        }

        // Retrieve employee and ensure clinic_id exists
        $employee = EmployeeMainPermission::where('employee_id', $employeeId)->first();
        if (!$employee || !$employee->clinic_id) {
            return response()->json([
                'message' => 'Employee not found or missing clinic ID',
                'status' => false,
            ], 404);
        }

        $clinicId = $employee->clinic_id;
        $newPermissionIds = array_unique($validator->validated()['permission_ids']);

        // Get current permissions
        $currentPermissionIds = EmployeeMainPermission::where('employee_id', $employeeId)
            ->where('clinic_id', $clinicId)
            ->pluck('permission_id')
            ->toArray();

        $toAdd = array_diff($newPermissionIds, $currentPermissionIds);
        $duplicateIds = array_intersect($newPermissionIds, $currentPermissionIds);
        $added = [];

        foreach ($toAdd as $permId) {
            EmployeeMainPermission::create([
                'employee_id' => $employeeId,
                'clinic_id' => $clinicId,
                'permission_id' => $permId,
            ]);
            $added[] = $permId;
        }

        $response = [
            'status' => true,
            'message' => count($duplicateIds)
                ? 'Permissions updated. Some were skipped due to duplication.'
                : 'Permissions updated successfully.',
            'added_permission_ids' => $added,
        ];

        if (!empty($duplicateIds)) {
            $response['skipped_duplicate_permission_ids'] = array_values($duplicateIds);
        }

        return response()->json($response);
    }










    public function destroy($id)
    {
        $permissions = EmployeeMainPermission::where('employee_id', $id)->get();

        if ($permissions->isEmpty()) {
            throw new HttpResponseException(response()->json([
                'message' => 'No permissions found for this employee.',
            ], 404));
        }

        EmployeeMainPermission::where('employee_id', $id)->delete();

        return response()->json([
            'message' => 'All permissions for the employee deleted successfully.',
        ]);
    }

    // Optional: Restore soft deleted resource (if needed)
    public function restore($id)
    {
        $permission = EmployeeMainPermission::onlyTrashed()->find($id);

        if (!$permission) {
            throw new HttpResponseException(response()->json([
                'message' => 'record not found or not deleted',
            ], 404));
        }

        $permission->restore();

        return response()->json([
            'message' => 'record restored successfully',
            'data' => $permission,
        ]);
    }
}
