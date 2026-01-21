<?php

namespace App\Http\Controllers\user;

use App\Models\user\Clause;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClauseController extends Controller
{
    public function index()
    {
        $clauses = Clause::all();
        return response()->json(['status' => 1, 'data' => $clauses]);
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:clauses,name',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $clause = Clause::create(['name' => $request->name]);

            return response()->json(['status' => 1, 'message' => 'تمت الإضافة بنجاح', 'data' => $clause]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => 0,
                'message' => $e->errors() ? collect($e->errors())->first()[0] : 'بيانات غير صالحة'
            ], 422));
        }
    }

    public function show($id)
    {
        $clause = Clause::find($id);

        if (!$clause) {
            return response()->json(['status' => 0, 'message' => 'لم يتم العثور على البند']);
        }

        return response()->json(['status' => 1, 'data' => $clause]);
    }

    public function update(Request $request, $id)
    {
        try {
            $clause = Clause::find($id);

            if (!$clause) {
                return response()->json(['status' => 0, 'message' => 'البند غير موجود']);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:clauses,name,' . $id,
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $clause->update(['name' => $request->name]);

            return response()->json(['status' => 1, 'message' => 'تم التحديث بنجاح', 'data' => $clause]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => 0,
                'message' => $e->errors() ? collect($e->errors())->first()[0] : 'بيانات غير صالحة'
            ], 422));
        }
    }

    public function destroy($id)
    {
        $clause = Clause::find($id);

        if (!$clause) {
            return response()->json(['status' => 0, 'message' => 'البند غير موجود']);
        }

        $clause->delete();

        return response()->json(['status' => 1, 'message' => 'تم الحذف بنجاح']);
    }
}
