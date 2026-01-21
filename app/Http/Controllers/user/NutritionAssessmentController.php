<?php

namespace App\Http\Controllers\user;

use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Models\user\Lifestyle;
use App\Models\user\NutritionInfo;
use App\Models\user\GoalAssessment;
use App\Models\user\MedicalHistory;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientExerciseType;
use App\Models\user\PhysicalMeasurement;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;

class NutritionAssessmentController extends Controller
{
public function store(Request $request)
{
    $clinic_id = Auth::user()->clinic_id;

    // ✅ فاليديشن لكل الحقول
    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
        'patient_id'            => 'required|exists:patients,id',
        // physical
        'height'                => 'nullable|numeric',
        'weight'                => 'nullable|numeric',
        'bodyFatPercentage'     => 'nullable|numeric',
        'muscleMass'            => 'nullable|numeric',
        'waistCircumference'    => 'nullable|numeric',
        'hipCircumference'      => 'nullable|numeric',
        'bloodPressureSystolic' => 'nullable|numeric',
        'bloodPressureDiastolic'=> 'nullable|numeric',
        'restingHeartRate'      => 'nullable|numeric',
        // lifestyle
        'activityLevel'         => 'nullable|string',
        'exerciseFrequency'     => 'nullable|string',
        'sleepHours'            => 'nullable|numeric',
        'sleepQuality'          => 'nullable|string',
        'stressLevel'           => 'nullable|string',
        'smokingStatus'         => 'nullable|string',
        'alcoholConsumption'    => 'nullable|string',
        'waterIntake'           => 'nullable|numeric',
        // exercise types
        'exerciseTypes'         => 'nullable|array',
        'exerciseTypes.*'       => 'exists:exercise_types,id',
        // goals
        'primaryGoal'           => 'nullable|string',
        'targetWeight'          => 'nullable|numeric',
        'timelineExpectation'   => 'nullable|string',
    ]);

    // ✅ إرجاع الأخطاء لو فيه
    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'errors' => $validator->errors(),
        ], 422);
    }

    $data = $validator->validated();
    $patient_id = $data['patient_id'];

    // ✅ تأكد أن المريض ينتمي لنفس العيادة
    $patientBelongsToClinic = Patient::where('id', $patient_id)
        ->where('clinic_id', $clinic_id)
        ->exists();

    if (!$patientBelongsToClinic) {
        return response()->json([
            'status' => false,
            'errors' => [
                'patient_id' => ['هذا المريض غير تابع للعيادة الحالية.']
            ]
        ], 422);
    }

    // ========== PHYSICAL ==========
    PhysicalMeasurement::updateOrCreate(
        ['patient_id' => $patient_id, 'clinic_id' => $clinic_id],
        collect($data)->only([
            'height','weight','bodyFatPercentage','muscleMass',
            'waistCircumference','hipCircumference','bloodPressureSystolic',
            'bloodPressureDiastolic','restingHeartRate'
        ])->toArray()
    );

    // ========== LIFESTYLE ==========
    Lifestyle::updateOrCreate(
        ['patient_id' => $patient_id, 'clinic_id' => $clinic_id],
        collect($data)->only([
            'activityLevel','exerciseFrequency','sleepHours','sleepQuality',
            'stressLevel','smokingStatus','alcoholConsumption','waterIntake'
        ])->toArray()
    );

    // ========== PATIENT EXERCISE TYPES ==========
    PatientExerciseType::where([
        'patient_id' => $patient_id,
        'clinic_id' => $clinic_id
    ])->delete();

    if (!empty($data['exerciseTypes']) && is_array($data['exerciseTypes'])) {
        foreach ($data['exerciseTypes'] as $ex_id) {
            PatientExerciseType::create([
                'patient_id' => $patient_id,
                'clinic_id' => $clinic_id,
                'exercise_type_id' => $ex_id
            ]);
        }
    }

    // ========== MEDICAL ==========
    MedicalHistory::updateOrCreate(
        ['patient_id' => $patient_id, 'clinic_id' => $clinic_id],
        [
            'medicalConditions'    => json_encode($data['medicalConditions'] ?? []),
            'currentMedications'   => json_encode($data['currentMedications'] ?? []),
            'allergies'            => json_encode($data['allergies'] ?? []),
            'foodIntolerances'     => json_encode($data['foodIntolerances'] ?? []),
            'previousSurgeries'    => json_encode($data['previousSurgeries'] ?? []),
            'familyHistory'        => json_encode($data['familyHistory'] ?? [])
        ]
    );

    // ========== NUTRITION ==========
    NutritionInfo::updateOrCreate(
        ['patient_id' => $patient_id, 'clinic_id' => $clinic_id],
        [
            'currentDietType'      => $data['currentDietType'] ?? null,
            'foodPreferences'      => json_encode($data['foodPreferences'] ?? []),
            'foodDislikes'         => json_encode($data['foodDislikes'] ?? []),
            'mealTiming'           => $data['mealTiming'] ?? '',
            'eatingOutFrequency'   => $data['eatingOutFrequency'] ?? '',
            'cookingSkills'        => $data['cookingSkills'] ?? '',
            'supplements'          => json_encode($data['supplements'] ?? []),
            'previousDiets'        => json_encode($data['previousDiets'] ?? [])
        ]
    );

    // ========== GOALS ==========
    GoalAssessment::updateOrCreate(
        ['patient_id' => $patient_id, 'clinic_id' => $clinic_id],
        [
            'primaryGoal'          => $data['primaryGoal'] ?? '',
            'targetWeight'         => $data['targetWeight'] ?? 0,
            'timelineExpectation'  => $data['timelineExpectation'] ?? '',
            'goals'                => json_encode($data['goals'] ?? []),
            'motivationFactors'    => json_encode($data['motivationFactors'] ?? [])
        ]
    );

    return response()->json(['status' => 1, 'message' => 'تم حفظ البيانات بنجاح.']);
}



    public function index(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $pid = $request->patient_id;
        $cid = Auth::user()->clinic_id;


        $patientBelongsToClinic = Patient::where('id', $pid)
            ->where('clinic_id', $cid)
            ->exists();

        if (!$patientBelongsToClinic) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'patient_id' => ['هذا المريض غير تابع للعيادة الحالية.']
                    ]
                ], 403) // كود HTTP مخصص هنا
            );
        }

        $data = [
            "patient_id" => (int)$pid,
            "clinic_id" => (int)$cid,
            "height" => 0,
            "weight" => 0,
            "bodyFatPercentage" => 0,
            "muscleMass" => 0,
            "waistCircumference" => 0,
            "hipCircumference" => 0,
            "bloodPressureSystolic" => 0,
            "bloodPressureDiastolic" => 0,
            "restingHeartRate" => 0,
            "activityLevel" => "moderate",
            "exerciseFrequency" => "",
            "exerciseTypes" => [],
            "sleepHours" => 0,
            "sleepQuality" => "good",
            "stressLevel" => "moderate",
            "smokingStatus" => "never",
            "alcoholConsumption" => "none",
            "waterIntake" => 0,
            "medicalConditions" => [],
            "currentMedications" => [],
            "allergies" => [],
            "foodIntolerances" => [],
            "previousSurgeries" => [],
            "familyHistory" => [],
            "currentDietType" => null,
            "foodPreferences" => [],
            "foodDislikes" => [],
            "mealTiming" => "",
            "eatingOutFrequency" => "",
            "cookingSkills" => "",
            "supplements" => [],
            "previousDiets" => [],
            "primaryGoal" => "",
            "targetWeight" => 0,
            "timelineExpectation" => "",
            "goals" => [],
            "motivationFactors" => []
        ];

        $models = [
            'physical' => PhysicalMeasurement::where([
                'patient_id' => $pid,
                'clinic_id' => $cid,
            ])->first(),
            'lifestyle' => Lifestyle::where([
                'patient_id' => $pid,
                'clinic_id' => $cid,
            ])->first(),
            'medical' => MedicalHistory::where([
                'patient_id' => $pid,
                'clinic_id' => $cid,
            ])->first(),
            'nutrition' => NutritionInfo::where([
                'patient_id' => $pid,
                'clinic_id' => $cid,
            ])->first(),
            'goal' => GoalAssessment::where([
                'patient_id' => $pid,
                'clinic_id' => $cid,
            ])->first(),
        ];

        foreach ($models as $key => $record) {
            if ($record) {
                foreach ($record->getAttributes() as $k => $v) {
                    if (array_key_exists($k, $data)) {
                        $data[$k] = is_numeric($v) ? +$v : $v;
                    }
                }


                foreach (
                    [
                        'medicalConditions',
                        'currentMedications',
                        'allergies',
                        'foodIntolerances',
                        'previousSurgeries',
                        'familyHistory',
                        'foodPreferences',
                        'foodDislikes',
                        'supplements',
                        'previousDiets',
                        'goals',
                        'motivationFactors'
                    ] as $jsonKey
                ) {
                    if (isset($record->$jsonKey)) {
                        $data[$jsonKey] = json_decode($record->$jsonKey, true) ?? [];
                    }
                }
            }
        }

        $data['exerciseTypes'] = PatientExerciseType::where([
            'patient_id' => $pid,
            'clinic_id' => $cid,
        ])->pluck('exercise_type_id')->toArray();

        return response()->json(['status' => 1, 'data' => $data]);
    }
}
