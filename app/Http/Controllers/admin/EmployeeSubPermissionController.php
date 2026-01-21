<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\MainPermission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\admin\EmployeeSubPermission;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmployeeSubPermissionController extends Controller
{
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
        $permissions = EmployeeSubPermission::with(['subPermission', 'employee'])
            ->where('employee_id', $id)
            ->get();

        if ($permissions->isEmpty()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Employee not found or has no sub-permissions',
                'status' => false
            ], 404));
        }

        $employee = $permissions->first()->employee;

        $permissionList = $permissions->map(function ($perm) {
            return [
                'permission_id' => $perm->sub_permission_id,
                'sub_permission_name' => optional($perm->subPermission)->sub_permission_name,
            ];
        });

        $result = [
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'sub_permissions' => $permissionList,
        ];

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }


    // Update the specified resource in storage.



public function update(Request $request, $employeeId)
{
    // Validate the incoming permission_ids
    $validator = Validator::make($request->all(), [
        'sub_permission_ids' => 'required|array|min:1',
        'sub_permission_ids.*' => 'integer|exists:sub_permissions,id',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422));
    }

    // Retrieve employee and ensure clinic_id exists
    $employee = EmployeeSubPermission::where('employee_id', $employeeId)->first();
    if (!$employee || !$employee->clinic_id) {
        return response()->json([
            'message' => 'Employee not found or missing clinic ID',
        ], 404);
    }

    $clinicId = $employee->clinic_id;
    $newPermissionIds = array_unique($validator->validated()['sub_permission_ids']);

    // Get current permissions
    $currentPermissionIds = EmployeeSubPermission::where('employee_id', $employeeId)
        ->where('clinic_id', $clinicId)
        ->pluck('sub_permission_id')
        ->toArray();

    $toAdd = array_diff($newPermissionIds, $currentPermissionIds);
    $duplicateIds = array_intersect($newPermissionIds, $currentPermissionIds);
    $added = [];

    foreach ($toAdd as $permId) {
        EmployeeSubPermission::create([
            'employee_id' => $employeeId,
            'clinic_id' => $clinicId,
            'sub_permission_id' => $permId,
        ]);
        $added[] = $permId;
    }

    $response = [
        'message' => count($duplicateIds)
            ? 'Permissions updated. Some were skipped due to duplication.'
            : 'Permissions updated successfully.',
        'added_sub_permission_ids' => $added,
    ];

    if (!empty($duplicateIds)) {
        $response['skipped_duplicate_sub_permission_ids'] = array_values($duplicateIds);
    }

    return response()->json($response);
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