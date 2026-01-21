<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\PatientProgram;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientDailyProgress;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PatientProgramController extends Controller
{

    private function normalizeMealItems(array $items): array
    {
        return array_map(function ($item) {
            return [
                'food' => $item['food'] ?? '',
                'quantity' => (int)($item['quantity'] ?? 0),
                'calories' => (int)($item['calories'] ?? 0),
                'protein' => (int)($item['protein'] ?? 0),
                'fat' => (int)($item['fat'] ?? 0),
                'carbs' => (int)($item['carbs'] ?? 0),
                'fiber' => (int)($item['fiber'] ?? 0),
                'is_done' => (bool)($item['is_done'] ?? false),
            ];
        }, $items);
    }


    private function calculateMealProgress(array $items): int
    {
        if (empty($items)) return 0;
        $done = array_filter($items, fn($i) => !empty($i['is_done']));
        return round((count($done) / count($items)) * 100);
    }


    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $clinic_id = Auth::user()->clinic_id;
        $patient_id = $request->patient_id;
        $date = Carbon::today(); // التاريخ الافتراضي: اليوم

        $programs = PatientProgram::where([
            'patient_id' => $patient_id,
            'clinic_id' => $clinic_id
        ])->orderByDesc('id')->get();

        if ($programs->isEmpty()) {
            return response()->json(['status' => 0, 'message' => 'لا يوجد برامج غذائية لهذا المريض.']);
        }

        $allData = [];

        foreach ($programs as $program) {
            $start = Carbon::parse($program->startDate);
            $end = $start->copy()->addDays($program->endDate - 1);

            // نتجاهل البرامج اللي مش فى نطاق التاريخ
            if ($date->lt($start) || $date->gt($end)) {
                continue;
            }

            $existing = PatientDailyProgress::where([
                'patient_id' => $patient_id,
                'patient_program_id' => $program->id,
                'date' => $date->toDateString(),
            ])->first();

            if ($existing) {
                $breakfast = $this->normalizeMealItems(json_decode($existing->breakfast ?? '[]', true));
                $lunch     = $this->normalizeMealItems(json_decode($existing->lunch ?? '[]', true));
                $dinner    = $this->normalizeMealItems(json_decode($existing->dinner ?? '[]', true));
                $snacks    = $this->normalizeMealItems(json_decode($existing->snacks ?? '[]', true));
                $waterCups = (int) $existing->water_cups;
            } else {
                $breakfast = $this->normalizeMealItems(json_decode($program->breakfast ?? '[]', true));
                $lunch     = $this->normalizeMealItems(json_decode($program->lunch ?? '[]', true));
                $dinner    = $this->normalizeMealItems(json_decode($program->dinner ?? '[]', true));
                $snacks    = $this->normalizeMealItems(json_decode($program->snacks ?? '[]', true));
                $waterCups = 0;
            }

            $targetCups = (int)($program->dailyWaterTarget ?? 8);

            $progress = [
                'breakfast' => $this->calculateMealProgress($breakfast),
                'lunch'     => $this->calculateMealProgress($lunch),
                'dinner'    => $this->calculateMealProgress($dinner),
                'snacks'    => $this->calculateMealProgress($snacks),
                'water'     => min(round(($waterCups / $targetCups) * 100), 100),
            ];
            $progress['total'] = round(array_sum($progress) / 5);

            $allData[] = [
                'id' => $program->id,
                'formData' => [
                    'title' => $program->title,
                    'startDate' => $program->startDate,
                    'endDate' => (int) $program->endDate,
                    'dailyWaterTarget' => $targetCups,
                ],
                'allMealItems' => [
                    'breakfast' => $breakfast,
                    'lunch'     => $lunch,
                    'dinner'    => $dinner,
                    'snacks'    => $snacks,
                ],
                'Calories' => (int) $program->calories,
                'Protein'  => (int) $program->protein,
                'Fat'      => (int) $program->fat,
                'Carbs'    => (int) $program->carbs,
                'Fiber'    => (int) $program->fiber,
                'date'     => $date->toDateString(),
                'water_cups' => $waterCups,
                'water_target' => $targetCups,
                'progress' => $progress,
            ];
        }

        if (empty($allData)) {
            return response()->json(['status' => 0, 'message' => 'لا يوجد برامج فعالة اليوم ضمن النطاق الزمني.']);
        }

        return response()->json([
            'status' => 1,
            'data' => $allData
        ]);
    }




    public function store(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'formData.title' => 'required|string',
            'formData.startDate' => 'required|date',
            'formData.endDate' => 'required|integer',
            'formData.dailyWaterTarget' => 'nullable|integer',
        ]);

        $program = PatientProgram::create([
            'patient_id' => $request->patient_id,
            'clinic_id' => $clinic_id,
            'title' => $request->formData['title'],
            'startDate' => $request->formData['startDate'],
            'endDate' => $request->formData['endDate'],
            'dailyWaterTarget' => $request->formData['dailyWaterTarget'] ?? null,
            'breakfast' => json_encode($request->allMealItems['breakfast'] ?? []),
            'lunch' => json_encode($request->allMealItems['lunch'] ?? []),
            'dinner' => json_encode($request->allMealItems['dinner'] ?? []),
            'snacks' => json_encode($request->allMealItems['snacks'] ?? []),
            'calories' => $request->Calories ?? 0,
            'protein' => $request->Protein ?? 0,
            'fat' => $request->Fat ?? 0,
            'carbs' => $request->Carbs ?? 0,
            'fiber' => $request->Fiber ?? 0,
        ]);

        return response()->json(['status' => 1, 'message' => 'تم إنشاء البرنامج بنجاح.']);
    }

    public function update(Request $request, $id)
    {
        $program = PatientProgram::findOrFail($id);

        $validated = $request->validate([
            'formData.title' => 'required|string',
            'formData.startDate' => 'required|date',
            'formData.endDate' => 'required|integer',
            'formData.dailyWaterTarget' => 'nullable|integer',
        ]);

        $program->update([
            'title' => $request->formData['title'],
            'startDate' => $request->formData['startDate'],
            'endDate' => $request->formData['endDate'],
            'dailyWaterTarget' => $request->formData['dailyWaterTarget'] ?? null,
            'breakfast' => json_encode($request->allMealItems['breakfast'] ?? []),
            'lunch' => json_encode($request->allMealItems['lunch'] ?? []),
            'dinner' => json_encode($request->allMealItems['dinner'] ?? []),
            'snacks' => json_encode($request->allMealItems['snacks'] ?? []),
            'calories' => $request->Calories ?? 0,
            'protein' => $request->Protein ?? 0,
            'fat' => $request->Fat ?? 0,
            'carbs' => $request->Carbs ?? 0,
            'fiber' => $request->Fiber ?? 0,
        ]);

        return response()->json(['status' => 1, 'message' => 'تم تحديث البرنامج بنجاح.']);
    }

    public function show($id = null, Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;
        $patient_id = $request->patient_id;

        // لو مبعوت ID استخدمه، غير كده استخدم مريض وعيادة
        $program = $id
            ? PatientProgram::where('id', $id)->first()
            : PatientProgram::where(['patient_id' => $patient_id, 'clinic_id' => $clinic_id])->first();

        if (!$program) {
            return response()->json([
                'status' => 0,
                'message' => 'لم يتم العثور على البرنامج'
            ]);
        }

        // اجمع بيانات البرنامج
        $formData = [
            'title' => $program->title,
            'startDate' => $program->start_date,
            'endDate' => $program->duration_days,
            'dailyWaterTarget' => $program->daily_water_target,
        ];

        $allMealItems = [
            'breakfast' => json_decode($program->breakfast, true) ?? [],
            'lunch'     => json_decode($program->lunch, true) ?? [],
            'dinner'    => json_decode($program->dinner, true) ?? [],
            'snacks'    => json_decode($program->snacks, true) ?? [],
        ];

        // اجمع القيم الغذائية الكلية
        $totals = ['calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0, 'fiber' => 0];

        foreach ($allMealItems as $meal) {
            foreach ($meal as $item) {
                $totals['calories'] += $item['calories'] ?? 0;
                $totals['protein']  += $item['protein'] ?? 0;
                $totals['fat']      += $item['fat'] ?? 0;
                $totals['carbs']    += $item['carbs'] ?? 0;
                $totals['fiber']    += $item['fiber'] ?? 0;
            }
        }

        return response()->json([
            'status' => 1,
            'data' => [
                'id' => $program->id,
                'formData' => $formData,
                'allMealItems' => $allMealItems,
                'Calories' => $totals['calories'],
                'Protein' => $totals['protein'],
                'Fat'     => $totals['fat'],
                'Carbs'   => $totals['carbs'],
                'Fiber'   => $totals['fiber'],
            ]
        ]);
    }


    public function destroy($id)
    {
        $program = PatientProgram::findOrFail($id);
        $program->delete();
        return response()->json(['status' => 1, 'message' => 'تم حذف البرنامج بنجاح.']);
    }

    public function list(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;
        $patient_id = $request->patient_id;

        $programs = PatientProgram::where(['patient_id' => $patient_id, 'clinic_id' => $clinic_id])->get();

        $programs = $programs->map(function ($program) use ($patient_id) {
            $dailyRecords = PatientDailyProgress::where([
                'patient_program_id' => $program->id,
                'patient_id' => $patient_id
            ])->get();

            $completedDays = 0;
            $dailyWaterTarget = $program->dailyWaterTarget ?? 8;

            foreach ($dailyRecords as $day) {
                $doneMeals = true;

                foreach (['breakfast', 'lunch', 'dinner', 'snacks'] as $mealKey) {
                    $mealItems = json_decode($day->$mealKey ?? '[]', true);

                    foreach ($mealItems as $item) {
                        if (empty($item['is_done'])) {
                            $doneMeals = false;
                            break 2;
                        }
                    }
                }

                $waterOk = ($day->water_cups ?? 0) >= $dailyWaterTarget;

                if ($doneMeals && $waterOk) {
                    $completedDays++;
                }
            }

            $program->completed_days = $completedDays;
            return $program;
        });

        return response()->json(['status' => 1, 'data' => $programs]);
    }
}
