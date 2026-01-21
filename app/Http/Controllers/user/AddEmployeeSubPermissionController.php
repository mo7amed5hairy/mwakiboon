<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use Illuminate\Support\Facades\DB;
use App\Models\admin\SubPermission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\EmployeeSubPermission;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddEmployeeSubPermissionController extends Controller
{



    public function store(Request $request)
    {
        try {
            $request->validate([
                'employee_id' => 'required|exists:employees,id',
                'sub_permission_ids' => 'required|array',
                'sub_permission_ids.*' => 'exists:sub_permissions,id',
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
            $subPermissionIds = $request->sub_permission_ids;

            $inserted = 0;

            foreach ($subPermissionIds as $subPermissionId) {
                $exists = DB::table('employee_sub_permissions')
                    ->where('employee_id', $employeeId)
                    ->where('clinic_id', $clinicId)
                    ->where('sub_permission_id', $subPermissionId)
                    ->exists();

                if (!$exists) {
                    DB::table('employee_sub_permissions')->insert([
                        'employee_id' => $employeeId,
                        'clinic_id' => $clinicId,
                        'sub_permission_id' => $subPermissionId,
                        'status' => $request->input('status'), // هنا ممكن تبعت 0 أو 1 أو تسيبها فاضية
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    $inserted++;
                }
            }

            return response()->json([
                'status' => true,
                'message' => $inserted > 0
                    ? 'تم تعيين الصلاحيات الفرعية الجديدة بنجاح للموظف.'
                    : 'الصلاحيات الفرعية موجودة بالفعل لهذا الموظف.',
            ], 200);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء تعيين الصلاحيات الفرعية.',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }



    // Display a listing of the resource.
    public function index()
    {
        $permissions = EmployeeSubPermission::with(['subPermission', 'employee', 'clinic'])->get();

        return response()->json([
            'data' => $permissions,
        ]);
    }

    // Display the specified resource.
    public function show($id)
    {
        // Get employee info
        $employee = Employee::find($id);
        if (!$employee) {
            throw new HttpResponseException(response()->json([
                'message' => 'Employee not found',
                'status' => false
            ], 404));
        }

        // Get all sub permissions
        $allSubPermissions = SubPermission::all();

        // Get existing permissions for employee from pivot table
        $employeePermissions = EmployeeSubPermission::where('employee_id', $id)->get()->keyBy('sub_permission_id');

        // Merge all sub-permissions with employee status if exists
        $subPermissionsWithStatus = $allSubPermissions->map(function ($subPerm) use ($employeePermissions) {
            $assigned = $employeePermissions->get($subPerm->id);
            return [
                'sub_permission_id' => $subPerm->id,
                'sub_permission_name' => $subPerm->sub_permission_name,
                'status' => $assigned ? $assigned->status : 0,
            ];
        });

        $result = [
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'sub_permissions' => $subPermissionsWithStatus,
        ];

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }




    // Update the specified resource in storage.



    public function update(Request $request, $employeeId)
    {
        // Validate structure of sub_permissions
        $validator = Validator::make($request->all(), [
            'sub_permissions' => 'required|array|min:1',
            'sub_permissions.*.sub_permission_id' => 'required|integer|exists:sub_permissions,id',
            'sub_permissions.*.status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $validator->errors(),
            ], 422));
        }

        // Get any employee record to fetch the clinic_id
        $employee = EmployeeSubPermission::where('employee_id', $employeeId)->first();
        if (!$employee || !$employee->clinic_id) {
            return response()->json([
                'message' => 'Employee not found or missing clinic ID',
                'status' => false
            ], 404);
        }

        $clinicId = $employee->clinic_id;
        $subPermissions = $request->input('sub_permissions');

        $currentPermissions = EmployeeSubPermission::where('employee_id', $employeeId)
            ->where('clinic_id', $clinicId)
            ->get()
            ->keyBy('sub_permission_id');

        $added = [];
        $updated = [];
        $unchanged = [];

        foreach ($subPermissions as $perm) {
            $subPermissionId = $perm['sub_permission_id'];
            $status = $perm['status'];

            if ($currentPermissions->has($subPermissionId)) {
                $existing = $currentPermissions->get($subPermissionId);
                if ($existing->status != $status) {
                    $existing->update(['status' => $status]);
                    $updated[] = $subPermissionId;
                } else {
                    $unchanged[] = $subPermissionId;
                }
            } else {
                EmployeeSubPermission::create([
                    'employee_id' => $employeeId,
                    'clinic_id' => $clinicId,
                    'sub_permission_id' => $subPermissionId,
                    'status' => $status,
                ]);
                $added[] = $subPermissionId;
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'تم التعديل بنجاح',
            'added' => $added,
            'updated' => $updated,
            'unchanged' => $unchanged,
        ]);
    }










    // Remove the specified resource from storage (soft delete).
    public function destroy($id)
    {
        $permissions = EmployeeSubPermission::where('employee_id', $id)->get();

        if ($permissions->isEmpty()) {
            return response()->json([
                'message' => 'No sub-permissions found for this employee.',
                'status' => false
            ], 404);
        }

        EmployeeSubPermission::where('employee_id', $id)->delete();

        return response()->json([
            'message' => 'Sub-permissions deleted successfully for this employee.',
            'status' => true
        ]);
    }


    // Optional: Restore soft deleted resource (if needed)
    public function restore($id)
    {
        $permission = EmployeeSubPermission::onlyTrashed()->find($id);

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
