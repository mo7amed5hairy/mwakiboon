<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\LaserTreatmentPlan;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\user\LaserTreatmentPlanResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class LaserTreatmentPlanController extends Controller
{
    public function index()
    {
        $plans = LaserTreatmentPlan::latest()->get();
        return LaserTreatmentPlanResource::collection($plans);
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
        $exists = LaserTreatmentPlan::where('type', $validated['type'])
            ->first();

        if ($exists) {
            throw new HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => 'هذا النوع مسجل بالفعل',
                ], 409)
            );
        }

        $plan = LaserTreatmentPlan::create([
            'clinic_id' => $clinicId,
            'type' => $validated['type'],
        ]);

        return new LaserTreatmentPlanResource($plan);
    }

    public function show(LaserTreatmentPlan $laserTreatmentPlan)
    {
        return new LaserTreatmentPlanResource($laserTreatmentPlan);
    }

    public function update(Request $request, $id)
    {

        // ✅ نجيب السجل حتى لو معمول له SoftDelete
        $laserTreatmentPlan = LaserTreatmentPlan::withTrashed()->find($id);

        if (!$laserTreatmentPlan) {
            return response()->json([
                'status' => false,
                'message' => 'السجل غير موجود'
            ], 404);
        }

        // ✅ لو السجل محذوف SoftDelete
        if ($laserTreatmentPlan->trashed()) {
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
        $exists = LaserTreatmentPlan::where('type', $validated['type'])
            ->where('id', '!=', $laserTreatmentPlan->id)
            ->first();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'هذا النوع مسجل بالفعل',
            ], 409);
        }

        $laserTreatmentPlan->update([
            'type' => $validated['type'],
        ]);

        return new LaserTreatmentPlanResource($laserTreatmentPlan);
    }


    public function destroy(LaserTreatmentPlan $laserTreatmentPlan)
    {
        $laserTreatmentPlan->delete();

        return response()->json([
            'status' => true,
            'message' => 'Treatment plan deleted successfully.'
        ]);
    }
}
