<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\admin\SubPermission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class SubPermissionController extends Controller
{
    public function index()
    {
        return response()->json(SubPermission::all());
    }

 public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'sub_permission_name' => 'required|string|unique:sub_permissions,sub_permission_name',
        'description' => 'nullable|string',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'errors' => $validator->errors()
        ], 422));
    }

    $permission = SubPermission::create($request->only('sub_permission_name', 'description'));

    return response()->json($permission, 201);
}

    public function show($id)
    {
        $permission = SubPermission::find($id);

        if (!$permission) {
            throw new HttpResponseException(response()->json([
                'message' => 'الإذن غير موجود.',
                'status' => false
            ], 404));
        }

        return response()->json($permission);
    }


    public function update(Request $request, $id)
    {
        $permission = SubPermission::findOrFail($id);

        $request->validate([
            'sub_permission_name' => 'required|string|unique:sub_permissions,sub_permission_name,' . $permission->id,
            'description' => 'nullable|string',
        ]);

        $permission->update($request->only('sub_permission_name', 'description'));

        return response()->json($permission);
    }

    public function destroy($id)
    {
        $permission = SubPermission::findOrFail($id);
        $permission->delete();

        return response()->json([
            'message' => 'تم حذف الإذن بنجاح.',
            'status' => true,
            'id' => $id,
        ], 200);
    }

}
