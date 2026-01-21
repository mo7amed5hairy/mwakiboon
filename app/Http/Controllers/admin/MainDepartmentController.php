<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\admin\MainDepartment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class MainDepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     
     
       public function create()
    {
        return view('admin.main_departments.index');
    }
  
    public function index()
    {
        return response()->json(MainDepartment::all());
    }
    public function fetchAllDepartments()
    {
        return response()->json(MainDepartment::all());
    }
    

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'department_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json(['errors' => $validator->errors()], 422)
            );
        }

        // تحقق من وجود اسم القسم مسبقًا (بشكل غير حساس لحالة الحروف)
        $existing = MainDepartment::whereRaw('LOWER(department_name) = ?', [strtolower($request->department_name)])
            ->withTrashed() // لو فيه soft deletes
            ->first();

        if ($existing) {
            return response()->json([
                'status' => false,
                'message' => 'هذا الاسم موجود بالفعل.',
            ], 409);
        }

        $employeeId = Auth::user()->employee_id;

        $department = MainDepartment::create([
            'department_name' => $request->department_name,
            'added_by' => $employeeId,
        ]);

        return response()->json($department, 201);
    }


    public function show($id)
    {
        $department = MainDepartment::find($id);
        if (!$department) {
            return response()->json([
                'error' => 'Department not found.',
                'status' => false
            ], 404);
        }

        return response()->json($department);
    }

    public function update(Request $request, $id)
    {
        $department = MainDepartment::find($id);

        if (!$department) {
            return response()->json([
                'error' => 'Department not found.',
                'status' => false
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'department_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json([
                    'errors' => $validator->errors(),
                    'status' => false
                ], 422)
            );
        }

        $department->update([
            'department_name' => $request->department_name,
            'added_by' => Auth::user()->employee_id,
        ]);

        return response()->json($department);
    }

    public function destroy($id)
    {
        $department = MainDepartment::find($id);
        if (!$department) {
            return response()->json([
                'error' => 'Department not found.',
                'status' => false
            ], 404);
        }

        $department->delete();
        return response()->json([
            'message' => 'Department deleted successfully.',
            'status' => true
        ]);
    }
}
