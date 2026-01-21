<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Helpers\PriceHelper;
use App\Models\StoreItemLog;
use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Events\WalletUpdated;
use App\Events\ProductExpired;
use App\Models\admin\Employee;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use Illuminate\Support\Facades\DB;
use App\Helpers\NotificationHelper;
use App\Models\user\InsurancePrice;
use App\Models\user\InsuranceClaim;
use App\Models\user\PatientInvoice;
use App\Models\user\PatientPayment;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\user\PatientInvoiceItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\PatientInvoiceResource;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\user\SubStoreStock;
use App\Models\user\CoverageCategory;
use App\Models\user\ClinicPackage;

class PatientsInvoiceController extends Controller
{

        public function index(Request $request)
        {
            $clinicId = Auth::user()->clinic_id;
            $invoiceNo = $request->input('invoice_no');
            $patientId = $request->input('patient_id');
        
            $query = PatientInvoice::with([
                'items',
                'clinic:id,clinic_name',
                'patient:id,patient_name,doctor_id',
                'patient.doctor:id,name'
            ])
                ->where('clinic_id', $clinicId);
        
            // ✅ فلترة برقم الفاتورة
            if ($invoiceNo) {
                $invoice = $query->where('invoice_no', $invoiceNo)->first();
        
                if (!$invoice) {
                    return response()->json([
                        'status' => false,
                        'message' => 'رقم الفاتورة غير موجود',
                    ], 404);
                }
        
                $invoiceData = new PatientInvoiceResource($invoice);
                $dataArray = $invoiceData->toArray(request());
                $dataArray['patient_id'] = $invoice->patient_id;
        
                return response()->json([
                    'status' => true,
                    'invoice' => $dataArray,
                ]);
            }
        
            // ✅ فلترة برقم المريض
            if ($patientId) {
                $query->where('patient_id', $patientId);
            }
        
            $invoices = $query->get();
        
            return response()->json([
                'status' => true,
                'invoices' => PatientInvoiceResource::collection($invoices),
            ]);
        }





        // public function getInvByNo(Request $request)
        // {
        //     $clinicId = Auth::user()->clinic_id;
        //     $invoiceNo = $request->input('invoice_no');
        
        //     $query = PatientInvoice::with([
        //         'items',
        //         'clinic:id,clinic_name',
        //         'patient:id,patient_name,doctor_id',
        //         'patient.doctor:id,name'
        //     ])->where('clinic_id', $clinicId);
        
        //     // ✅ إذا تم إرسال رقم فاتورة
        //     if ($invoiceNo) {
        //         $invoice = $query->where('invoice_no', $invoiceNo)->first();
        
        //         if (!$invoice) {
        //             return response()->json([
        //                 'status' => false,
        //                 'message' => 'رقم الفاتورة غير موجود',
        //             ], 404);
        //         }
        
        //         $invoiceData = new PatientInvoiceResource($invoice);
        //         $dataArray = $invoiceData->toArray($request);
        //         $dataArray['patient_id'] = $invoice->patient_id;
        
        //         return response()->json([
        //             'status' => true,
        //             'invoice' => $dataArray,
        //         ]);
        //     }
        
        //     // ✅ إذا لم يتم إرسال رقم فاتورة، جلب كل الفواتير
        //     $invoices = $query->get();
        
        //     return response()->json([
        //         'status' => true,
        //         'invoices' => PatientInvoiceResource::collection($invoices),
        //     ]);
        // }






        public function getInvByNo(Request $request)
        {
            $invoiceNo = $request->input('invoice_no');
            $clinicId = Auth::user()->clinic_id;
        
            if (!$invoiceNo) {
                return response()->json([
                    'status' => false,
                    'message' => 'من فضلك أرسل رقم الفاتورة',
                ], 400);
            }
        
            $invoice = PatientInvoice::with([
                'items.doctor:id,name',
                'clinic:id,clinic_name',
                'patient:id,patient_name,doctor_id,payment_method,insurance_company_id,coverage_category_id',
                'patient.doctor:id,name',
            ])
                ->where('clinic_id', $clinicId)
                ->where('invoice_no', $invoiceNo)
                ->first();
        
            if (!$invoice) {
                return response()->json([
                    'status' => true,
                    'invoice' => (object)[],
                ]);
            }
        
            $patient = $invoice->patient;
            $insuranceData = null;
        
            // ✅ حالة التأمين
            if ($invoice->payment_method === 'insurance') {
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
        
                    // ✅ نحسب التأمين لكل عنصر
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
        
            // ✅ تجهيز بيانات الفاتورة
            $invoiceResource = new PatientInvoiceResource($invoice);
            $invoiceArray = $invoiceResource->toArray($request);
        
            // ✅ بناء items بالتفاصيل الكاملة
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
                    $patientTotal = max(0, $grossTotal - $item->insurance_covered_amount);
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
                    'total_price' => round($patientTotal, 2),
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                    'from_back' => true,
                ];
        
                if ($patient->payment_method === 'insurance' && isset($item->insurance_covered_amount)) {
                    $itemData['insurance_covered_amount'] = $item->insurance_covered_amount;
                }
        
                return $itemData;
            })->values()->toArray();
        
            // ✅ إضافة بيانات التأمين في منتصف الـ array بعد remaining_amount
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





    public function getInvoicesByPatientId(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;
        $patientId = $request->input('patient_id');
        $invoiceNo = $request->input('invoice_no');

        if (!$patientId) {
            return response()->json([
                'status' => false,
                'message' => 'برجاء إدخال رقم المريض',
            ], 422);
        }

        // التأكد من أن المريض ينتمي لنفس العيادة
        $patient = Patient::where('id', $patientId)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'رقم المريض غير صحيح أو لا ينتمي لنفس العيادة',
            ], 404);
        }

        $query = PatientInvoice::with([
            'items',
            'clinic:id,clinic_name',
            'patient:id,patient_name',
        ])->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);

        if ($invoiceNo) {
            $query->where('invoice_no', $invoiceNo);
        }

        $invoices = $query->get();

        return response()->json([
            'status' => true,
            'invoices' => PatientInvoiceResource::collection($invoices)
        ]);
    }
    
    
    
        public function getAllPatientInvoicesForClinic(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

    
        // استعلام الفواتير المغلقة لنفس العيادة
        $query = PatientInvoice::with([
            'items',
            'clinic:id,clinic_name',
            'patient:id,patient_name',
        ])->where('clinic_id', $clinicId);
    

    
        $invoices = $query->get();
    
        return response()->json([
            'status' => true,
            'invoices' => PatientInvoiceResource::collection($invoices)
        ]);
    }




        public function getClosedInvoicesByClinic(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;
    
        // تقدر تضيف فلترة على رقم الفاتورة لو عايز (اختيارى)
        $invoiceNo = $request->input('invoice_no');
    
        // استعلام الفواتير المغلقة لنفس العيادة
        $query = PatientInvoice::with([
            'items',
            'clinic:id,clinic_name',
            'patient:id,patient_name',
        ])->where('clinic_id', $clinicId)
          ->where('status', 'close');
    
        if ($invoiceNo) {
            $query->where('invoice_no', $invoiceNo);
        }
    
        $invoices = $query->get();
    
        return response()->json([
            'status' => true,
            'invoices' => PatientInvoiceResource::collection($invoices)
        ]);
    }

        public function getOpenedInvoicesByClinic(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;
    
        // تقدر تضيف فلترة على رقم الفاتورة لو عايز (اختيارى)
        $invoiceNo = $request->input('invoice_no');
    
        // استعلام الفواتير المغلقة لنفس العيادة
        $query = PatientInvoice::with([
            'items',
            'clinic:id,clinic_name',
            'patient:id,patient_name',
        ])->where('clinic_id', $clinicId)
          ->where('status', 'opened');
    
        if ($invoiceNo) {
            $query->where('invoice_no', $invoiceNo);
        }
    
        $invoices = $query->get();
    
        return response()->json([
            'status' => true,
            'invoices' => PatientInvoiceResource::collection($invoices)
        ]);
    }




    // public function store(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'patient_id' => 'required|exists:patients,id',
    //         'items' => 'required|array',
    //         'items.*.item_id' => 'required',
    //         'items.*.item_type' => 'required|in:procedure,test,medicine,medical_supplies,package',
    //         // price يكون nullable لأننا لا نعتمد على السعر للـ insurance، لكن نحتاجه للـ cash
    //         'items.*.price' => 'nullable|numeric',
    //         'items.*.qty' => 'required|numeric|min:1',
    //         'items.*.doctor_id' => 'nullable|exists:employees,id',
    //         'items.*.source_id' => 'nullable',
    //         'items.*.id' => 'nullable|exists:patient_invoice_items,id',
    //         'discount' => 'nullable|numeric',
    //         'tax' => 'nullable|numeric|min:0|max:100',
    //         'paid_amount' => 'nullable|numeric',
    //     ]);
    
    //         if ($validator->fails()) {
    //             throw new HttpResponseException(
    //                 response()->json([
    //                     'status'  => false,
    //                     'message' => $validator->errors()->first(), // أول رسالة خطأ تظهر فى الـ popup
    //                     'errors'  => $validator->errors(),          // كل الرسائل ترجع هنا
    //                 ], 422)
    //             );
    //         }

    
    //     $data = $validator->validated();
    //     $clinic_id = Auth::user()->clinic_id;
    
    //     $patient = Patient::find($data['patient_id']);
    //     $payment_method = $patient?->payment_method ?? 'cash';
    
    //     // coverage percent (لو تأمين)
    //     // $coveragePercent = 0;
    //     // if ($payment_method === 'insurance' && $patient?->coverage_category_id) {
    //     //     $coveragePercent = CoverageCategory::where('id', $patient->coverage_category_id)
    //     //         ->value('coverage_percentage') ?? 0;
    //     // }
        
    //     $coveragePercent = ($payment_method === 'insurance' && $patient?->insurance_company_id && $patient?->coverage_category_id)
    //     ? CoverageCategory::where('id', $patient->coverage_category_id)->value('coverage_percentage') ?? 0
    //     : 0;

    
    //     // احصل أو أنشئ الفاتورة المفتوحة
    //     $invoice = PatientInvoice::firstOrCreate([
    //         'patient_id' => $data['patient_id'],
    //         'clinic_id' => $clinic_id,
    //         'status' => 'opened',
    //     ], [
    //         'invoice_no' => (new PriceHelper)->generateInvoiceNumber($clinic_id),
    //         'total_price' => 0,
    //         'payment_method' => $payment_method,
    //     ]);
    
    //     // نجمع ids اللى جات من الclient عشان نحذف الباقي
    //     $incomingIds = collect($data['items'])->pluck('id')->filter()->toArray();
    
    //     PatientInvoiceItem::where('patient_invoice_id', $invoice->id)
    //         ->when(count($incomingIds), function ($query) use ($incomingIds) {
    //             $query->whereNotIn('id', $incomingIds);
    //         })
    //         ->delete();
    
    //     // مجموع ما يتحمله المريض قبل الخصم/الضريبة (نستخدمه فى حساب الفاتورة)
    //     $total_before_discount = 0;
    
    //     // مجموع ما ستتحمله الشركة (مجموع حصة الشركة لكل سطر) — هذا هو مبلغ المطالبة الذي سنسجله
    //     $company_total_before_adjust = 0;
    
    //     // لو احتجت المجموع الأصلي (basePrice * qty) ممكن تستخدمه لاحقًا، هنا نخزنه لو لزم
    //     $combined_original_total = 0;
    
    //     // نمر على كل عنصر من العناصر الواردة
    //     foreach ($data['items'] as $itemInput) {
    //         $itemId = $itemInput['item_id'];
    //         $itemType = $itemInput['item_type'];
    //         $qty = $itemInput['qty'];
    //         $sourceId = $itemInput['source_id'] ?? null;
    //         $doctorId = $itemInput['doctor_id'] ?? null;
    //         $incomingItemRecordId = $itemInput['id'] ?? null;
    
    //         // حساب السعر حسب طريقة الدفع
    //         if ($payment_method === 'cash') {
    //             // في حالة الكاش: السعر لازم يكون مرسل من الفرونت
    //             if (!isset($itemInput['price'])) {
    //                 throw new HttpResponseException(response()->json([
    //                     'status' => false,
    //                     'message' => "السعر مفقود لعنصر من نوع cash (item_id: {$itemId}).",
    //                 ], 422));
    //             }
    //             $unitPriceForPatient = $itemInput['price'];
    //             $companyCoveredPerUnit = 0;
    //             // base price (لأغراض سجل أو حسابات إضافية) نعّرفه كسعر الوحدة في الكاش
    //             $basePrice = $itemInput['price'];
    //         } else {
    //             // حالة التأمين: لا نعتمد على السعر المرسل، نحسب من DB حسب type (مثل getPatientItems)
    //             switch ($itemType) {
    //                 case 'procedure':
    //                     $basePrice = InsurancePrice::where([
    //                             'clinic_id' => $clinic_id,
    //                             'company_id' => $patient->insurance_company_id,
    //                             'item_type' => 'procedure',
    //                             'item_id' => $itemId
    //                         ])->value('special_price')
    //                         ?? ClinicProcedure::where('id', $itemId)->value('price');
    //                     break;
    
    //                 case 'test':
    //                     $basePrice = InsurancePrice::where([
    //                             'clinic_id' => $clinic_id,
    //                             'company_id' => $patient->insurance_company_id,
    //                             'item_type' => 'test',
    //                             'item_id' => $itemId
    //                         ])->value('special_price')
    //                         ?? ClinicTest::where('id', $itemId)->value('cost');
    //                     break;
    
    //                 case 'medicine':
    //                 case 'medical_supplies':
    //                     // حاول نجيب special_price من insurance_prices (item_id يكون عادة product_code)
    //                     $basePrice = InsurancePrice::where([
    //                             'clinic_id' => $clinic_id,
    //                             'company_id' => $patient->insurance_company_id,
    //                             'item_type' => $itemType,
    //                             'item_id' => $itemId
    //                         ])->value('special_price');
    
    //                     if (!$basePrice) {
    //                         // fallback للسعر الموجود في المخزن الفرعي (لو معطى sourceId) أو أول سعر متاح
    //                         if ($sourceId) {
    //                             $basePrice = SubStoreStock::where([
    //                                 'clinic_id' => $clinic_id,
    //                                 'sub_store_id' => $sourceId,
    //                                 'product_code' => $itemId,
    //                             ])->value('selling_price');
    //                         }
    //                         if (!$basePrice) {
    //                             // حاول من main store
    //                             $basePrice = MainStore::where('product_code', $itemId)->value('selling_price');
    //                         }
    //                     }
    //                     break;
    
    //                 case 'package':
    //                     // لو عندك جدول للباكيجات
    //                     $basePrice = InsurancePrice::where([
    //                             'clinic_id' => $clinic_id,
    //                             'company_id' => $patient->insurance_company_id,
    //                             'item_type' => 'package',
    //                             'item_id' => $itemId
    //                         ])->value('special_price')
    //                         ?? ClinicPackage::where('id', $itemId)->value('price') ?? 0;
    //                     break;
    
    //                 default:
    //                     $basePrice = 0;
    //             }
    
    //             $companyCoveredPerUnit = ($basePrice * $coveragePercent) / 100;
    //             $unitPriceForPatient = $basePrice - $companyCoveredPerUnit;
    //         }
    
    //         // تحقق أساسي
    //         if ($qty <= 0 || $unitPriceForPatient <= 0) {
    //             throw new HttpResponseException(response()->json([
    //                 'status' => false,
    //                 'message' => 'لا يمكن تسجيل عنصر بقيمة أو كمية صفر. يرجى التحقق من السعر أو الكمية.',
    //             ], 422));
    //         }
    
    //         // اجماليات خاصة بالسطر
    //         $lineTotalForPatient = $qty * $unitPriceForPatient;
    //         $lineCompanyShare = ($companyCoveredPerUnit ?? 0) * $qty;
    //         $lineOriginalTotal = ($basePrice ?? $unitPriceForPatient) * $qty;
    
    //         // حفظ اجماليات للمجموع النهائي
    //         $total_before_discount += $lineTotalForPatient;
    //         $company_total_before_adjust += $lineCompanyShare;
    //         $combined_original_total += $lineOriginalTotal;
    
    //         // الآن نتابع منطق التحديث/الإنشاء للسطر كما عندك — مع استخدام $unitPriceForPatient كـ price
    //         if ($incomingItemRecordId) {
    //             $invoiceItem = PatientInvoiceItem::where('id', $incomingItemRecordId)
    //                 ->where('patient_invoice_id', $invoice->id)
    //                 ->first();
    
    //             if (!$invoiceItem) {
    //                 throw new HttpResponseException(response()->json([
    //                     'status' => false,
    //                     'message' => "العنصر ذو المعرف {$incomingItemRecordId} غير موجود في الفاتورة.",
    //                 ], 422));
    //             }
    
    //             // قيم قديمة قبل التعديل (لاحتساب الفرق بالمخزن)
    //             $oldQty = $invoiceItem->qty;
    //             $oldItemType = $invoiceItem->item_type;
    //             $oldItemId = $invoiceItem->item_id;
    //             $oldSourceId = $invoiceItem->source_id;
    
    //             // إذا كان الصنف من medicine/medical_supplies ونوع أو كود الصنف اتغير، نرجّع الكمية القديمة للمخزن القديم
    //             if (in_array($oldItemType, ['medicine', 'medical_supplies'])) {
    //                 if ($oldSourceId) {
    //                     $oldSubStock = SubStoreStock::where([
    //                         'clinic_id' => $clinic_id,
    //                         'sub_store_id' => $oldSourceId,
    //                         'product_code' => $oldItemId,
    //                     ])->first();
    
    //                     if ($oldSubStock) {
    //                         $oldSubStock->increment('quantity', $oldQty);
    //                     }
    //                 }
    //             }
    
    //             // لو الصنف الجديد من medicine/medical_supplies، نخصم الفرق من المخزن الجديد
    //             if (in_array($itemType, ['medicine', 'medical_supplies'])) {
    //                 $newSubStock = SubStoreStock::where([
    //                     'clinic_id' => $clinic_id,
    //                     'sub_store_id' => $sourceId,
    //                     'product_code' => $itemId,
    //                 ])->first();
    
    //                 if (!$newSubStock) {
    //                     throw new HttpResponseException(response()->json([
    //                         'status' => false,
    //                         'message' => 'العنصر غير موجود في المخزن الفرعي المحدد.',
    //                     ], 422));
    //                 }
    
    //                 if ($oldItemId == $itemId && $oldSourceId == $sourceId) {
    //                     $diff = $qty - $oldQty;
    //                     if ($diff > 0) {
    //                         if ($newSubStock->quantity < $diff) {
    //                             throw new HttpResponseException(response()->json([
    //                                 'status' => false,
    //                                 'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($newSubStock->mainStore->product_name ?? $itemId),
    //                             ], 422));
    //                         }
    //                         $newSubStock->decrement('quantity', $diff);
    //                     } elseif ($diff < 0) {
    //                         $newSubStock->increment('quantity', abs($diff));
    //                     }
    //                 } else {
    //                     if ($newSubStock->quantity < $qty) {
    //                         throw new HttpResponseException(response()->json([
    //                             'status' => false,
    //                             'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($newSubStock->mainStore->product_name ?? $itemId),
    //                         ], 422));
    //                     }
    //                     $newSubStock->decrement('quantity', $qty);
    //                 }
    //             }
    
    //             // تحديث السطر (نستخدم السعر بعد خصم حصة التأمين في حالة التأمين)
    //             $invoiceItem->update([
    //                 'item_id' => $itemId,
    //                 'item_type' => $itemType,
    //                 'qty' => $qty,
    //                 'price' => $unitPriceForPatient,
    //                 'total' => $lineTotalForPatient,
    //                 'doctor_id' => $doctorId,
    //                 'source_id' => $sourceId,
    //             ]);
    
    //             // سجل المخزن (StoreItemLog)
    //             if (in_array($itemType, ['medicine', 'medical_supplies'])) {
    //                 $logData = [
    //                     'clinic_id' => $clinic_id,
    //                     'sub_store_id' => $sourceId,
    //                     'invoice_no' => $invoice->invoice_no,
    //                     'patient_id' => $request->patient_id,
    //                     'employee_id' => Auth::user()->employee_id,
    //                     'item_code' => $itemId,
    //                     'item_name' => $this->getItemNameStrict($itemType, $itemId),
    //                     'item_type' => $itemType,
    //                 ];
    
    //                 $existingLog = StoreItemLog::where($logData)->first();
    
    //                 if ($existingLog) {
    //                     $existingLog->qty = $qty;
    //                     $existingLog->save();
    //                 } else {
    //                     StoreItemLog::create(array_merge($logData, ['qty' => $qty]));
    //                 }
    //             }
    
    //             // عمولة الطبيب (لو إجراء)
    //             if ($itemType === 'procedure' && $doctorId) {
    //                 $itemName = $this->getItemNameStrict($itemType, $itemId);
    //                 $doctor = Employee::find($doctorId);
    //                 $commitionAmount = ($doctor->commision ?? 0) * ($lineTotalForPatient) / 100;
    
    //                 DoctorCommition::updateOrCreate([
    //                     'doctor_id' => $doctorId,
    //                     'patient_id' => $data['patient_id'],
    //                     'item_name' => $itemName,
    //                     'type' => 'procedure',
    //                     'price' => $lineTotalForPatient,
    //                 ], [
    //                     'commition_amount' => $commitionAmount,
    //                     'employee_commition' => $doctor->commision,
    //                 ]);
    //             }
    //         } else {
    //             // لا id => إنشاء سطر جديد
    //             if (in_array($itemType, ['medicine', 'medical_supplies'])) {
    //                 $subStock = SubStoreStock::where([
    //                     'clinic_id' => $clinic_id,
    //                     'sub_store_id' => $sourceId,
    //                     'product_code' => $itemId,
    //                 ])->first();
    
    //                 if (!$subStock) {
    //                     throw new HttpResponseException(response()->json([
    //                         'status' => false,
    //                         'message' => 'العنصر غير موجود في المخزن الفرعي المحدد.',
    //                     ], 422));
    //                 }
    
    //                 if ($subStock->quantity < $qty) {
    //                     throw new HttpResponseException(response()->json([
    //                         'status' => false,
    //                         'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($subStock->mainStore->product_name ?? $itemId),
    //                     ], 422));
    //                 }
    
    //                 $subStock->decrement('quantity', $qty);
    
    //                 // سجل المخزن
    //                 $logData = [
    //                     'clinic_id' => $clinic_id,
    //                     'sub_store_id' => $subStock->sub_store_id,
    //                     'invoice_no' => $invoice->invoice_no,
    //                     'patient_id' => $request->patient_id,
    //                     'employee_id' => Auth::user()->employee_id,
    //                     'item_code' => $subStock->mainStore->product_code ?? $itemId,
    //                     'item_name' => $this->getItemNameStrict($itemType, $itemId),
    //                     'item_type' => $itemType,
    //                 ];
    
    //                 $existingLog = StoreItemLog::where($logData)->first();
    
    //                 if ($existingLog) {
    //                     $existingLog->qty = ($existingLog->qty ?? 0) + $qty;
    //                     $existingLog->save();
    //                 } else {
    //                     StoreItemLog::create(array_merge($logData, ['qty' => $qty]));
    //                 }
    //             }
    
    //             // إنشاء سطر الفاتورة بالسعر بعد حساب التأمين
    //             $created = PatientInvoiceItem::create([
    //                 'patient_invoice_id' => $invoice->id,
    //                 'item_id' => $itemId,
    //                 'item_type' => $itemType,
    //                 'qty' => $qty,
    //                 'price' => $unitPriceForPatient,
    //                 'total' => $lineTotalForPatient,
    //                 'doctor_id' => $doctorId,
    //                 'source_id' => $sourceId,
    //             ]);
    
    //             // عمولة الطبيب (لو إجراء)
    //             if ($itemType === 'procedure' && $doctorId) {
    //                 $itemName = $this->getItemNameStrict($itemType, $itemId);
    //                 $doctor = Employee::find($doctorId);
    //                 $commitionAmount = ($doctor->commision ?? 0) * ($lineTotalForPatient) / 100;
    
    //                 DoctorCommition::updateOrCreate([
    //                     'doctor_id' => $doctorId,
    //                     'patient_id' => $data['patient_id'],
    //                     'item_name' => $itemName,
    //                     'type' => 'procedure',
    //                     'price' => $lineTotalForPatient,
    //                 ], [
    //                     'commition_amount' => $commitionAmount,
    //                     'employee_commition' => $doctor->commision,
    //                 ]);
    //             }
    //         }
    //     } // end foreach items
    
    //     // حسابات الخصم والضريبة والدفعات (تُطبّق على مبلغ المريض فقط)

    //         $discount = $data['discount'] ?? 0;
    //         $newPaidAmount = $data['paid_amount'] ?? 0;
            
    //         $after_discount = max(0, $total_before_discount - $discount);
            
    //         $taxPercent = $data['tax'] ?? 0;
    //         $tax = ($after_discount * $taxPercent) / 100;
    //         $total_with_tax = $after_discount + $tax;
            
    //         $previousPaid = $invoice->paid_amount ?? 0;
            
    //         // ================== قسم التأمين: تسجيل المطالبة ==================
    //         $companyShareFinal = 0;
    //         $patientShareFinal = $total_with_tax; // الافتراض للكاش
            
    //         if ($payment_method === 'insurance') {
    //             if ($total_before_discount > 0) {
    //                 $companyRatio = $company_total_before_adjust / $total_before_discount;
    //                 $patientRatio = 1 - $companyRatio;
            
    //                 $afterDiscountCompany = max(0, $company_total_before_adjust - $discount * $companyRatio);
    //                 $afterDiscountPatient = max(0, ($total_before_discount - $company_total_before_adjust) - $discount * $patientRatio);
            
    //                 $companyShareFinal = $afterDiscountCompany + ($afterDiscountCompany * $taxPercent / 100);
    //                 $patientShareFinal = $afterDiscountPatient + ($afterDiscountPatient * $taxPercent / 100);
    //             }
            
    //             InsuranceClaim::updateOrCreate(
    //                 [
    //                     'clinic_id' => $clinic_id,
    //                     'patient_id' => $patient->id,
    //                     'company_id' => $patient->insurance_company_id,
    //                     'patient_invoice_id' => $invoice->id,
    //                 ],
    //                 [
    //                     'claim_date' => now(),
    //                     'amount' => $companyShareFinal,
    //                     'status' => 'pending',
    //                 ]
    //             );
    //         }

            
    //         // الحد الأقصى للمبلغ الذي يمكن دفعه
    //         $remaining_before_new_payment = max(0, $patientShareFinal - $previousPaid);
            
    //         // منع أي سداد زائد
    //         if ($newPaidAmount > $remaining_before_new_payment) {
    //             throw new HttpResponseException(response()->json([
    //                 'status' => false,
    //                 'message' => 'المبلغ المدفوع أكبر من المبلغ المتبقي. المبلغ المتبقي هو: ' . number_format($remaining_before_new_payment, 2),
    //             ], 422));
    //         }
            
    //         // تسجيل الدفعة الجديدة فقط إذا المبلغ أكبر من صفر
    //         if ($newPaidAmount > 0) {
    //             PatientPayment::create([
    //                 'inv_id' => $invoice->id,
    //                 'patient_id' => $data['patient_id'],
    //                 'clinic_id' => $clinic_id,
    //                 'paid_amount' => $newPaidAmount,
    //                 'reciever_id' => Auth::user()->employee_id,
    //             ]);
    //         }
            
    //         // تحديث المجموع بعد الدفع الجديد
    //         $paid_amount = $previousPaid + $newPaidAmount;
    //         $remaining = max(0, $patientShareFinal - $paid_amount);
    //         $payment_status = $remaining <= 0 ? 'paid' : 'unpaid';
            
    //         // تحديث الفاتورة
    //         $invoice->update([
    //             'total_price' => $total_with_tax,
    //             'discount' => $discount,
    //             'tax' => $taxPercent,
    //             'after_discount' => $after_discount,
    //             'remaining_amount' => $remaining,
    //             'paid_amount' => $paid_amount,
    //             'payment_status' => $payment_status,
    //         ]);
            
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم حفظ الفاتورة بنجاح',
    //             'invoice_id' => $invoice->id,
    //             'after_discount' => $after_discount,
    //             'remaining_amount' => $remaining,
    //             'patient_share' => $patientShareFinal,
    //             'company_share' => $companyShareFinal,
    //         ]);

    // }



    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'items' => 'required|array',
            'items.*.item_id' => 'required',
            'items.*.item_type' => 'required|in:procedure,test,medicine,medical_supplies,package',
            // price يكون nullable لأننا لا نعتمد على السعر للـ insurance، لكن نحتاجه للـ cash
            'items.*.price' => 'nullable|numeric',
            'items.*.qty' => 'required|numeric|min:1',
            'items.*.doctor_id' => 'nullable|exists:employees,id',
            'items.*.source_id' => 'nullable',
            'items.*.id' => 'nullable|exists:patient_invoice_items,id',
            'discount' => 'nullable|numeric',
            'tax' => 'nullable|numeric|min:0|max:100',
            'paid_amount' => 'nullable|numeric',
        ]);
    
            if ($validator->fails()) {
                throw new HttpResponseException(
                    response()->json([
                        'status'  => false,
                        'message' => $validator->errors()->first(), // أول رسالة خطأ تظهر فى الـ popup
                        'errors'  => $validator->errors(),          // كل الرسائل ترجع هنا
                    ], 422)
                );
            }

    
        $data = $validator->validated();
        $clinic_id = Auth::user()->clinic_id;
    
        $patient = Patient::find($data['patient_id']);
        $payment_method = $patient?->payment_method ?? 'cash';
    
        // coverage percent (لو تأمين)
        // $coveragePercent = 0;
        // if ($payment_method === 'insurance' && $patient?->coverage_category_id) {
        //     $coveragePercent = CoverageCategory::where('id', $patient->coverage_category_id)
        //         ->value('coverage_percentage') ?? 0;
        // }
        
        $coveragePercent = ($payment_method === 'insurance' && $patient?->insurance_company_id && $patient?->coverage_category_id)
        ? CoverageCategory::where('id', $patient->coverage_category_id)->value('coverage_percentage') ?? 0
        : 0;

    
        // احصل أو أنشئ الفاتورة المفتوحة
        $invoice = PatientInvoice::firstOrCreate([
            'patient_id' => $data['patient_id'],
            'clinic_id' => $clinic_id,
            'status' => 'opened',
        ], [
            'invoice_no' => (new PriceHelper)->generateInvoiceNumber($clinic_id),
            'total_price' => 0,
            'payment_method' => $payment_method,
        ]);
    
        // نجمع ids اللى جات من الclient عشان نحذف الباقي
        $incomingIds = collect($data['items'])->pluck('id')->filter()->toArray();
    
        PatientInvoiceItem::where('patient_invoice_id', $invoice->id)
            ->when(count($incomingIds), function ($query) use ($incomingIds) {
                $query->whereNotIn('id', $incomingIds);
            })
            ->delete();
    
        // مجموع ما يتحمله المريض قبل الخصم/الضريبة (نستخدمه فى حساب الفاتورة)
        $total_before_discount = 0;
    
        // مجموع ما ستتحمله الشركة (مجموع حصة الشركة لكل سطر) — هذا هو مبلغ المطالبة الذي سنسجله
        $company_total_before_adjust = 0;
    
        // لو احتجت المجموع الأصلي (basePrice * qty) ممكن تستخدمه لاحقًا، هنا نخزنه لو لزم
        $combined_original_total = 0;
    
        // نمر على كل عنصر من العناصر الواردة
        foreach ($data['items'] as $itemInput) {
            $itemId = $itemInput['item_id'];
            $itemType = $itemInput['item_type'];
            $qty = $itemInput['qty'];
            $sourceId = $itemInput['source_id'] ?? null;
            $doctorId = $itemInput['doctor_id'] ?? null;
            $incomingItemRecordId = $itemInput['id'] ?? null;
    
            // حساب السعر حسب طريقة الدفع
            if ($payment_method === 'cash') {
                // في حالة الكاش: السعر لازم يكون مرسل من الفرونت
                if (!isset($itemInput['price'])) {
                    throw new HttpResponseException(response()->json([
                        'status' => false,
                        'message' => "السعر مفقود لعنصر من نوع cash (item_id: {$itemId}).",
                    ], 422));
                }
                $unitPriceForPatient = $itemInput['price'];
                $companyCoveredPerUnit = 0;
                // base price (لأغراض سجل أو حسابات إضافية) نعّرفه كسعر الوحدة في الكاش
                $basePrice = $itemInput['price'];
            } else {
                // حالة التأمين: لا نعتمد على السعر المرسل، نحسب من DB حسب type (مثل getPatientItems)
                switch ($itemType) {
                    case 'procedure':
                        $basePrice = InsurancePrice::where([
                                'clinic_id' => $clinic_id,
                                'company_id' => $patient->insurance_company_id,
                                'item_type' => 'procedure',
                                'item_id' => $itemId
                            ])->value('special_price')
                            ?? ClinicProcedure::where('id', $itemId)->value('price');
                        break;
    
                    case 'test':
                        $basePrice = InsurancePrice::where([
                                'clinic_id' => $clinic_id,
                                'company_id' => $patient->insurance_company_id,
                                'item_type' => 'test',
                                'item_id' => $itemId
                            ])->value('special_price')
                            ?? ClinicTest::where('id', $itemId)->value('cost');
                        break;
    
                    case 'medicine':
                    case 'medical_supplies':
                        // حاول نجيب special_price من insurance_prices (item_id يكون عادة product_code)
                        $basePrice = InsurancePrice::where([
                                'clinic_id' => $clinic_id,
                                'company_id' => $patient->insurance_company_id,
                                'item_type' => $itemType,
                                'item_id' => $itemId
                            ])->value('special_price');
    
                        if (!$basePrice) {
                            // fallback للسعر الموجود في المخزن الفرعي (لو معطى sourceId) أو أول سعر متاح
                            if ($sourceId) {
                                $basePrice = SubStoreStock::where([
                                    'clinic_id' => $clinic_id,
                                    'sub_store_id' => $sourceId,
                                    'product_code' => $itemId,
                                ])->value('selling_price');
                            }
                            if (!$basePrice) {
                                // حاول من main store
                                $basePrice = MainStore::where('product_code', $itemId)->value('selling_price');
                            }
                        }
                        break;
    
                    case 'package':
                        // لو عندك جدول للباكيجات
                        $basePrice = InsurancePrice::where([
                                'clinic_id' => $clinic_id,
                                'company_id' => $patient->insurance_company_id,
                                'item_type' => 'package',
                                'item_id' => $itemId
                            ])->value('special_price')
                            ?? ClinicPackage::where('id', $itemId)->value('price') ?? 0;
                        break;
    
                    default:
                        $basePrice = 0;
                }
    
                $companyCoveredPerUnit = ($basePrice * $coveragePercent) / 100;
                $unitPriceForPatient = $basePrice - $companyCoveredPerUnit;
            }
    
            // تحقق أساسي
            if ($qty <= 0 || $unitPriceForPatient <= 0) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'لا يمكن تسجيل عنصر بقيمة أو كمية صفر. يرجى التحقق من السعر أو الكمية.',
                ], 422));
            }
    
            // اجماليات خاصة بالسطر
            $lineTotalForPatient = $qty * $unitPriceForPatient;
            $lineCompanyShare = ($companyCoveredPerUnit ?? 0) * $qty;
            $lineOriginalTotal = ($basePrice ?? $unitPriceForPatient) * $qty;
    
            // حفظ اجماليات للمجموع النهائي
            $total_before_discount += $lineTotalForPatient;
            $company_total_before_adjust += $lineCompanyShare;
            $combined_original_total += $lineOriginalTotal;
    
            // الآن نتابع منطق التحديث/الإنشاء للسطر كما عندك — مع استخدام $unitPriceForPatient كـ price
            if ($incomingItemRecordId) {
                $invoiceItem = PatientInvoiceItem::where('id', $incomingItemRecordId)
                    ->where('patient_invoice_id', $invoice->id)
                    ->first();
    
                if (!$invoiceItem) {
                    throw new HttpResponseException(response()->json([
                        'status' => false,
                        'message' => "العنصر ذو المعرف {$incomingItemRecordId} غير موجود في الفاتورة.",
                    ], 422));
                }
    
                // قيم قديمة قبل التعديل (لاحتساب الفرق بالمخزن)
                $oldQty = $invoiceItem->qty;
                $oldItemType = $invoiceItem->item_type;
                $oldItemId = $invoiceItem->item_id;
                $oldSourceId = $invoiceItem->source_id;
    
                // إذا كان الصنف من medicine/medical_supplies ونوع أو كود الصنف اتغير، نرجّع الكمية القديمة للمخزن القديم
                if (in_array($oldItemType, ['medicine', 'medical_supplies'])) {
                    if ($oldSourceId) {
                        $oldSubStock = SubStoreStock::where([
                            'clinic_id' => $clinic_id,
                            'sub_store_id' => $oldSourceId,
                            'product_code' => $oldItemId,
                        ])->first();
    
                        if ($oldSubStock) {
                            $oldSubStock->increment('quantity', $oldQty);
                        }
                    }
                }
    
                // لو الصنف الجديد من medicine/medical_supplies، نخصم الفرق من المخزن الجديد
                if (in_array($itemType, ['medicine', 'medical_supplies'])) {
                    $newSubStock = SubStoreStock::where([
                        'clinic_id' => $clinic_id,
                        'sub_store_id' => $sourceId,
                        'product_code' => $itemId,
                    ])->first();
    
                    if (!$newSubStock) {
                        throw new HttpResponseException(response()->json([
                            'status' => false,
                            'message' => 'العنصر غير موجود في المخزن الفرعي المحدد.',
                        ], 422));
                    }
    
                    if ($oldItemId == $itemId && $oldSourceId == $sourceId) {
                        $diff = $qty - $oldQty;
                        if ($diff > 0) {
                            if ($newSubStock->quantity < $diff) {
                                throw new HttpResponseException(response()->json([
                                    'status' => false,
                                    'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($newSubStock->mainStore->product_name ?? $itemId),
                                ], 422));
                            }
                            $newSubStock->decrement('quantity', $diff);
                        } elseif ($diff < 0) {
                            $newSubStock->increment('quantity', abs($diff));
                        }
                    } else {
                        if ($newSubStock->quantity < $qty) {
                            throw new HttpResponseException(response()->json([
                                'status' => false,
                                'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($newSubStock->mainStore->product_name ?? $itemId),
                            ], 422));
                        }
                        $newSubStock->decrement('quantity', $qty);
                    }
                }
    
                // تحديث السطر (نستخدم السعر بعد خصم حصة التأمين في حالة التأمين)
                $invoiceItem->update([
                    'item_id' => $itemId,
                    'item_type' => $itemType,
                    'qty' => $qty,
                    'price' => $unitPriceForPatient,
                    'total' => $lineTotalForPatient,
                    'doctor_id' => $doctorId,
                    'source_id' => $sourceId,
                ]);
    
                // سجل المخزن (StoreItemLog)
                if (in_array($itemType, ['medicine', 'medical_supplies'])) {
                    $logData = [
                        'clinic_id' => $clinic_id,
                        'sub_store_id' => $sourceId,
                        'invoice_no' => $invoice->invoice_no,
                        'patient_id' => $request->patient_id,
                        'employee_id' => Auth::user()->employee_id,
                        'item_code' => $itemId,
                        'item_name' => $this->getItemNameStrict($itemType, $itemId),
                        'item_type' => $itemType,
                    ];
    
                    $existingLog = StoreItemLog::where($logData)->first();
    
                    if ($existingLog) {
                        $existingLog->qty = $qty;
                        $existingLog->save();
                    } else {
                        StoreItemLog::create(array_merge($logData, ['qty' => $qty]));
                    }
                }
    
                // عمولة الطبيب (لو إجراء)
                if ($itemType === 'procedure' && $doctorId) {
                    $itemName = $this->getItemNameStrict($itemType, $itemId);
                    $doctor = Employee::find($doctorId);
                    $commitionAmount = ($doctor->commision ?? 0) * ($lineTotalForPatient) / 100;
    
                    DoctorCommition::updateOrCreate([
                        'doctor_id' => $doctorId,
                        'patient_id' => $data['patient_id'],
                        'item_name' => $itemName,
                        'type' => 'procedure',
                        'price' => $lineTotalForPatient,
                    ], [
                        'commition_amount' => $commitionAmount,
                        'employee_commition' => $doctor->commision,
                    ]);
                }
            } else {
                // لا id => إنشاء سطر جديد
                if (in_array($itemType, ['medicine', 'medical_supplies'])) {
                    $subStock = SubStoreStock::where([
                        'clinic_id' => $clinic_id,
                        'sub_store_id' => $sourceId,
                        'product_code' => $itemId,
                    ])->first();
    
                    if (!$subStock) {
                        throw new HttpResponseException(response()->json([
                            'status' => false,
                            'message' => 'العنصر غير موجود في المخزن الفرعي المحدد.',
                        ], 422));
                    }
    
                    if ($subStock->quantity < $qty) {
                        throw new HttpResponseException(response()->json([
                            'status' => false,
                            'message' => 'الكمية المطلوبة غير متوفرة للصنف: ' . ($subStock->mainStore->product_name ?? $itemId),
                        ], 422));
                    }
    
                    $subStock->decrement('quantity', $qty);
    
                    // سجل المخزن
                    $logData = [
                        'clinic_id' => $clinic_id,
                        'sub_store_id' => $subStock->sub_store_id,
                        'invoice_no' => $invoice->invoice_no,
                        'patient_id' => $request->patient_id,
                        'employee_id' => Auth::user()->employee_id,
                        'item_code' => $subStock->mainStore->product_code ?? $itemId,
                        'item_name' => $this->getItemNameStrict($itemType, $itemId),
                        'item_type' => $itemType,
                    ];
    
                    $existingLog = StoreItemLog::where($logData)->first();
    
                    if ($existingLog) {
                        $existingLog->qty = ($existingLog->qty ?? 0) + $qty;
                        $existingLog->save();
                    } else {
                        StoreItemLog::create(array_merge($logData, ['qty' => $qty]));
                    }
                }
    
                // إنشاء سطر الفاتورة بالسعر بعد حساب التأمين
                $created = PatientInvoiceItem::create([
                    'patient_invoice_id' => $invoice->id,
                    'item_id' => $itemId,
                    'item_type' => $itemType,
                    'qty' => $qty,
                    'price' => $unitPriceForPatient,
                    'total' => $lineTotalForPatient,
                    'doctor_id' => $doctorId,
                    'source_id' => $sourceId,
                ]);
    
                // عمولة الطبيب (لو إجراء)
                if ($itemType === 'procedure' && $doctorId) {
                    $itemName = $this->getItemNameStrict($itemType, $itemId);
                    $doctor = Employee::find($doctorId);
                    $commitionAmount = ($doctor->commision ?? 0) * ($lineTotalForPatient) / 100;
    
                    DoctorCommition::updateOrCreate([
                        'doctor_id' => $doctorId,
                        'patient_id' => $data['patient_id'],
                        'item_name' => $itemName,
                        'type' => 'procedure',
                        'price' => $lineTotalForPatient,
                    ], [
                        'commition_amount' => $commitionAmount,
                        'employee_commition' => $doctor->commision,
                    ]);
                }
            }
        } // end foreach items
    
       // ================== التصحيح: إعادة حساب الإجماليات من قاعدة البيانات ==================
        $recalculatedItems = PatientInvoiceItem::where('patient_invoice_id', $invoice->id)->get();

        // إعادة حساب كل القيم من العناصر المحفوظة فعلياً في قاعدة البيانات
        $total_before_discount = $recalculatedItems->sum('total');
        
        // إعادة حساب حصة الشركة بناءً على العناصر الفعلية
        $company_total_before_adjust = 0;
        if ($payment_method === 'insurance') {
            foreach ($recalculatedItems as $item) {
                // إعادة حساب السعر الأساسي وحصة الشركة لكل عنصر
                $basePrice = $this->getBasePriceForInsurance($clinic_id, $patient->insurance_company_id, $item->item_type, $item->item_id, $item->source_id);
                $companyCoveredPerUnit = ($basePrice * $coveragePercent) / 100;
                $company_total_before_adjust += $companyCoveredPerUnit * $item->qty;
            }
        }

        $combined_original_total = $total_before_discount + $company_total_before_adjust;

        // ================== الآن أكمل الحسابات الطبيعية ==================
        $discount = $data['discount'] ?? 0;
        $newPaidAmount = $data['paid_amount'] ?? 0;
        
        $after_discount = max(0, $total_before_discount - $discount);
        
        $taxPercent = $data['tax'] ?? 0;
        $tax = ($after_discount * $taxPercent) / 100;
        $total_with_tax = $after_discount + $tax;
        
        // ================== قسم التأمين: تسجيل المطالبة ==================
$companyShareFinal = 0;
$patientShareFinal = $total_with_tax; // المريض يدفع الإجمالي النهائي

if ($payment_method === 'insurance') {
    // في حالة التأمين، المريض يدفع إجمالي الفاتورة (بعد خصم التأمين + الخصم + الضريبة)
    // والشركة تدفع المبلغ الذي تغطيه من السعر الأصلي
    $patientShareFinal = $total_with_tax;
    $companyShareFinal = $company_total_before_adjust;

    \Log::info('Insurance Calculation', [
        'total_before_discount' => $total_before_discount,
        'company_total_before_adjust' => $company_total_before_adjust,
        'total_with_tax' => $total_with_tax,
        'patientShareFinal' => $patientShareFinal,
        'companyShareFinal' => $companyShareFinal
    ]);

    InsuranceClaim::updateOrCreate(
        [
            'clinic_id' => $clinic_id,
            'patient_id' => $patient->id,
            'company_id' => $patient->insurance_company_id,
            'patient_invoice_id' => $invoice->id,
        ],
        [
            'claim_date' => now(),
            'amount' => $companyShareFinal,
            'status' => 'pending',
        ]
    );
}

        // جلب المبلغ المدفوع السابق من جدول المدفوعات مباشرة
        $previousPaid = PatientPayment::where('inv_id', $invoice->id)->sum('paid_amount');

        // الحد الأقصى للمبلغ الذي يمكن دفعه
        $remaining_before_new_payment = max(0, $patientShareFinal - $previousPaid);

        // منع أي سداد زائد مع رسالة توضيحية
        if ($newPaidAmount > $remaining_before_new_payment) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'المبلغ المدفوع (' . number_format($newPaidAmount, 2) . ') أكبر من المبلغ المتبقي (' . number_format($remaining_before_new_payment, 2) . ') - إجمالي حصة المريض: ' . number_format($patientShareFinal, 2) . ' - المدفوع سابقاً: ' . number_format($previousPaid, 2),
            ], 422));
        }

        // تسجيل الدفعة الجديدة فقط إذا المبلغ أكبر من صفر
        if ($newPaidAmount > 0) {
            PatientPayment::create([
                'inv_id' => $invoice->id,
                'patient_id' => $data['patient_id'],
                'clinic_id' => $clinic_id,
                'paid_amount' => $newPaidAmount,
                'reciever_id' => Auth::user()->employee_id,
            ]);
        }

        // تحديث المجموع بعد الدفع الجديد
        $paid_amount = $previousPaid + $newPaidAmount;
        $remaining = max(0, $patientShareFinal - $paid_amount);
        $payment_status = $remaining <= 0 ? 'paid' : 'unpaid';

        // تحديث الفاتورة
        $invoice->update([
            'total_price' => $total_with_tax,
            'discount' => $discount,
            'tax' => $taxPercent,
            'after_discount' => $after_discount,
            'remaining_amount' => $remaining,
            'paid_amount' => $paid_amount,
            'payment_status' => $payment_status,
        ]);
        
        return response()->json([
            'status' => true,
            'message' => 'تم حفظ الفاتورة بنجاح',
            'invoice_id' => $invoice->id,
            'after_discount' => $after_discount,
            'remaining_amount' => $remaining,
            'patient_share' => $patientShareFinal,
            'company_share' => $companyShareFinal,
        ]);

    }



/**
 * دالة مساعدة لجلب السعر الأساسي للتأمين
 */
private function getBasePriceForInsurance($clinic_id, $company_id, $itemType, $itemId, $sourceId = null)
{
    switch ($itemType) {
        case 'procedure':
            $price = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $company_id,
                    'item_type' => 'procedure',
                    'item_id' => $itemId
                ])->value('special_price');
            
            if (!$price) {
                $price = ClinicProcedure::where('id', $itemId)->value('price');
            }
            break;

        case 'test':
            $price = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $company_id,
                    'item_type' => 'test',
                    'item_id' => $itemId
                ])->value('special_price');
            
            if (!$price) {
                $price = ClinicTest::where('id', $itemId)->value('cost');
            }
            break;

        case 'medicine':
        case 'medical_supplies':
            $price = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $company_id,
                    'item_type' => $itemType,
                    'item_id' => $itemId
                ])->value('special_price');

            if (!$price && $sourceId) {
                $price = SubStoreStock::where([
                    'clinic_id' => $clinic_id,
                    'sub_store_id' => $sourceId,
                    'product_code' => $itemId,
                ])->value('selling_price');
            }
            
            if (!$price) {
                $price = MainStore::where('product_code', $itemId)->value('selling_price');
            }
            break;

        case 'package':
            $price = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $company_id,
                    'item_type' => 'package',
                    'item_id' => $itemId
                ])->value('special_price');
            
            if (!$price) {
                $price = ClinicPackage::where('id', $itemId)->value('price') ?? 0;
            }
            break;

        default:
            $price = 0;
    }

    return $price ?? 0;
}




public function storeAndClose(Request $request)
{
    $validator = Validator::make($request->all(), [
        'patient_id' => 'required|exists:patients,id',
        'items' => 'required|array',
        'items.*.item_id' => 'required',
        'items.*.item_type' => 'required|in:procedure,test,medicine,medical_supplies,package',
        'items.*.price' => 'nullable|numeric',
        'items.*.qty' => 'required|numeric|min:1',
        'items.*.doctor_id' => 'nullable|exists:employees,id',
        'items.*.source_id' => 'nullable',
        'items.*.id' => 'nullable|exists:patient_invoice_items,id',
        'discount' => 'nullable|numeric',
        'tax' => 'nullable|numeric|min:0|max:100',
        'paid_amount' => 'nullable|numeric',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'فشل التحقق من البيانات',
            'errors' => $validator->errors(),
        ], 422));
    }

    $data = $validator->validated();
    $clinic_id = Auth::user()->clinic_id;
    $patient = Patient::find($data['patient_id']);
    $payment_method = $patient?->payment_method ?? 'cash';

    $coveragePercent = ($payment_method === 'insurance' && $patient?->insurance_company_id && $patient?->coverage_category_id)
        ? CoverageCategory::where('id', $patient->coverage_category_id)->value('coverage_percentage') ?? 0
        : 0;

    // احصل أو أنشئ الفاتورة المفتوحة
    $invoice = PatientInvoice::firstOrCreate([
        'patient_id' => $data['patient_id'],
        'clinic_id' => $clinic_id,
        'status' => 'opened',
    ], [
        'invoice_no' => (new PriceHelper)->generateInvoiceNumber($clinic_id),
        'total_price' => 0,
        'payment_method' => $payment_method,
    ]);

    // حذف أي عناصر غير موجودة في الطلب الحالي
    $incomingIds = collect($data['items'])->pluck('id')->filter()->toArray();
    PatientInvoiceItem::where('patient_invoice_id', $invoice->id)
        ->when(count($incomingIds), fn($q) => $q->whereNotIn('id', $incomingIds))
        ->delete();

    $total_before_discount = 0;
    $company_total_before_adjust = 0;

    foreach ($data['items'] as $itemInput) {
        $itemId = $itemInput['item_id'];
        $itemType = $itemInput['item_type'];
        $qty = $itemInput['qty'];
        $sourceId = $itemInput['source_id'] ?? null;
        $doctorId = $itemInput['doctor_id'] ?? null;
        $incomingItemRecordId = $itemInput['id'] ?? null;

        // تحديد السعر للمريض وطريقة التأمين
        if ($payment_method === 'cash') {
            if (!isset($itemInput['price'])) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => "السعر مفقود لعنصر من نوع cash (item_id: {$itemId}).",
                ], 422));
            }
            $unitPriceForPatient = $itemInput['price'];
            $companyCoveredPerUnit = 0;
            $basePrice = $itemInput['price'];
        } else {
            // التأمين: نحسب السعر من DB
            switch ($itemType) {
                case 'procedure':
                    $basePrice = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'procedure',
                        'item_id' => $itemId
                    ])->value('special_price') ?? ClinicProcedure::where('id', $itemId)->value('price');
                    break;
                case 'test':
                    $basePrice = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'test',
                        'item_id' => $itemId
                    ])->value('special_price') ?? ClinicTest::where('id', $itemId)->value('cost');
                    break;
                case 'medicine':
                case 'medical_supplies':
                    $basePrice = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => $itemType,
                        'item_id' => $itemId
                    ])->value('special_price') ?? SubStoreStock::where([
                        'clinic_id' => $clinic_id,
                        'sub_store_id' => $sourceId,
                        'product_code' => $itemId,
                    ])->value('selling_price') ?? MainStore::where('product_code', $itemId)->value('selling_price');
                    break;
                case 'package':
                    $basePrice = InsurancePrice::where([
                        'clinic_id' => $clinic_id,
                        'company_id' => $patient->insurance_company_id,
                        'item_type' => 'package',
                        'item_id' => $itemId
                    ])->value('special_price') ?? ClinicPackage::where('id', $itemId)->value('price') ?? 0;
                    break;
                default:
                    $basePrice = 0;
            }
            $companyCoveredPerUnit = ($basePrice * $coveragePercent) / 100;
            $unitPriceForPatient = $basePrice - $companyCoveredPerUnit;
        }

        if ($qty <= 0 || $unitPriceForPatient < 0) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'لا يمكن تسجيل عنصر بقيمة أو كمية صفر. يرجى التحقق من السعر أو الكمية.',
            ], 422));
        }

        $lineTotalForPatient = $qty * $unitPriceForPatient;
        $lineCompanyShare = ($companyCoveredPerUnit ?? 0) * $qty;

        $total_before_discount += $lineTotalForPatient;
        $company_total_before_adjust += $lineCompanyShare;

        // إنشاء أو تحديث سطر الفاتورة
        $invoiceItemData = [
            'item_id' => $itemId,
            'item_type' => $itemType,
            'qty' => $qty,
            'price' => $unitPriceForPatient,
            'total' => $lineTotalForPatient,
            'doctor_id' => $doctorId,
            'source_id' => $sourceId,
        ];

        if ($incomingItemRecordId) {
            $invoiceItem = PatientInvoiceItem::find($incomingItemRecordId);
            $invoiceItem->update($invoiceItemData);
        } else {
            PatientInvoiceItem::create(array_merge(['patient_invoice_id' => $invoice->id], $invoiceItemData));
        }
    }

    // حساب الخصم والضريبة
    $discount = $data['discount'] ?? 0;
    $newPaidAmount = $data['paid_amount'] ?? 0;

    $after_discount = max(0, $total_before_discount - $discount);
    $taxPercent = $data['tax'] ?? 0;
    $tax = ($after_discount * $taxPercent) / 100;
    $total_with_tax = round($after_discount + $tax, 2);

    $previousPaid = round($invoice->paid_amount ?? 0, 2);

    $companyShareFinal = 0;
    $patientShareFinal = $total_with_tax;

    if ($payment_method === 'insurance') {
        if ($total_before_discount > 0) {
            $companyRatio = $company_total_before_adjust / $total_before_discount;
            $patientRatio = 1 - $companyRatio;
    
            $afterDiscountCompany = max(0, $company_total_before_adjust - $discount * $companyRatio);
            $afterDiscountPatient = max(0, ($total_before_discount - $company_total_before_adjust) - $discount * $patientRatio);
    
            $companyShareFinal = $afterDiscountCompany + ($afterDiscountCompany * $taxPercent / 100);
            $patientShareFinal = $afterDiscountPatient + ($afterDiscountPatient * $taxPercent / 100);
        }
    
        InsuranceClaim::updateOrCreate(
            [
                'clinic_id' => $clinic_id,
                'patient_id' => $patient->id,
                'company_id' => $patient->insurance_company_id,
                'patient_invoice_id' => $invoice->id,
            ],
            [
                'claim_date' => now(),
                'amount' => $companyShareFinal,
                'status' => 'pending',
            ]
        );
    }


    $remaining_before_new_payment = max(0, $patientShareFinal - $previousPaid);
    if ($newPaidAmount > $remaining_before_new_payment) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'المبلغ المدفوع أكبر من المبلغ المتبقي. المبلغ المتبقي هو: ' . number_format($remaining_before_new_payment, 2),
        ], 422));
    }

    if ($newPaidAmount > 0) {
        PatientPayment::create([
            'inv_id' => $invoice->id,
            'patient_id' => $patient->id,
            'clinic_id' => $clinic_id,
            'paid_amount' => $newPaidAmount,
            'reciever_id' => Auth::user()->employee_id,
        ]);
    }

    $paid_amount = $previousPaid + $newPaidAmount;
    $remaining = max(0, $patientShareFinal - $paid_amount);
    $payment_status = $remaining <= 0 ? 'paid' : 'unpaid';
    $status = $remaining <= 0 ? 'closed' : 'opened';

    $invoice->update([
        'total_price' => $total_with_tax,
        'discount' => $discount,
        'tax' => $taxPercent,
        'after_discount' => $after_discount,
        'remaining_amount' => $remaining,
        'paid_amount' => $paid_amount,
        'payment_status' => $payment_status,
        'status' => $status,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'تم حفظ الفاتورة وإغلاقها بنجاح',
        'invoice_id' => $invoice->id,
        'after_discount' => $after_discount,
        'remaining_amount' => $remaining,
        'patient_share' => $patientShareFinal,
        'company_share' => $companyShareFinal,
    ]);
}


    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:opened,closed',
        ]);

        $invoice = PatientInvoice::where('invoice_no', $id)->where('clinic_id', Auth::user()->clinic_id)->first();

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'الفاتورة غير موجودة',
            ], 404);
        }

        $invoice->status = $request->status;
        $invoice->save();

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث حالة الفاتورة بنجاح',
            'data' => [
                'id' => $invoice->id,
                'status' => $invoice->status,
            ]
        ]);
    }





    public function recordPayment(Request $request)
    {
        $request->validate([
            'invoice_no' => 'required|string|exists:patient_invoices,invoice_no',
            'paid_amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,bank,card,insurance,other',
        ]);

        $clinicId = Auth::user()->clinic_id;

        $invoice = PatientInvoice::where('invoice_no', $request->invoice_no)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'الفاتورة غير موجودة'
            ], 404);
        }

        if ($invoice->payment_status === 'paid') {
            return response()->json([
                'status' => false,
                'message' => 'تم سداد الفاتورة بالكامل مسبقًا، لا يمكن تسجيل دفعة إضافية.',
            ], 400);
        }

        $remainingBeforePayment = $invoice->remaining_amount ?? 0;

        if ($request->paid_amount > $remainingBeforePayment) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن دفع مبلغ أكبر من المبلغ المتبقي: ' . $remainingBeforePayment,
            ], 400);
        }

        // سجل الدفع
        $invoice->paid_amount += $request->paid_amount;
        $invoice->remaining_amount = max(0, $remainingBeforePayment - $request->paid_amount);
        $invoice->payment_status = ($invoice->remaining_amount == 0) ? 'paid' : 'unpaid';
        $invoice->payment_method = $request->payment_method;
        $invoice->save();

        PatientPayment::create([
            'inv_id' => $invoice->id,
            'patient_id' => $invoice->patient_id,
            'clinic_id' => $invoice->clinic_id,
            'paid_amount' => $request->paid_amount,
            'reciever_id' => Auth::user()->employee_id,
        ]);

        // 🔢 احسب إجمالي ما استلمه الموظف في نفس العيادة

        $startOfToday = Carbon::today();
        $endOfToday = Carbon::now(); // أو ->endOfDay() لو عايز لحد آخر اليوم

        $totalReceived = PatientPayment::where('reciever_id', Auth::user()->employee_id)
            ->where('clinic_id', Auth::user()->clinic_id)
            ->whereBetween('created_at', [$startOfToday, $endOfToday])
            ->sum('paid_amount');


        // 🔊 أرسل المبلغ الكلي الجديد للـ frontend
        try {
            event(new WalletUpdated(
                Auth::user()->employee_id,
                ['wallet_amount' => $totalReceived]
            ));
        } catch (\Throwable $e) {
            Log::error('Pusher event failed: ' . $e->getMessage());
        }

        // ✅ رجّع المبلغ الكلي الجديد
        return response()->json([
            'wallet_amount' => $totalReceived
        ]);
    }









    public function show($id)
    {
        $invoice = PatientInvoice::with([
            'clinic:id,clinic_name',
            'patient:id,patient_name,doctor_id',
            'patient.doctor:id,name',
            'items'
        ])->find($id);

        if (!$invoice || $invoice->clinic_id !== Auth::user()->clinic_id) {
            return response()->json(['message' => 'الفاتورة غير موجودة'], 404);
        }

        return new PatientInvoiceResource($invoice);
    }





    public function destroy($id)
    {
        $invoice = PatientInvoice::find($id);
        if (!$invoice) {
            return response()->json(['message' => 'الفاتورة غير موجودة'], 404);
        }

        $invoice->delete();

        return response()->json(['message' => 'تم حذف الفاتورة بنجاح']);
    }



    // الدالة بتتححقق من وجود العنصر قبل الإدخال
    protected function getItemNameStrict($type, $id)
    {
        $clinicId = Auth::user()->clinic_id;

        switch ($type) {
            case 'procedure':
                $item = ClinicProcedure::where('id', $id)
                    ->where('clinic_id', $clinicId)
                    ->first();
                if (!$item) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        response()->json([
                            'status' => false,
                            'message' => "العنصر غير موجود في جدول الإجراءات (procedure) بالرقم: $id"
                        ], 422)
                    );
                }
                return $item->procedure_name;

            case 'test':
                $item = ClinicTest::where('id', $id)
                    ->where('clinic_id', $clinicId)
                    ->first();
                if (!$item) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        response()->json([
                            'status' => false,
                            'message' => "العنصر غير موجود في جدول التحاليل (test) بالرقم: $id"
                        ], 422)
                    );
                }
                return $item->test_name;

            case 'medicine':
            case 'medical_supplies':
                $item = MainStore::where('product_code', $id)
                    ->where('clinic_id', $clinicId)
                    ->first();
                if (!$item) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        response()->json([
                            'status' => false,
                            'message' => "العنصر غير موجود في المخزن بالرقم: $id"
                        ], 422)
                    );
                }
                return $item->product_name;

            default:
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    response()->json([
                        'status' => false,
                        'message' => "نوع عنصر غير صالح: $type"
                    ], 422)
                );
        }
    }



}
