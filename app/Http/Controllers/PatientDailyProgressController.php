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

class PatientDailyProgressController extends Controller
{
    private function normalizeMealItems(array $items): array
    {
        return array_map(function ($item) {
            return [
                'food' => $item['food'] ?? '',
                'quantity' => (int)($item['quantity'] ?? 0),
                'calories' => (int)($item['calories'] ?? 0),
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
            'program_id' => 'required|integer',
            'date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $clinic_id = Auth::user()->clinic_id;
        $program = PatientProgram::where([
            'id' => $request->program_id,
            'patient_id' => $request->patient_id,
            'clinic_id' => $clinic_id
        ])->first();

        if (!$program) {
            return response()->json(['status' => 0, 'message' => 'برنامج غير موجود']);
        }

        $date = Carbon::parse($request->date)->startOfDay();

        $start = Carbon::parse($program->startDate);
        $end = $start->copy()->addDays($program->endDate - 1);

        if ($date->lt($start) || $date->gt($end)) {
            return response()->json(['status' => 0, 'message' => 'هذا التاريخ خارج نطاق خطة البرنامج']);
        }

        $existing = PatientDailyProgress::where([
            'patient_id' => $request->patient_id,
            'patient_program_id' => $request->program_id,
            'date' => $date,
        ])->first();

        if ($existing) {
            $breakfast = $existing->breakfast ?? [];
            $lunch     = $existing->lunch ?? [];
            $dinner    = $existing->dinner ?? [];
            $snacks    = $existing->snacks ?? [];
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

        return response()->json([
            'status' => 1,
            'data' => [
                'id' => $program ? $program->id : null,
                'date' => $date->toDateString(),
                'water_cups' => $waterCups,
                'water_target' => $targetCups,
                'progress' => $progress,
                'breakfast' => $breakfast,
                'lunch' => $lunch,
                'dinner' => $dinner,
                'snacks' => $snacks,
            ]
        ]);
    }



    public function show($id)
    {
        try {
            $clinic_id = Auth::user()->clinic_id;

            $record = PatientDailyProgress::with(['program'])
                ->where('id', $id)
                ->first();

            if (!$record) {
                return response()->json([
                    'status' => 0,
                    'message' => 'لم يتم العثور على السجل المطلوب.'
                ], 404);
            }

            if (!$record->program || $record->program->clinic_id != $clinic_id) {
                return response()->json([
                    'status' => 0,
                    'message' => 'هذا السجل لا يتبع العيادة الحالية.'
                ], 403);
            }

            // دالة مساعدة تفك الـ JSON لو كانت String، أو ترجعها كما هي لو كانت Array
            $parseJson = fn($val) => is_array($val) ? $val : (json_decode($val, true) ?? []);

            $data = [
                'id' => $record->id,
                'formData' => [
                    'date' => $record->date,
                    'water_cups' => $record->water_cups,
                ],
                'allMealItems' => [
                    'breakfast' => $parseJson($record->breakfast),
                    'lunch'     => $parseJson($record->lunch),
                    'dinner'    => $parseJson($record->dinner),
                    'snacks'    => $parseJson($record->snacks),
                ],
            ];

            $totals = ['Calories' => 0, 'Protein' => 0, 'Fat' => 0, 'Carbs' => 0, 'Fiber' => 0];
            foreach ($data['allMealItems'] as $meal) {
                foreach ($meal as $item) {
                    $totals['Calories'] += $item['calories'] ?? 0;
                    $totals['Protein']  += $item['protein'] ?? 0;
                    $totals['Fat']      += $item['fat'] ?? 0;
                    $totals['Carbs']    += $item['carbs'] ?? 0;
                    $totals['Fiber']    += $item['fiber'] ?? 0;
                }
            }

            $data = array_merge($data, $totals);

            return response()->json([
                'status' => 1,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'حدث خطأ أثناء جلب البيانات: ' . $e->getMessage()
            ], 500);
        }
    }



    public function update($id, Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'patient_id' => 'required|integer|exists:patients,id',
                'program_id' => 'required|integer',
                'date'       => 'required|date',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            // تأكد أن البرنامج يتبع هذا المريض
            $program = PatientProgram::where('id', $request->program_id)
                ->where('patient_id', $request->patient_id)
                ->first();

            if (!$program) {
                throw ValidationException::withMessages([
                    'program_id' => ['برنامج التغذية غير موجود لهذا المريض.']
                ]);
            }

            // التأكد من وجود السجل قبل التعديل
            $record = PatientDailyProgress::where('id', $id)
                ->where('patient_id', $request->patient_id)
                ->where('patient_program_id', $request->program_id)
                ->first();

            if (!$record) {
                return response()->json([
                    'status' => 0,
                    'message' => 'لم يتم العثور على السجل المطلوب تعديله.'
                ], 404);
            }

            // التحديث
            $record->update([
                'date'        => Carbon::parse($request->date)->toDateString(),
                'water_cups'  => (int)($request->water_cups ?? 0),
                'breakfast'   => $this->normalizeMealItems($request->breakfast ?? []),
                'lunch'       => $this->normalizeMealItems($request->lunch ?? []),
                'dinner'      => $this->normalizeMealItems($request->dinner ?? []),
                'snacks'      => $this->normalizeMealItems($request->snacks ?? []),
            ]);

            return response()->json([
                'status' => 1,
                'message' => 'تم تعديل البيانات اليومية بنجاح.'
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => 0,
                'message' => $e->errors() ? collect($e->errors())->first()[0] : 'بيانات غير صالحة'
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'حدث خطأ أثناء التعديل: ' . $e->getMessage()
            ], 500);
        }
    }


    public function destroy($id)
    {
        try {
            $clinic_id = Auth::user()->clinic_id;

            $record = PatientDailyProgress::with('program')->find($id);

            if (!$record) {
                return response()->json([
                    'status' => 0,
                    'message' => 'لم يتم العثور على السجل المطلوب.'
                ], 404);
            }

            // تحقق أن البرنامج التابع له السجل مرتبط بنفس العيادة
            if (!$record->program || $record->program->clinic_id != $clinic_id) {
                return response()->json([
                    'status' => 0,
                    'message' => 'لا يمكنك حذف هذا السجل لأنه لا يتبع عيادتك.'
                ], 403);
            }

            $record->delete();

            return response()->json([
                'status' => 1,
                'message' => 'تم حذف السجل بنجاح.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()
            ], 500);
        }
    }
}
