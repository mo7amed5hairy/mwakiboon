<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\user\DietType;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class DietTypeController extends Controller
{

    public function index()
    {
        $clinic_id = Auth::user()->clinic_id;

        $dietTypes = DietType::where('clinic_id', $clinic_id)->get();

        return response()->json(['status' => 1, 'data' => $dietTypes]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $clinic_id = Auth::user()->clinic_id;

        $dietType = DietType::create([
            'clinic_id' => $clinic_id,
            'name' => $request->name,
        ]);

        return response()->json(['status' => 1, 'message' => 'تمت الإضافة بنجاح', 'id' => $dietType->id]);
    }

    public function update(Request $request, $id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $dietType = DietType::where('id', $id)
            ->where('clinic_id', $clinic_id)
            ->first();

        if (!$dietType) {
            return response()->json(['status' => 0, 'message' => 'لم يتم العثور على السجل']);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $dietType->update(['name' => $request->name]);

        return response()->json(['status' => 1, 'message' => 'تم التحديث بنجاح']);
    }

    public function destroy($id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $dietType = DietType::where('id', $id)
            ->where('clinic_id', $clinic_id)
            ->first();

        if (!$dietType) {
            return response()->json(['status' => 0, 'message' => 'لم يتم العثور على السجل']);
        }

        $dietType->delete();

        return response()->json(['status' => 1, 'message' => 'تم الحذف بنجاح']);
    }
}
