<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\ClinicLab;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use App\Models\user\SubStoreStock;
use App\Models\user\InsurancePrice;
use App\Models\user\PatientBooking;
use App\Models\user\PatientInvoice;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use App\Models\user\CoverageCategory;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Helpers\EmployeeSalaryInformation;
use App\Models\admin\ClinicsSpecilization;
use App\Models\user\PhysicalTherapySession;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\PatientInvoiceResource;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\user\DentalInputType;
use App\Models\user\LaserSession;
use App\Models\user\Package\Package;
use Illuminate\Support\Facades\DB;

class GetDataController extends Controller
{

    //     جلب المرضى  لنفس عيادة المستخدم المسجل دخول
    public function getPatientsFromSameClinic()
    {
        $clinicId = Auth::user()->clinic_id;

        $patients = Patient::where('clinic_id', $clinicId)->get();

        return response()->json($patients);
    }







public function getOpenedInvoicesByPatient(Request $request) 
{
    $patientId = $request->input('patient_id');
    $clinicId = Auth::user()->clinic_id;

    $patient = Patient::find($patientId);

    if (!$patient) {
        return response()->json([
            'status' => true,
            'invoice' => (object)[],
        ]);
    }

    $invoice = PatientInvoice::with([
        'items.doctor:id,name',
        'clinic:id,clinic_name',
        'patient:id,patient_name,doctor_id',
        'patient.doctor:id,name',
    ])
    ->where('clinic_id', $clinicId)
    ->where('patient_id', $patientId)
    ->where('status', 'opened')
    ->first();

    $insuranceData = null;

    if ($invoice && $invoice->payment_method === 'insurance') {
        $claim = DB::table('insurance_claims')
            ->where('patient_invoice_id', $invoice->id)
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->first();

        if ($claim) {
            $claimAmount = DB::table('insurance_claims')
                ->where('patient_invoice_id', $invoice->id)
                ->whereNull('deleted_at')
                ->sum('amount');

            $company = DB::table('insurance_companies')->find($claim->company_id);
            $coverage = DB::table('coverage_categories')
                ->where('company_id', $claim->company_id)
                ->where('clinic_id', $clinicId)
                ->whereNull('deleted_at')
                ->first();

            $coveragePercentage = $coverage?->coverage_percentage ?? 0;

            // نحسب التأمين لكل عنصر
            $invoice->items->transform(function ($item) use ($coveragePercentage, $patient, $clinicId) {

                $basePrice = $item->price;

                $insurancePrice = DB::table('insurance_prices')
                    ->where('clinic_id', $clinicId)
                    ->where('company_id', $patient->insurance_company_id)
                    ->where('item_type', $item->item_type)
                    ->where('item_id', $item->item_id)
                    ->value('special_price');

                if ($insurancePrice !== null) {
                    $basePrice = $insurancePrice;
                }

            $insuranceCovered = ($basePrice * $item->qty * $coveragePercentage) / 100;
            $item->insurance_covered_amount = round($insuranceCovered, 2);


                return $item;
            });

            $insuranceData = [
                'claim_amount' => $claimAmount,
                'insurance_company' => $company?->name,
                'coverageName' => $coverage?->coverage_category_name ?? $coverage?->name,
                'coverage_percentage' => $coveragePercentage,
            ];
        }
    }

    if ($invoice) {
        $invoiceResource = new PatientInvoiceResource($invoice);
        $invoiceArray = $invoiceResource->toArray($request);

        // إعادة بناء items مع item_name و total_price و from_back
        $invoiceArray['items'] = collect($invoice->items)->map(function ($item) use ($patient, $clinicId) {

            switch ($item->item_type) {
                case 'procedure':
                    $itemName = DB::table('clinic_procedures')->where('id', $item->item_id)->value('procedure_name');
                    break;
                case 'test':
                    $itemName = DB::table('clinic_tests')->where('id', $item->item_id)->value('test_name');
                    break;
                case 'medicine':
                case 'medical_supplies':
                    $itemName = DB::table('sub_store_stock')
                        ->join('main_store', 'sub_store_stock.main_store_id', '=', 'main_store.id')
                        ->where('sub_store_stock.id', $item->item_id)
                        ->value('main_store.product_name')
                        ?? DB::table('main_store')->where('id', $item->item_id)->value('product_name');
                    break;
                default:
                    $itemName = null;
            }

            $grossTotal = $item->price * $item->qty;

            if ($patient->payment_method === 'insurance' && isset($item->insurance_covered_amount)) {
                // نحسب المجموع بعد خصم الجزء اللي هتتحمله شركة التأمين
                $patientTotal = $grossTotal - $item->insurance_covered_amount;
                if ($patientTotal < 0) $patientTotal = 0;
            } else {
                $patientTotal = $grossTotal;
            }


            $itemData = [
                'id' => $item->id,
                'patient_invoice_id' => $item->patient_invoice_id,
                'item_id' => $item->item_id,
                'source_id' => $item->source_id,
                'item_type' => $item->item_type,
                'item_name' => $itemName,
                'price' => $item->price,
                'qty' => $item->qty,
                // 'total_price' => round($patientTotal, 2),
                'total_price' => $item->total,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
                'from_back' => true,
            ];

            if ($patient->payment_method === 'insurance' && isset($item->insurance_covered_amount)) {
                $itemData['insurance_covered_amount'] = $item->insurance_covered_amount;
            }

            return $itemData;
        })->values()->toArray();

        if ($insuranceData) {
            $invoiceArray = array_merge(
                array_slice($invoiceArray, 0, array_search('remaining_amount', array_keys($invoiceArray)) + 1, true),
                ['insurance' => $insuranceData],
                array_slice($invoiceArray, array_search('remaining_amount', array_keys($invoiceArray)) + 1, null, true)
            );
        }

        return response()->json([
            'status' => true,
            'invoice' => $invoiceArray
        ]);
    }

    // حالة التأمين بدون فاتورة مفتوحة
    if ($patient->payment_method === 'insurance' && $patient->insurance_company_id && $patient->coverage_category_id) {
        $company = DB::table('insurance_companies')->find($patient->insurance_company_id);
        $coverage = DB::table('coverage_categories')->find($patient->coverage_category_id);

        return response()->json([
            'status' => true,
            'invoice' => [
                'insurance' => [
                    'claim_amount' => null,
                    'insurance_company' => $company?->name,
                    'coverageName' => $coverage?->coverage_category_name ?? $coverage?->name,
                    'coverage_percentage' => $coverage?->coverage_percentage,
                ]
            ]
        ]);
    }

    return response()->json([
        'status' => true,
        'invoice' => (object)[],
    ]);
}









    public function getPatientItems(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'type' => 'required|in:procedure,test,medicine,medical_supplies,package',
        ]);
    
        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422));
        }
    
        $patient_id = $request->input('patient_id');
        $type = $request->input('type');
        $clinic_id = Auth::user()->clinic_id;
    
        $patient = Patient::withTrashed()->find($patient_id);
        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'المريض غير موجود.',
            ], 404);
        }
    
        if ($patient->trashed()) {
            return response()->json([
                'status' => false,
                'message' => 'المريض تم حذفه.',
            ], 410);
        }
    
        $paymentMethod = $patient->payment_method;
        $data = [];
    
        // ===== حالة خاصة: لو مبعوت doctor_id ومع النوع procedure (نفس السلوك القديم) =====
        if ($request->filled('doctor_id') && $type === 'procedure') {
            $doctor = Employee::where('clinic_id', $clinic_id)
                ->where('is_dr', '1')
                ->findOrFail($request->doctor_id);
    
            $doctorSpecId = $doctor->specilazation_id;
    
            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                ->where('main_specilization_id', $doctorSpecId)
                ->first();
    
            if (!$clinicSpec) {
                return response()->json([
                    'status' => true,
                    'data' => [],
                    'message' => 'لا يوجد تخصص مرتبط بهذا الدكتور في هذه العيادة'
                ]);
            }
    
            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                ->where('clinic_specialization_id', $clinicSpec->id)
                ->get();
    
            // جلب نسبة التغطية لو الدفع تأمين
            $coveragePercentage = 0;
            if ($paymentMethod === 'insurance' && $patient->coverage_category_id) {
                $coverage = CoverageCategory::find($patient->coverage_category_id);
                $coveragePercentage = $coverage?->coverage_percentage ?? 0;
            }
    
            $items = $procedures->map(function ($procedure) use ($paymentMethod, $patient, $clinic_id, $coveragePercentage) {
                if ($paymentMethod === 'insurance') {
                    $insurancePrice = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'procedure',
                        'item_id' => $procedure->id
                    ])->first();
    
                    $basePrice = $insurancePrice?->special_price ?? $procedure->price;
                    $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                    $patientPayable   = $basePrice - $insuranceCovered;
    
                    return [
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $patientPayable,
                        'insurance_covered_amount' => $insuranceCovered,
                    ];
                } else {
                    return [
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $procedure->price,
                        'insurance_covered_amount' => 0,
                    ];
                }
            })->values();
    
            $data[] = [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'type_id' => 'doctor',
                'items' => $items,
            ];
    
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }
    
        // ============ حالة الكاش ============
        if ($paymentMethod === 'cash') {
            switch ($type) {
                case 'procedure':
                    if ($request->filled('doctor_id')) {
                        $doctor = Employee::where('clinic_id', $clinic_id)
                            ->where('is_dr', '1')
                            ->find($request->doctor_id);
    
                        if ($doctor) {
                            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                                ->where('main_specilization_id', $doctor->specilazation_id)
                                ->first();
    
                            if ($clinicSpec) {
                                $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                                    ->where('clinic_specialization_id', $clinicSpec->id)
                                    ->get();
    
                                $items = $procedures->map(function ($procedure) {
                                    return [
                                        'id' => $procedure->id,
                                        'name' => $procedure->procedure_name,
                                        'price' => $procedure->price
                                    ];
                                })->values();
    
                                $data[] = [
                                    'id' => $doctor->id,
                                    'name' => $doctor->name,
                                    'type_id' => 'doctor',
                                    'items' => $items,
                                ];
                            }
                        }
                    } else {
                        $doctors = Employee::where('clinic_id', $clinic_id)
                            ->where('is_dr', '1')
                            ->get(['id', 'name']);
    
                        foreach ($doctors as $doctor) {
                            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)->get();
    
                            $items = $procedures->map(function ($procedure) {
                                return [
                                    'id' => $procedure->id,
                                    'name' => $procedure->procedure_name,
                                    'price' => $procedure->price
                                ];
                            })->values();
                            $data[] = [
                                'id' => $doctor->id,
                                'name' => $doctor->name,
                                'type_id' => 'doctors',
                                'items' => $items,
                            ];
                        }
                    }
                    break;
    
                case 'package':
                    return $this->get_package_list($request->doctor_id, $clinic_id);
                    break;
    
                case 'test':
                    $labs = ClinicLab::where('clinic_id', $clinic_id)->get(['id', 'lab_name as name']);
    
                    foreach ($labs as $lab) {
                        $tests = ClinicTest::where('clinic_id', $clinic_id)
                            ->where('clinic_lab_id', $lab->id)
                            ->get();
    
                        $items = $tests->map(function ($test) {
                            return [
                                'id' => $test->id,
                                'name' => $test->test_name,
                                'price' => $test->cost
                            ];
                        })->values();
    
                        $data[] = [
                            'id' => $lab->id,
                            'name' => $lab->name,
                            'type_id' => 'labs',
                            'items' => $items
                        ];
                    }
                    break;
    
                case 'medicine':
                case 'medical_supplies':
                    $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';
    
                    $stocks = SubStoreStock::where('clinic_id', $clinic_id)
                        ->whereHas('mainStore.category', function ($query) use ($categoryName) {
                            $query->where('category_name', $categoryName);
                        })
                        ->with(['mainStore:id,product_name', 'subStore:id,store_name'])
                        ->get();
    
                    $grouped = $stocks->groupBy('sub_store_id');
    
                    foreach ($grouped as $subStoreId => $group) {
                        $storeName = $group->first()->subStore->store_name ?? 'Unknown Store';
    
                        $items = $group
                            ->sortByDesc('created_at')
                            ->groupBy('product_code')
                            ->map(function ($groupedStocks) {
                                $latest = $groupedStocks->first();
                                return [
                                    'id' => $latest->product_code,
                                    'name' => $latest->mainStore->product_name ?? '',
                                    'price' => $latest->selling_price
                                ];
                            })->values();
    
                        $data[] = [
                            'id' => $subStoreId,
                            'name' => $storeName,
                            'type_id' => 'sub-store',
                            'items' => $items
                        ];
                    }
                    break;
            }
    
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }
    
        // ============ حالة التأمين ============
        if ($paymentMethod === 'insurance') {
            // نحسب نسبة التغطية مرة واحدة
            $coveragePercentage = 0;
            if ($patient->coverage_category_id) {
                $coveragePercentage = CoverageCategory::where('id', $patient->coverage_category_id)
                    ->value('coverage_percentage') ?? 0;
            }
    
            switch ($type) {
                case 'procedure':
                    $insurancePrices = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'procedure'
                    ])->get();
    
                    if ($insurancePrices->isEmpty()) {
                        return response()->json([
                            'status' => true,
                            'data' => [],
                        ]);
                    }
    
                    $insurancePriceMap = $insurancePrices->keyBy('item_id');
    
                    if ($request->filled('doctor_id')) {
                        $doctor = Employee::where('clinic_id', $clinic_id)
                            ->where('is_dr', '1')
                            ->find($request->doctor_id);
    
                        if ($doctor) {
                            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                                ->where('main_specilization_id', $doctor->specilazation_id)
                                ->first();
    
                            if ($clinicSpec) {
                                $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                                    ->where('clinic_specialization_id', $clinicSpec->id)
                                    ->get();
    
                                $openedInvoice = PatientInvoice::with('items')
                                    ->where('clinic_id', $clinic_id)
                                    ->where('patient_id', $patient->id)
                                    ->where('status', 'opened')
                                    ->first();
    
                                $invoiceItems = collect();
                                if ($openedInvoice) {
                                    $invoiceItems = $openedInvoice->items->where('item_type', 'procedure');
                                }
    
                                $items = $procedures->map(function ($procedure) use ($insurancePriceMap, $invoiceItems, $coveragePercentage) {
                                    $matchedInvoiceItem = $invoiceItems->firstWhere('item_id', $procedure->id);
    
                                    $basePrice = $insurancePriceMap[$procedure->id]->special_price ?? $procedure->price;
                                    $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                                    $patientPayable   = $basePrice - $insuranceCovered;
    
                                    return [
                                        'id' => $procedure->id,
                                        'name' => $procedure->procedure_name,
                                        'price' => $patientPayable,
                                        'insurance_covered_amount' => $insuranceCovered,
                                        'source_id' => $matchedInvoiceItem?->source_id ?? null,
                                    ];
                                })->values();
    
                                $data[] = [
                                    'id' => $doctor->id,
                                    'name' => $doctor->name,
                                    'type_id' => 'doctor',
                                    'items' => $items,
                                ];
                            }
                        }
                    } else {
                        $doctors = Employee::where('clinic_id', $clinic_id)
                            ->where('is_dr', '1')
                            ->get(['id', 'name']);
    
                        $procedures = ClinicProcedure::where('clinic_id', $clinic_id)->get();
    
                        $openedInvoice = PatientInvoice::with('items')
                            ->where('clinic_id', $clinic_id)
                            ->where('patient_id', $patient->id)
                            ->where('status', 'opened')
                            ->first();
    
                        $invoiceItems = collect();
                        if ($openedInvoice) {
                            $invoiceItems = $openedInvoice->items->where('item_type', 'procedure');
                        }
    
                        foreach ($doctors as $doctor) {
                            $items = $procedures->map(function ($procedure) use ($insurancePriceMap, $invoiceItems, $coveragePercentage) {
                                $matchedInvoiceItem = $invoiceItems->firstWhere('item_id', $procedure->id);
    
                                $basePrice = $insurancePriceMap[$procedure->id]->special_price ?? $procedure->price;
                                $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                                $patientPayable   = $basePrice - $insuranceCovered;
    
                                return [
                                    'id' => $procedure->id,
                                    'name' => $procedure->procedure_name,
                                    'price' => $patientPayable,
                                    'insurance_covered_amount' => $insuranceCovered,
                                    'source_id' => $matchedInvoiceItem?->source_id ?? null,
                                ];
                            })->values();
    
                            $data[] = [
                                'id' => $doctor->id,
                                'name' => $doctor->name,
                                'type_id' => 'doctors',
                                'items' => $items,
                            ];
                        }
                    }
                    break;
    
                case 'package':
                    return $this->get_package_list($request->doctor_id, $clinic_id);
                    break;
    
                case 'test':
                    $coveragePercentage = 0;
                    if ($patient->coverage_category_id) {
                        $coverage = CoverageCategory::find($patient->coverage_category_id);
                        $coveragePercentage = $coverage?->coverage_percentage ?? 0;
                    }
    
                    $labs = ClinicLab::where('clinic_id', $clinic_id)->get(['id', 'lab_name as name']);
    
                    $insurancePrices = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'test'
                    ])->get()->keyBy('item_id');
    
                    foreach ($labs as $lab) {
                        $tests = ClinicTest::where('clinic_id', $clinic_id)
                            ->where('clinic_lab_id', $lab->id)
                            ->whereIn('id', $insurancePrices->keys()->toArray())
                            ->get();
    
                        if ($tests->isEmpty()) continue;
    
                        $items = $tests->map(function ($test) use ($insurancePrices, $coveragePercentage) {
                            $basePrice = $insurancePrices[$test->id]->special_price ?? $test->cost;
    
                            // تطبيق نسبة التغطية
                            $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                            $patientPayable   = $basePrice - $insuranceCovered;
    
                            return [
                                'id' => $test->id,
                                'name' => $test->test_name,
                                'price' => $patientPayable, // اللي المريض هيدفعه
                                'insurance_covered_amount' => $insuranceCovered, // اللي الشركة هتتحمله
                            ];
                        })->values();
    
                        $data[] = [
                            'id' => $lab->id,
                            'name' => $lab->name,
                            'type_id' => 'labs',
                            'items' => $items
                        ];
                    }
                    break;
    
                case 'medicine':
                case 'medical_supplies':
                    $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';
    
                    $stocks = SubStoreStock::where('clinic_id', $clinic_id)
                        ->whereHas('mainStore.category', function ($query) use ($categoryName) {
                            $query->where('category_name', $categoryName);
                        })
                        ->with(['mainStore:id,product_name', 'subStore:id,store_name'])
                        ->get();
    
                    // المفاتيح فى insurance_prices للادوية عادة مخزنة كـ item_id = product_code
                    $insurancePrices = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => $type
                    ])->get()->keyBy('item_id');
    
                    $grouped = $stocks->groupBy('sub_store_id');
    
                    foreach ($grouped as $subStoreId => $group) {
                        $storeName = $group->first()->subStore->store_name ?? 'Unknown Store';
    
                        $items = $group
                            ->sortByDesc('created_at')
                            ->groupBy('product_code')
                            ->map(function ($groupedStocks) use ($insurancePrices, $coveragePercentage) {
                                $latest = $groupedStocks->first();
                                $key = $latest->product_code;
                                $basePrice = $insurancePrices->get($key)?->special_price ?? $latest->selling_price;
                                $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                                $patientPayable = $basePrice - $insuranceCovered;
    
                                return [
                                    'id' => $latest->product_code,
                                    'name' => $latest->mainStore->product_name ?? '',
                                    'price' => $patientPayable,
                                    'insurance_covered_amount' => $insuranceCovered,
                                ];
                            })->values();
    
                        $data[] = [
                            'id' => $subStoreId,
                            'name' => $storeName,
                            'type_id' => 'sub-store',
                            'items' => $items
                        ];
                    }
                    break;
            }
    
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }
    
        // افتراضياً ارجع فارغ (ما بنفترضش حالات اخرى)
        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    
    
    
    
    
    public function getClosedInvoicesByPatient(Request $request)
    {
        $patientId = $request->input('patient_id');
        $clinicId = Auth::user()->clinic_id;

        // تحقق يدوي بدل exists عشان نرجع object فاضي لو المريض مش موجود
        $patient = Patient::find($patientId);

        if (!$patient) {
            return response()->json([
                'status' => true,
                'invoice' => (object)[]
            ]);
        }

        $invoice = PatientInvoice::with([
            'items.doctor:id,name',
            'clinic:id,clinic_name',
            'patient:id,patient_name,doctor_id',
            'patient.doctor:id,name',
        ])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->where('status', 'closed')
            // ->orwhereColumn('paid_amount', '<', DB::raw('total_price'))
            ->first();

        if (!$invoice) {
            return response()->json([
                'status' => true,
                'invoice' => (object)[]
            ]);
        }

        return response()->json([
            'status' => true,
            'invoice' => new PatientInvoiceResource($invoice)
        ]);
    }
    
    
    
   
   public function getDoctorProcedures(Request $request)
{
    $validator = Validator::make($request->all(), [
        'patient_id' => 'required|exists:patients,id',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 422));
    }

    $patient_id = $request->input('patient_id');
    $type = $request->input('type','procedure');
    $clinic_id = Auth::user()->clinic_id;

    $patient = Patient::withTrashed()->find($patient_id);
    if (!$patient) {
        return response()->json([
            'status' => false,
            'message' => 'المريض غير موجود.',
        ], 404);
    }

    if ($patient->trashed()) {
        return response()->json([
            'status' => false,
            'message' => 'المريض تم حذفه.',
        ], 410);
    }

    $paymentMethod = $patient->payment_method;
    $data = [];

    // ✅ لو مبعوت doctor_id ومع النوع procedure
    if ($request->filled('doctor_id') && $type === 'procedure') {
        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->findOrFail($request->doctor_id);

        $doctorSpecId = $doctor->specilazation_id;

        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
            ->where('main_specilization_id', $doctorSpecId)
            ->first();

        if (!$clinicSpec) {
            return response()->json([
                'status' => true,
                'data' => [],
                'message' => 'لا يوجد تخصص مرتبط بهذا الدكتور في هذه العيادة'
            ]);
        }

        $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
            ->where('clinic_specialization_id', $clinicSpec->id)
            ->get();

        $items = $procedures->map(function ($procedure) use ($paymentMethod, $patient, $clinic_id) {
            if ($paymentMethod === 'insurance') {
                $insurancePrice = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'procedure',
                    'item_id' => $procedure->id
                ])->first();

                return [
                    'id' => $procedure->id,
                    'procedure_name' => $procedure->procedure_name,
                ];
            } else {
                return [
                    'id' => $procedure->id,
                    'procedure_name' => $procedure->procedure_name,
                ];
            }
        })->values();



        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }

    // ✅ حالة الكاش
    if ($paymentMethod === 'cash') {
        switch ($type) {
            case 'procedure':
                if ($request->filled('doctor_id')) {
                    $doctor = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->find($request->doctor_id);

                    if ($doctor) {
                        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                            ->where('main_specilization_id', $doctor->specilazation_id)
                            ->first();

                        if ($clinicSpec) {
                            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                                ->where('clinic_specialization_id', $clinicSpec->id)
                                ->get();

                            $items = $procedures->map(function ($procedure) {
                                return [
                                    'id' => $procedure->id,
                                    'procedure_name' => $procedure->procedure_name,
                                    'price' => $procedure->price
                                ];
                            })->values();

  
                        }
                    }
                } else {
                    $doctors = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->get(['id', 'name']);

                    foreach ($doctors as $doctor) {
                        $procedures = ClinicProcedure::where('clinic_id', $clinic_id)->get();

                        $items = $procedures->map(function ($procedure) {
                            return [
                                'id' => $procedure->id,
                                'procedure_name' => $procedure->procedure_name,
                                'price' => $procedure->price
                            ];
                        })->values();

                    }
                }
                break;
         
        }

        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }

    // ✅ حالة التأمين
    if ($paymentMethod === 'insurance') {
        switch ($type) {
            case 'procedure':
                $insurancePrices = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'procedure'
                ])->get();

                if ($insurancePrices->isEmpty()) {
                    return response()->json([
                        'status' => true,
                        'data' => [],
                    ]);
                }

                $insurancePriceMap = $insurancePrices->keyBy('item_id');

                if ($request->filled('doctor_id')) {
                    $doctor = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->find($request->doctor_id);

                    if ($doctor) {
                        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                            ->where('main_specilization_id', $doctor->specilazation_id)
                            ->first();

                        if ($clinicSpec) {
                            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                                ->where('clinic_specialization_id', $clinicSpec->id)
                                ->get();

                            $openedInvoice = PatientInvoice::with('items')
                                ->where('clinic_id', $clinic_id)
                                ->where('patient_id', $patient->id)
                                ->where('status', 'opened')
                                ->first();

                            $invoiceItems = collect();
                            if ($openedInvoice) {
                                $invoiceItems = $openedInvoice->items->where('item_type', 'procedure');
                            }

                            $items = $procedures->map(function ($procedure) use ($insurancePriceMap, $invoiceItems) {
                                $matchedInvoiceItem = $invoiceItems->firstWhere('item_id', $procedure->id);

                                return [
                                    'id' => $procedure->id,
                                    'procedure_name' => $procedure->procedure_name,

                                ];
                            })->values();

                  
                        }
                    }
                } else {
                    $doctors = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->get(['id', 'name']);

                    $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                        ->get();

                    $openedInvoice = PatientInvoice::with('items')
                        ->where('clinic_id', $clinic_id)
                        ->where('patient_id', $patient->id)
                        ->where('status', 'opened')
                        ->first();

                    $invoiceItems = collect();
                    if ($openedInvoice) {
                        $invoiceItems = $openedInvoice->items->where('item_type', 'procedure');
                    }

                    foreach ($doctors as $doctor) {
                        $items = $procedures->map(function ($procedure) use ($insurancePriceMap, $invoiceItems) {
                            $matchedInvoiceItem = $invoiceItems->firstWhere('item_id', $procedure->id);

                            return [
                                'id' => $procedure->id,
                                'procedure_name' => $procedure->procedure_name,

                            ];
                        })->values();

       
                    }
                }
                break;
         
        }

        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }
}
 
    
    



    public function getAvailableSlots(Request $request)
    {
        try {
            $request->validate([
                'doctor_id'   => 'required|exists:employees,id',
                'bed_id'      => 'required|exists:beds,id',
                'session_id'  => 'required|exists:physical_therapy_sessions,id',
            ], [
                'doctor_id.required'  => 'رقم الطبيب مطلوب',
                'doctor_id.exists'    => 'رقم الطبيب غير موجود',
                'bed_id.required'     => 'رقم السرير مطلوب',
                'bed_id.exists'       => 'رقم السرير غير موجود',
                'session_id.required' => 'رقم الجلسة مطلوب',
                'session_id.exists'   => 'رقم الجلسة غير موجود',
            ]);

            $clinicId = Auth::user()->clinic_id;

            // ❗ احضر تاريخ الحجز من جدول الجلسات
            $session = PhysicalTherapySession::findOrFail($request->session_id);
            $bookingDate = Carbon::parse($session->session_date)->toDateString();

            // وقت اليوم من 08:00 صباحًا إلى 22:00 مساءً
            $dayStart = Carbon::parse($bookingDate . ' 08:00');
            $dayEnd = Carbon::parse($bookingDate . ' 22:00');

            // جلب كل الحجوزات المرتبطة بالطبيب أو السرير في نفس التاريخ
            $bookings = PatientBooking::where('clinic_id', $clinicId)
                ->where('booking_date', $bookingDate)
                ->where(function ($query) use ($request) {
                    $query->where('doctor_id', $request->doctor_id)
                        ->orWhere('bed_id', $request->bed_id);
                })
                ->get();

            $bookedHours = [];

            foreach ($bookings as $booking) {
                $start = Carbon::parse($bookingDate . ' ' . $booking->time_from);
                $end = Carbon::parse($bookingDate . ' ' . $booking->time_to);

                while ($start < $end) {
                    $bookedHours[] = $start->format('H:i');
                    $start->addHour();
                }
            }

            // الساعات المتاحة
            $availableSlots = [];
            $current = $dayStart->copy();

            while ($current < $dayEnd) {
                $hourStart = $current->copy();
                $hourEnd = $current->copy()->addHour();

                if (!in_array($hourStart->format('H:i'), $bookedHours)) {
                    $availableSlots[] = [
                        'from' => $hourStart->format('H:i'),
                        'to'   => $hourEnd->format('H:i'),
                    ];
                }

                $current->addHour();
            }

            return response()->json([
                'status' => true,
                'message' => 'تم جلب الفترات المتاحة بنجاح',
                'available_slots' => $availableSlots,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getAvailableSlotsForLeaser(Request $request)
    {
        try {
            $request->validate([
                'doctor_id'   => 'required|exists:employees,id',
                'bed_id'      => 'required|exists:beds,id',
                'session_id'  => 'required|exists:laser_sessions,id',
            ], [
                'doctor_id.required'  => 'رقم الطبيب مطلوب',
                'doctor_id.exists'    => 'رقم الطبيب غير موجود',
                'bed_id.required'     => 'رقم السرير مطلوب',
                'bed_id.exists'       => 'رقم السرير غير موجود',
                'session_id.required' => 'رقم الجلسة مطلوب',
                'session_id.exists'   => 'رقم الجلسة غير موجود',
            ]);

            $clinicId = Auth::user()->clinic_id;

            // ❗ احضر تاريخ الحجز من جدول الجلسات
            $session = LaserSession::findOrFail($request->session_id);
            $bookingDate = Carbon::parse($session->session_date)->toDateString();

            // وقت اليوم من 08:00 صباحًا إلى 22:00 مساءً
            $dayStart = Carbon::parse($bookingDate . ' 08:00');
            $dayEnd = Carbon::parse($bookingDate . ' 22:00');

            // جلب كل الحجوزات المرتبطة بالطبيب أو السرير في نفس التاريخ
            $bookings = PatientBooking::where('clinic_id', $clinicId)
                ->where('booking_date', $bookingDate)
                ->where(function ($query) use ($request) {
                    $query->where('doctor_id', $request->doctor_id)
                        ->orWhere('bed_id', $request->bed_id);
                })
                ->get();

            $bookedHours = [];

            foreach ($bookings as $booking) {
                $start = Carbon::parse($bookingDate . ' ' . $booking->time_from);
                $end = Carbon::parse($bookingDate . ' ' . $booking->time_to);

                while ($start < $end) {
                    $bookedHours[] = $start->format('H:i');
                    $start->addHour();
                }
            }

            // الساعات المتاحة
            $availableSlots = [];
            $current = $dayStart->copy();

            while ($current < $dayEnd) {
                $hourStart = $current->copy();
                $hourEnd = $current->copy()->addHour();

                if (!in_array($hourStart->format('H:i'), $bookedHours)) {
                    $availableSlots[] = [
                        'from' => $hourStart->format('H:i'),
                        'to'   => $hourEnd->format('H:i'),
                    ];
                }

                $current->addHour();
            }

            return response()->json([
                'status' => true,
                'message' => 'تم جلب الفترات المتاحة بنجاح',
                'available_slots' => $availableSlots,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getAvailableItemsForInsurance(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:insurance_companies,id',
            'type' => 'required|in:procedure,test,medicine,medical_supplies',
        ]);

        $clinicId = Auth::user()->clinic_id;
        $companyId = $request->company_id;
        $type = $request->type;

        $hasCompanyAndTypeData = InsurancePrice::where('clinic_id', $clinicId)
            ->where('company_id', $companyId)
            ->where('item_type', $type)
            ->exists();

        // if (!$hasCompanyAndTypeData) {
        //     return response()->json([
        //         'status' => true,
        //         'data' => [],
        //     ], 200);
        // }

        $data = [];

        switch ($type) {
            case 'procedure':
                $existingProcedureIds = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', 'procedure']
                ])->pluck('item_id');

                $procedures = ClinicProcedure::where('clinic_id', $clinicId)
                    ->whereNotIn('id', $existingProcedureIds)
                    ->get();

                foreach ($procedures as $procedure) {
                    $data[] = [
                        'type' => 'procedure',
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $procedure->price,
                    ];
                }
                break;

            case 'test':
                $existingTestIds = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', 'test']
                ])->pluck('item_id');

                $labs = ClinicLab::where('clinic_id', $clinicId)->get();

                foreach ($labs as $lab) {
                    $tests = ClinicTest::where('clinic_id', $clinicId)
                        ->where('clinic_lab_id', $lab->id)
                        ->whereNotIn('id', $existingTestIds)
                        ->get();

                    foreach ($tests as $test) {
                        $data[] = [
                            'type' => 'test',
                            'lab_id' => $lab->id,
                            'lab_name' => $lab->lab_name,
                            'id' => $test->id,
                            'name' => $test->test_name,
                            'price' => $test->cost,
                        ];
                    }
                }
                break;

            case 'medicine':
            case 'medical_supplies':
                $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';

                $excludedProductCodes = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', $type],
                ])->pluck('item_id')->toArray();

                $stocks = MainStore::where('clinic_id', $clinicId)
                    ->whereHas('category', function ($query) use ($categoryName) {
                        $query->where('category_name', $categoryName);
                    })
                    ->whereNotIn('product_code', $excludedProductCodes)
                    ->orderBy('created_at', 'desc')
                    ->get();

                $grouped = $stocks->groupBy('product_code');

                foreach ($grouped as $group) {
                    $latest = $group->first();
                    $data[] = [
                        'type' => $type,
                        'category' => $categoryName,
                        'id' => $latest->product_code,
                        'name' => $latest->product_name,
                        'price' => $latest->sale_price,
                    ];
                }
                break;
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    public function getAndStoreAvailableItemsForInsurance(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:insurance_companies,id',
            'type' => 'required|in:procedure,test,medicine,medical_supplies',
        ]);

        $clinicId = Auth::user()->clinic_id;
        $companyId = $request->company_id;
        $type = $request->type;

        $data = [];

        switch ($type) {
            case 'procedure':
                $existingIds = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', 'procedure']
                ])->pluck('item_id')->toArray();

                $procedures = ClinicProcedure::where('clinic_id', $clinicId)
                    ->whereNotIn('id', $existingIds)
                    ->get();

                foreach ($procedures as $procedure) {
                    $data[] = [
                        'clinic_id' => $clinicId,
                        'company_id' => $companyId,
                        'item_type' => 'procedure',
                        'item_id' => $procedure->id,
                        'special_price' => $procedure->price,
                    ];
                }
                break;

            case 'test':
                $existingIds = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', 'test']
                ])->pluck('item_id')->toArray();

                $labs = ClinicLab::where('clinic_id', $clinicId)->get();

                foreach ($labs as $lab) {
                    $tests = ClinicTest::where('clinic_id', $clinicId)
                        ->where('clinic_lab_id', $lab->id)
                        ->whereNotIn('id', $existingIds)
                        ->get();

                    foreach ($tests as $test) {
                        $data[] = [
                            'clinic_id' => $clinicId,
                            'company_id' => $companyId,
                            'item_type' => 'test',
                            'item_id' => $test->id,
                            'special_price' => $test->cost,
                        ];
                    }
                }
                break;

            case 'medicine':
            case 'medical_supplies':
                $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';

                $excludedProductCodes = InsurancePrice::where([
                    ['clinic_id', $clinicId],
                    ['company_id', $companyId],
                    ['item_type', $type],
                ])->pluck('item_id')->toArray();

                $stocks = MainStore::where('clinic_id', $clinicId)
                    ->whereHas('category', function ($q) use ($categoryName) {
                        $q->where('category_name', $categoryName);
                    })
                    ->whereNotIn('product_code', $excludedProductCodes)
                    ->orderBy('created_at', 'desc')
                    ->get();

                $grouped = $stocks->groupBy('product_code');

                foreach ($grouped as $group) {
                    $latest = $group->first();
                    $data[] = [
                        'clinic_id' => $clinicId,
                        'company_id' => $companyId,
                        'item_type' => $type,
                        'item_id' => $latest->product_code,
                        'special_price' => $latest->sale_price,
                    ];
                }
                break;
        }

        // تخزين الداتا إن وجدت
        if (!empty($data)) {
            foreach ($data as $row) {
                InsurancePrice::create($row);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'تم إضافة العناصر وتخزينها بنجاح.',
            'item_type' => $type,
            'items' => $data, // نفس الداتا اللي استُخدمت للتخزين
        ]);
    }

    public function getemployeesnotdoctors()
    {
        try {
            $clinicId = Auth::user()->clinic_id;
            $currentUserId = Auth::id();

            $employees = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
                ->where('clinic_id', $clinicId)
                ->where('id', '!=', $currentUserId)
                ->get();

            $result = $employees->map(function ($employee) use ($clinicId) {
                // اجمالي المدفوعات اللي استلمها الموظف من patient_payments
                $totalReceived = DB::table('patient_payments')
                    ->where('clinic_id', $clinicId)
                    ->where('reciever_id', $employee->id)
                    ->sum('paid_amount');

                // لو مفيش مدفوعات أو المجموع = 0 -> ماترجعوش
                if ($totalReceived <= 0) {
                    return null;
                }

                return [
                    'id' => $employee->id,
                    'clinic_name' => $employee->clinic?->clinic_name,
                    'department_name' => $employee->MainDepartment?->department_name,
                    'specilization_name' => $employee->MainSpecilization?->specilization_name,
                    'department_id' => $employee->department_id,
                    'specilization_id' => $employee->specilazation_id,
                    'is_dr' => $employee->is_dr,
                    'is_admin' => '0',
                    'title' => $employee->title,
                    'name' => $employee->name,
                    'job' => $employee->job,
                    'gender' => $employee->gender,
                    'commision' => $employee->commision,
                    'address' => $employee->address,
                    'email' => $employee->email,
                    'mobile' => $employee->mobile,
                    'salary' => $employee->salary,
                    'duty_start_date' => $employee->duty_start_date ? \Carbon\Carbon::parse($employee->duty_start_date)->format('H:i') : null,
                    'duty_end_date' => $employee->duty_end_date ? \Carbon\Carbon::parse($employee->duty_end_date)->format('H:i') : null,
                    'join_date' => $employee->join_date,
                    'nationality' => $employee->nationality,
                    'martial_status' => $employee->martial_status,
                    'created_at' => $employee->created_at,
                    'updated_at' => $employee->updated_at,

                    // 🔹 إضافة المجموع هنا
                    'total_received_payments' => $totalReceived,
                ];
            })
                ->filter() // حذف null entries
                ->values(); // إعادة ترتيب الـ keys

            return response()->json($result);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'error' => 'Failed to fetch employees.',
                'status' => false,
                'message' => $e->getMessage()
            ], 500));
        }
    }

    public function getSalarySummary(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'record_month' => 'required|date_format:Y-m', // مثلاً "2025-08"
        ]);

        $employeeId = $validated['employee_id'];
        $recordMonth = $validated['record_month'];

        $summary = EmployeeSalaryInformation::getSalarySummary($employeeId, $recordMonth);

        if (!$summary) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على الموظف',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $summary,
        ]);
    }

    public function getDentalVariousProcedures(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $items = DentalInputType::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'message' => 'تم جلب بيانات أنواع مدخلات الأسنان بنجاح',
            'status' => true,
            'data' => $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'clinic_id' => $item->clinic_id,
                    'clinic_name' => optional($item->clinic)->clinic_name,
                    'procedure_name' => $item->name,
                    'type' => $item->type,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            }),
        ]);
    }

    public function get_package_list($doctor_id, $clinic_id)
    {
        if (!$doctor_id) {
            return [
                'status' => true,
                'data'   => $this->get_doctors($clinic_id)
            ];
        }

        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->where('id', $doctor_id)
            ->first();

        if (!$doctor) {
            return [
                'status' => false,
                'message' => 'الطبيب غير موجود'
            ];
        }

        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
            ->where('main_specilization_id', $doctor->specilazation_id)
            ->first();

        if (!$clinicSpec) {
            return [
                'status' => false,
                'message' => 'لا يوجد تخصص مرتبط بالطبيب'
            ];
        }

        $packages = Package::where('clinic_id', $clinic_id)
            ->where('clinic_specialization_id', $clinicSpec->id)
            ->get(['id', 'package_name as name', 'price']);

        $data[] = [
            'id'      => $doctor->id,
            'name'    => $doctor->name,
            'type_id' => 'package',
            'items'   => $packages,
        ];

        return [
            'status' => true,
            'data'   => $data
        ];
    }
    
    
    public function get_package_name_price($doctor_id, $clinic_id)
    {
        if (!$doctor_id) {
            return response()->json([
                'status' => true,
                'data'   => $this->get_doctors($clinic_id)
            ]);
        }
    
        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->where('id', $doctor_id)
            ->first();
    
        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'الطبيب غير موجود'
            ], 404);
        }
    
        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
            ->where('main_specilization_id', $doctor->specilazation_id)
            ->first();
    
        if (!$clinicSpec) {
            return response()->json([
                'status' => true,
                'data' => []
            ]);
        }
    
        $packages = Package::where('clinic_id', $clinic_id)
            ->where('clinic_specialization_id', $clinicSpec->id)
            ->get(['id', 'package_name as name', 'price']);
    
        $items = $packages->map(function ($pkg) {
            return [
                'id'    => $pkg->id,
                'name'  => $pkg->name,
                'price' => $pkg->price,
            ];
        });
    
        return response()->json([
            'status' => true,
            'data'   => $items->values()
        ]);
    }


    protected function get_doctors($clinic_id)
    {
        $doctors = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->get(['id', 'name']);

        $packages = Package::where('clinic_id', $clinic_id)
            ->get(['id', 'package_name as name', 'price']);

        $data = [];
        foreach ($doctors as $doctor) {
            $data[] = [
                'id'      => $doctor->id,
                'name'    => $doctor->name,
                'type_id' => 'package',
                'items'   => $packages,
            ];
        }

        return $data;
    }
    
 public function getItemsByType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:procedure,test,medicine,medical_supplies,package',
            'source_id' => 'nullable|integer', // دكتور / معمل / مخزن فرعى
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422));
        }

        $type = $request->input('type');
        $sourceId = $request->input('source_id');
        $clinic_id = Auth::user()->clinic_id;
        $data = [];

        switch ($type) {
            case 'procedure':
                if ($sourceId) {
                    // doctor_id = $sourceId
                    $doctor = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->find($sourceId);

                    if ($doctor) {
                        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                            ->where('main_specilization_id', $doctor->specilazation_id)
                            ->first();

                        if ($clinicSpec) {
                            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                                ->where('clinic_specialization_id', $clinicSpec->id)
                                ->get();

                            $items = $procedures->map(fn($p) => [
                                'id' => $p->id,
                                'name' => $p->procedure_name,
                                // 'source_id' => $sourceId
                            ])->values();

                            $data[] = [
                                'id' => $doctor->id,
                                'name' => $doctor->name,
                                'type_id' => 'doctor',
                                'items' => $items,
                            ];
                        }
                    }
                } else {
                    // كل الدكاترة
                    $doctors = Employee::where('clinic_id', $clinic_id)
                        ->where('is_dr', '1')
                        ->get(['id', 'name']);

                    foreach ($doctors as $doctor) {
                        $procedures = ClinicProcedure::where('clinic_id', $clinic_id)->get();

                        $items = $procedures->map(fn($p) => [
                            'id' => $p->id,
                            'name' => $p->procedure_name,
                            // 'price' => $p->price,
                            // 'source_id' => $doctor->id
                        ])->values();

                        $data[] = [
                            'id' => $doctor->id,
                            'name' => $doctor->name,
                            'type_id' => 'doctor',
                            'items' => $items,
                        ];
                    }
                }
                break;

            case 'package':
                return $this->get_package_list($sourceId, $clinic_id);
                break;

            case 'test':
                if ($sourceId) {
                    // lab_id = $sourceId
                    $lab = ClinicLab::where('clinic_id', $clinic_id)->find($sourceId);
                    if ($lab) {
                        $tests = ClinicTest::where('clinic_id', $clinic_id)
                            ->where('clinic_lab_id', $lab->id)
                            ->get();

                        $items = $tests->map(fn($t) => [
                            'id' => $t->id,
                            'name' => $t->test_name,
                            // 'price' => $t->cost,
                            // 'source_id' => $sourceId
                        ])->values();

                        $data[] = [
                            'id' => $lab->id,
                            'name' => $lab->lab_name,
                            'type_id' => 'lab',
                            'items' => $items,
                        ];
                    }
                } else {
                    // كل المعامل
                    $labs = ClinicLab::where('clinic_id', $clinic_id)->get(['id', 'lab_name as name']);

                    foreach ($labs as $lab) {
                        $tests = ClinicTest::where('clinic_id', $clinic_id)
                            ->where('clinic_lab_id', $lab->id)
                            ->get();

                        $items = $tests->map(fn($t) => [
                            'id' => $t->id,
                            'name' => $t->test_name,
                            // 'price' => $t->cost,
                            // 'source_id' => $lab->id
                        ])->values();

                        $data[] = [
                            'id' => $lab->id,
                            'name' => $lab->name,
                            'type_id' => 'lab',
                            'items' => $items
                        ];
                    }
                }
                break;

            case 'medicine':
            case 'medical_supplies':
                $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';

                if ($sourceId) {
                    // sub_store_id = $sourceId
                    $stocks = SubStoreStock::where('clinic_id', $clinic_id)
                        ->where('sub_store_id', $sourceId)
                        ->whereHas('mainStore.category', function ($q) use ($categoryName) {
                            $q->where('category_name', $categoryName);
                        })
                        ->with(['mainStore:id,product_name'])
                        ->get();

                    $items = $stocks
                        ->sortByDesc('created_at')
                        ->groupBy('product_code')
                        ->map(function ($groupedStocks) use ($sourceId) {
                            $latest = $groupedStocks->first();
                            return [
                                'id' => $latest->product_code,
                                'name' => $latest->mainStore->product_name ?? '',
                                // 'price' => $latest->selling_price,
                                // 'source_id' => $sourceId
                            ];
                        })->values();

                    $data[] = [
                        'id' => $sourceId,
                        'name' => 'المخزن الفرعى',
                        'type_id' => 'sub-store',
                        'items' => $items
                    ];
                } else {
                    // كل المخازن الفرعية
                    $stocks = SubStoreStock::where('clinic_id', $clinic_id)
                        ->whereHas('mainStore.category', function ($query) use ($categoryName) {
                            $query->where('category_name', $categoryName);
                        })
                        ->with(['mainStore:id,product_name', 'subStore:id,store_name'])
                        ->get();

                    $grouped = $stocks->groupBy('sub_store_id');

                    foreach ($grouped as $subStoreId => $group) {
                        $storeName = $group->first()->subStore->store_name ?? 'Unknown Store';

                        $items = $group
                            ->sortByDesc('created_at')
                            ->groupBy('product_code')
                            ->map(function ($groupedStocks) use ($subStoreId) {
                                $latest = $groupedStocks->first();
                                return [
                                    'id' => $latest->product_code,
                                    'name' => $latest->mainStore->product_name ?? '',
                                    // 'price' => $latest->selling_price,
                                    // 'source_id' => $subStoreId
                                ];
                            })->values();

                        $data[] = [
                            'id' => $subStoreId,
                            'name' => $storeName,
                            'type_id' => 'sub-store',
                            'items' => $items
                        ];
                    }
                }
                break;
        }

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }
    
    
    
    
public function getPatientItemsOnly(Request $request)
{
    $validator = Validator::make($request->all(), [
        'patient_id' => 'required|exists:patients,id',
        'type' => 'required|in:procedure,test,medicine,medical_supplies,package',
        'source_id' => 'nullable|integer',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 422));
    }

    $patient = Patient::withTrashed()->find($request->patient_id);
    if (!$patient) {
        return response()->json(['status' => false, 'message' => 'المريض غير موجود.'], 404);
    }
    if ($patient->trashed()) {
        return response()->json(['status' => false, 'message' => 'المريض تم حذفه.'], 410);
    }

    $clinic_id = Auth::user()->clinic_id;
    $type = $request->type;
    $sourceId = $request->source_id;
    $paymentMethod = $patient->payment_method;
    $coveragePercentage = 0;

    if ($paymentMethod === 'insurance' && $patient->coverage_category_id) {
        $coverage = CoverageCategory::find($patient->coverage_category_id);
        $coveragePercentage = $coverage?->coverage_percentage ?? 0;
    }

    $items = collect();

    switch ($type) {
        case 'procedure':
            if (!$sourceId) {
                return response()->json(['status' => false, 'message' => 'يجب إرسال doctor_id كمصدر.'], 422);
            }

            $doctor = Employee::where('clinic_id', $clinic_id)->where('is_dr', '1')->find($sourceId);
            if (!$doctor) {
                return response()->json(['status' => false, 'message' => 'الدكتور غير موجود.'], 404);
            }

            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                ->where('main_specilization_id', $doctor->specilazation_id)
                ->first();

            if (!$clinicSpec) {
                return response()->json(['status' => true, 'data' => []]);
            }

            $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                ->where('clinic_specialization_id', $clinicSpec->id)
                ->get();

            if ($paymentMethod === 'insurance') {
                $insurancePrices = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'procedure'
                ])->get()->keyBy('item_id');

                $items = $procedures->map(function ($procedure) use ($insurancePrices, $coveragePercentage) {
                    $basePrice = $insurancePrices[$procedure->id]->special_price ?? $procedure->price;
                    $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                    $patientPayable = $basePrice - $insuranceCovered;
                    return [
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $patientPayable,
                        'insurance_covered_amount' => $insuranceCovered,
                    ];
                });
            } else {
                $items = $procedures->map(fn($p) => [
                    'id' => $p->id,
                    'name' => $p->procedure_name,
                    'price' => $p->price,
                ]);
            }
            break;

        case 'test':
            if (!$sourceId) {
                return response()->json(['status' => false, 'message' => 'يجب إرسال lab_id كمصدر.'], 422);
            }

            $lab = ClinicLab::where('clinic_id', $clinic_id)->find($sourceId);
            if (!$lab) {
                return response()->json(['status' => false, 'message' => 'المعمل غير موجود.'], 404);
            }

            $tests = ClinicTest::where('clinic_id', $clinic_id)
                ->where('clinic_lab_id', $lab->id)
                ->get();

            if ($paymentMethod === 'insurance') {
                $insurancePrices = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'test'
                ])->get()->keyBy('item_id');

                $items = $tests->map(function ($test) use ($insurancePrices, $coveragePercentage) {
                    $basePrice = $insurancePrices[$test->id]->special_price ?? $test->cost;
                    $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                    $patientPayable = $basePrice - $insuranceCovered;
                    return [
                        'id' => $test->id,
                        'name' => $test->test_name,
                        'price' => $patientPayable,
                        'insurance_covered_amount' => $insuranceCovered,
                    ];
                });
            } else {
                $items = $tests->map(fn($t) => [
                    'id' => $t->id,
                    'name' => $t->test_name,
                    'price' => $t->cost,
                ]);
            }
            break;

        case 'medicine':
        case 'medical_supplies':
            if (!$sourceId) {
                return response()->json(['status' => false, 'message' => 'يجب إرسال sub_store_id كمصدر.'], 422);
            }

            $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';

            $stocks = SubStoreStock::where('clinic_id', $clinic_id)
                ->where('sub_store_id', $sourceId)
                ->whereHas('mainStore.category', fn($q) => $q->where('category_name', $categoryName))
                ->with(['mainStore:id,product_name'])
                ->get();

            if ($paymentMethod === 'insurance') {
                $insurancePrices = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => $type
                ])->get()->keyBy('item_id');

                $items = $stocks
                    ->sortByDesc('created_at')
                    ->groupBy('product_code')
                    ->map(function ($groupedStocks) use ($insurancePrices, $coveragePercentage) {
                        $latest = $groupedStocks->first();
                        $key = $latest->product_code;
                        $basePrice = $insurancePrices->get($key)?->special_price ?? $latest->selling_price;
                        $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                        $patientPayable = $basePrice - $insuranceCovered;
                        return [
                            'id' => $latest->product_code,
                            'name' => $latest->mainStore->product_name ?? '',
                            'price' => $patientPayable,
                            'insurance_covered_amount' => $insuranceCovered,
                        ];
                    })->values();
            } else {
                $items = $stocks
                    ->sortByDesc('created_at')
                    ->groupBy('product_code')
                    ->map(function ($groupedStocks) {
                        $latest = $groupedStocks->first();
                        return [
                            'id' => $latest->product_code,
                            'name' => $latest->mainStore->product_name ?? '',
                            'price' => $latest->selling_price,
                        ];
                    })->values();
            }
            break;

        case 'package':
            return $this->get_package_name_price($sourceId, $clinic_id);
    }

    return response()->json([
        'status' => true,
        'data' => $items->values(),
    ]);
}


}
