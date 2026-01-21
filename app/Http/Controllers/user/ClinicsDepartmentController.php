<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\ClinicsDepartment;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicsDepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = ClinicsDepartment::with(['mainDepartment', 'clinic', 'addedBy'])
            ->where('clinic_id', $clinicId)
            ->latest()
            ->get();

        $departments = $data->map(function ($dept) {
            return [
                'id' => $dept->id,
                'clinic_department_name' => $dept->clinic_department_name,
                'main_department_name' => $dept->mainDepartment->department_name ?? null,
                'main_department_id' => $dept->main_department_id,
                'clinic_name' => $dept->clinic->clinic_name ?? null,
                'added_by' => $dept->addedBy->name ?? null,
                'created_at' => $dept->created_at,
                'updated_at' => $dept->updated_at,
            ];
        });

        return response()->json($departments);
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'main_department_id' => 'required|exists:main_departments,id',
            'clinic_department_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json(['errors' => $validator->errors()], 422)
            );
        }

        $clinicId = Auth::user()->clinic_id;

        $exists = ClinicsDepartment::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(clinic_department_name) = ?', [strtolower($request->clinic_department_name)])
            ->withTrashed()
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا القسم موجود بالفعل في نفس العيادة.',
            ], 409);
        }

        $department = ClinicsDepartment::create([
            'main_department_id' => $request->main_department_id,
            'clinic_department_name' => $request->clinic_department_name,
            'clinic_id' => $clinicId,
            'added_by' => Auth::user()->employee_id,
        ]);

        return response()->json($department, 201);
    }


    public function show($id)
    {
        $department = ClinicsDepartment::with(['mainDepartment', 'clinic', 'addedBy'])->find($id);

        if (
            !$department ||
            $department->clinic_id !== Auth::user()->clinic_id
        ) {
            return response()->json(['message' => 'القسم غير موجود'], 404);
        }

        return response()->json([
            'id' => $department->id,
            'clinic_department_name' => $department->clinic_department_name,
            'main_department_name' => optional($department->mainDepartment)->department_name,
            'clinic_name' => optional($department->clinic)->clinic_name,
            'added_by_name' => optional($department->addedBy)->name,
            'created_at' => $department->created_at,
            'updated_at' => $department->updated_at,
        ]);
    }



    public function update(Request $request, $id)
    {
        $department = ClinicsDepartment::find($id);
        if (!$department) {
            return response()->json(['message' => 'القسم غير موجود'], 404);
        }

        $validator = Validator::make($request->all(), [
            'main_department_id' => 'required|exists:main_departments,id',
            'clinic_department_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json(['errors' => $validator->errors()], 422)
            );
        }

        $clinic_id = Auth::user()->clinic_id;

        $exists = ClinicsDepartment::where('clinic_id', $clinic_id)
            ->whereRaw('LOWER(clinic_department_name) = ?', [strtolower($request->clinic_department_name)])
            ->where('id', '!=', $id)
            ->withTrashed()
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'اسم القسم مستخدم بالفعل في هذه العيادة.',
            ], 409);
        }

        $department->update([
            'main_department_id' => $request->main_department_id,
            'clinic_department_name' => $request->clinic_department_name,
            'clinic_id' => $clinic_id,
            'added_by' => Auth::user()->employee_id,
        ]);

        return response()->json($department);
    }

    public function destroy($id)
    {
        $department = ClinicsDepartment::find($id);
        if (!$department) {
            return response()->json(['message' => 'القسم غير موجود'], 404);
        }

        $department->delete();
        return response()->json(['message' => 'تم حذف القسم بنجاح']);
    }
}
