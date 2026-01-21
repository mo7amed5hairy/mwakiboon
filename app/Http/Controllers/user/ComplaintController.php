<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\Complaint;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\user\ComplaintResource;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ComplaintController extends Controller
{
    public function index()
    {
        return ComplaintResource::collection(Complaint::latest()->get());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|unique:complaints,name',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
        }

        $complaint = Complaint::create($request->only('name'));

        return new ComplaintResource($complaint);
    }

  public function show($id)
{
    try {
        $complaint = Complaint::findOrFail($id);
        return new ComplaintResource($complaint);
    } catch (ModelNotFoundException $e) {
        throw new HttpResponseException(response()->json([
            'error' => 'الشكوى غير موجودة'
        ], 404));
    }
}

public function update(Request $request, $id)
{
    try {
        $complaint = Complaint::findOrFail($id);
    } catch (ModelNotFoundException $e) {
        throw new HttpResponseException(response()->json([
            'error' => 'الشكوى غير موجودة'
        ], 404));
    }

    $validator = Validator::make($request->all(), [
        'name' => 'required|string|unique:complaints,name,' . $id,
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    }

    $complaint->update($request->only('name'));

    return new ComplaintResource($complaint);
}

public function destroy($id)
{
    try {
        $complaint = Complaint::findOrFail($id);
    } catch (ModelNotFoundException $e) {
        throw new HttpResponseException(response()->json([
            'error' => 'الشكوى غير موجودة'
        ], 404));
    }

    $complaint->delete();

    return response()->json(['message' => 'تم الحذف بنجاح']);
}
}