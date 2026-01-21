<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\LaserType;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\user\LaserTypeResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class LaserTypesController extends Controller
{
    public function index()
    {
        $plans = LaserType::latest()->get();
        return LaserTypeResource::collection($plans);
    }

    public function store(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $validator = Validator::make($request->all(), [
            'type' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json(['errors' => $validator->errors()], 422)
            );
        }

        $validated = $validator->validated();

        // Prevent redundancy (unique per clinic)
        $exists = LaserType::where('type', $validated['type'])
            ->first();

        if ($exists) {
            throw new HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => 'هذا النوع مسجل بالفعل',
                ], 409)
            );
        }

        $plan = LaserType::create([
            'clinic_id' => $clinicId,
            'type' => $validated['type'],
        ]);

        return new LaserTypeResource($plan);
    }

    public function show(LaserType $LaserType)
    {
        return new LaserTypeResource($LaserType);
    }

    public function update(Request $request, $id)
    {

        // ✅ نجيب السجل حتى لو معمول له SoftDelete
        $LaserType = LaserType::withTrashed()->find($id);

        if (!$LaserType) {
            return response()->json([
                'status' => false,
                'message' => 'السجل غير موجود'
            ], 404);
        }

        // ✅ لو السجل محذوف SoftDelete
        if ($LaserType->trashed()) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن تعديل هذا السجل لأنه محذوف (Soft Deleted).'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'type' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json([
                    'errors' => $validator->errors(),
                    'message' => 'بيانات غير صالحة',
                ], 422)
            );
        }

        $validated = $validator->validated();

        // Prevent redundancy (داخل نفس العيادة)
        $exists = LaserType::where('type', $validated['type'])
            ->where('id', '!=', $LaserType->id)
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا النوع مسجل بالفعل',
            ], 409);
        }

        $LaserType->update([
            'type' => $validated['type'],
        ]);

        return new LaserTypeResource($LaserType);
    }


    public function destroy(LaserType $laserTreatmentPlan)
    {
        $laserTreatmentPlan->delete();

        return response()->json([
            'status' => true,
            'message' => 'Treatment plan deleted successfully.'
        ]);
    }
}
