<?php

namespace App\Http\Controllers\user;

use App\Models\user\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\ChildVaccination;
use App\Models\user\ClinicVaccination;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\ChildVaccinationResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChildVaccinationController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        // كل التطعيمات الخاصة بالعيادة
        $clinicVaccinations = ClinicVaccination::where('clinic_id', $clinicId)->get();

        // كل الأطفال اللى ليهم تطعيمات (حتى لو التطعيمات فاضية)
        $children = ChildVaccination::with('patient')
            ->where('clinic_id', $clinicId)
            ->get();

        $result = [];

        foreach ($children as $record) {
            $givenIds = $record->clinic_vaccination_ids ?? [];

            $vaccinationList = $clinicVaccinations->map(function ($vaccine) use ($givenIds) {
                return [
                    'id' => $vaccine->id,
                    'vaccine_name' => $vaccine->vaccine_name,
                    'scheduled_age' => $vaccine->scheduled_age,
                    'given' => in_array($vaccine->id, $givenIds),
                ];
            });

            $result[] = [
                'id' => $record->id,
                'patient_id' => $record->patient_id,
                'patient_name' => optional($record->patient)->full_name,
                'clinic_id' => $clinicId,
                'vaccinations' => $vaccinationList,
                'created_at' => $record->created_at,
            ];
        }

        // لو مفيش أطفال سجلوا تطعيمات، نرجّع كل التطعيمات بالحالة false
        if ($children->isEmpty()) {
            $defaultList = $clinicVaccinations->map(function ($vaccine) {
                return [
                    'id' => $vaccine->id,
                    'vaccine_name' => $vaccine->vaccine_name,
                    'scheduled_age' => $vaccine->scheduled_age,
                    'given' => false,
                ];
            });

            $result[] = [
                'id' => null,
                'patient_id' => null,
                'patient_name' => null,
                'clinic_id' => $clinicId,
                'vaccinations' => $defaultList,
                'created_at' => null,
            ];
        }

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }



    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'clinic_vaccination_ids' => 'required|array|min:1',
                'clinic_vaccination_ids.*' => 'integer|exists:clinic_vaccinations,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        // check if record already exists
        $existing = ChildVaccination::where('clinic_id', $clinicId)
            ->where('patient_id', $data['patient_id'])
            ->first();

        if ($existing) {
            $existingIds = $existing->clinic_vaccination_ids ?? [];

            // الفرق بين الجديد والقديم
            $newIds = $data['clinic_vaccination_ids'];

            // نعمل تحديث نهائي بالـ array الجديدة
            $existing->update([
                'clinic_vaccination_ids' => $newIds,
            ]);

            $message = 'Vaccinations updated successfully.';
            $record = $existing;
        } else {
            $record = ChildVaccination::create([
                'clinic_id' => $clinicId,
                'patient_id' => $data['patient_id'],
                'clinic_vaccination_ids' => $data['clinic_vaccination_ids'],
            ]);

            $message = 'Vaccinations created successfully.';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => new ChildVaccinationResource($record),
        ]);
    }




    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'clinic_vaccination_ids' => 'required|array|min:1',
                'clinic_vaccination_ids.*' => 'integer|exists:clinic_vaccinations,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $data['clinic_id'] = Auth::user()->clinic_id;

        $record = ChildVaccination::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Child vaccination record not found.'
            ], 404);
        }

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Record updated successfully.',
            'data' => new ChildVaccinationResource($record)
        ]);
    }


    public function show($patientId)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من وجود المريض أولًا
        $patient = Patient::find($patientId);

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'المريض غير موجود.',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        // كل تطعيمات العيادة
        $clinicVaccinations = ClinicVaccination::where('clinic_id', $clinicId)->get();

        // سجل التطعيمات الخاصة بالمريض ده
        $record = ChildVaccination::with('patient')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->first();

        if ($record) {
            $givenIds = $record->clinic_vaccination_ids ?? [];

            $vaccinationList = $clinicVaccinations->map(function ($vaccine) use ($givenIds) {
                return [
                    'id' => $vaccine->id,
                    'vaccine_name' => $vaccine->vaccine_name,
                    'scheduled_age' => $vaccine->scheduled_age,
                    'given' => in_array($vaccine->id, $givenIds),
                ];
            });

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => $record->id,
                    'patient_id' => $record->patient_id,
                    'patient_name' => optional($record->patient)->full_name,
                    'clinic_id' => $clinicId,
                    'vaccinations' => $vaccinationList,
                    'created_at' => $record->created_at,
                ],
            ]);
        } else {
            // المريض موجود لكن ملوش سجل تطعيمات
            $defaultList = $clinicVaccinations->map(function ($vaccine) {
                return [
                    'id' => $vaccine->id,
                    'vaccine_name' => $vaccine->vaccine_name,
                    'scheduled_age' => $vaccine->scheduled_age,
                    'given' => false,
                ];
            });

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => null,
                    'patient_id' => $patientId,
                    'patient_name' => $patient->full_name,
                    'clinic_id' => $clinicId,
                    'vaccinations' => $defaultList,
                    'created_at' => null,
                ],
            ]);
        }
    }


    public function destroy($id)
    {
        $record = ChildVaccination::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Deleted successfully.'
        ]);
    }
}
