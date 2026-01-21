<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\admin\MainSpecilization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class MainSpecilizationController extends Controller
{
    
    
          public function create()
    {
        return view('admin.main_specilizations.index');
    }
    
    public function index()
    {
        return response()->json(MainSpecilization::all());
    }
    
    
    public function specilizations_for_mobile()
    {
        return response()->json(MainSpecilization::all());
    }
    
    
    public function fetchAllPermissions()
    {
        return response()->json(MainSpecilization::all());
    }
    public function fetchAllSpecilizations()
    {
        return response()->json(MainSpecilization::all());
    }
    
    


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'specilization_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json(['errors' => $validator->errors()], 422)
            );
        }

        // منع التكرار
        if (MainSpecilization::whereRaw('LOWER(specilization_name) = ?', [strtolower($request->specilization_name)])->exists()) {
            throw new HttpResponseException(
                response()->json(['errors' => ['specilization_name' => ['هذا التخصص موجود بالفعل.']]], 422)
            );
        }

        $spec = MainSpecilization::create($request->all());
        return response()->json($spec, 201);
    }



    public function show($id)
    {
        $spec = MainSpecilization::find($id);
        if (!$spec) {
            throw new HttpResponseException(response()->json(['error' => 'Not Found'], 404));
        }

        return response()->json($spec);
    }

    public function update(Request $request, $id)
    {
        $spec = MainSpecilization::find($id);
        if (!$spec) {
            throw new HttpResponseException(response()->json(['error' => 'Not Found'], 404));
        }

        $validator = Validator::make($request->all(), [
            'specilization_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
        }

        $spec->update($request->all());
        return response()->json($spec);
    }

    public function destroy($id)
    {
        $spec = MainSpecilization::find($id);
        if (!$spec) {
            throw new HttpResponseException(response()->json(['error' => 'Not Found'], 404));
        }

        $spec->delete();
        return response()->json([
            'message' => 'Deleted successfully',
            'status' => true
        ]);
    }
}
