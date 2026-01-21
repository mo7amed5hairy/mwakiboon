<?php

namespace App\Helpers;

use App\Models\user\Patient;
use App\Models\admin\Employee;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use App\Models\user\SubStoreStock;
use App\Models\user\InsurancePrice;
use App\Models\user\PatientInvoice;
use Illuminate\Support\Facades\Log;
use App\Models\user\ClinicProcedure;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use App\Models\user\CoverageCategory;
use App\Models\user\PatientInvoiceItem;
use App\Models\user\InsuranceClaim;
use App\Models\user\Package\Package;

class PriceHelper
{

    public function getPrice($patient_id, $clinic_id, $item_id, $type, $source_id = null)
    {
        $patient = Patient::find($patient_id);
        if (!$patient) {
            throw new \Exception('المريض غير موجود.');
        }


        Log::info('Searching InsurancePrice with:', [
            'clinic_id' => $clinic_id,
            'company_id' => $patient->insurance_company_id,
            'item_type' => $type,
            'item_id' => $item_id,
        ]);


        $paymentMethod = $patient->payment_method;
        $price = 0;
        $item_name = '';
        $invoice = null;
        $qty = 0;

        if ($paymentMethod === 'cash') {
            switch ($type) {
                case 'procedure':
                    $procedure = ClinicProcedure::where('id', $item_id)
                        ->where('clinic_id', $clinic_id)
                        ->first();
                    if (!$procedure) throw new \Exception("الإجراء غير متاح لهذه العيادة.");
                    $price = $procedure->price;
                    $item_name = $procedure->procedure_name;
                    $source_id = $source_id ?? null;
                    $qty = 1;

                    // ✅ تسجيل العمولة


                    $doctor = Employee::find($source_id);

                    if (!$doctor) {
                        return response()->json([
                            'status' => false,
                            'message' => 'لم يتم العثور على بيانات الموظف.'
                        ], 404);
                    }

                    $employeeCommission = $doctor->commision; // نسبة العمولة (مثلاً: 10)
                    $commitionAmount = ($procedure->price * $employeeCommission) / 100;



                    DoctorCommition::updateOrCreate([
                        'doctor_id' => $source_id,
                        'patient_id' => $patient_id,
                        'item_name' => $item_name,
                        'type' => 'procedure',
                        'price' => $procedure->price,
                    ], [
                        'commition_amount' => $commitionAmount,
                        'employee_commition' => $employeeCommission,
                    ]);


                    break;
                case 'package':
                    $package = Package::where('id', $item_id)->where('clinic_id', $clinic_id)->first();
                    if (!$package) throw new \Exception("الباكدج غير متاح لهذه العيادة.");
                    $price = $package->price;
                    $item_name = $package->package_name;
                    $qty = 1;
                    break;


                case 'test':
                    $test = ClinicTest::where('id', $item_id)
                        ->where('clinic_id', $clinic_id)
                        ->first();
                    if (!$test) throw new \Exception("التحليل غير متاح لهذه العيادة.");
                    $price = $test->cost;
                    $item_name = $test->test_name;
                    break;

                case 'medicine':
                case 'medical_supplies':
                    $mainItem = MainStore::where('product_code', $item_id)->first();
                    $stockItem = SubStoreStock::where('product_code', $item_id)
                        ->where('clinic_id', $clinic_id)
                        ->first();
                    if (!$mainItem || !$stockItem) throw new \Exception("العنصر غير موجود أو لا يخص هذه العيادة.");
                    $price = $stockItem->selling_price;
                    $item_name = $mainItem->product_name;
                    break;

                default:
                    throw new \Exception("نوع العنصر غير صحيح.");
            }

            $invoice = PatientInvoice::firstOrCreate(
                [
                    'patient_id' => $patient_id,
                    'clinic_id' => $clinic_id,
                    'status' => 'opened',
                    'payment_method' => 'cash',
                ],
                [
                    'invoice_no' => $this->generateInvoiceNumber($clinic_id),
                    'total_price' => 0,
                    'remaining_amount' => 0, // 👈 إضافة مبدئية
                ]
            );

            // $invoice->total_price += $price;

            // // لو الفاتورة لسه جديدة أو مفيش مدفوعات
            // if ($invoice->wasRecentlyCreated || $invoice->remaining_amount == 0) {
            //     $invoice->remaining_amount = $invoice->total_price;
            // }

            // $invoice->save();


            $invoice->total_price += $price;

            // الـ remaining_amount دايمًا = total - paid
            $invoice->remaining_amount = $invoice->total_price - $invoice->paid_amount;

            $invoice->save();



            PatientInvoiceItem::create([
                'patient_invoice_id' => $invoice->id,
                'item_id' => $item_id,
                'item_name' => $item_name,
                'item_type' => $type,
                'price' => $price,
                'source_id' => $source_id,
                'qty' => $qty,
                'total' => $qty * $price

            ]);
        } elseif ($paymentMethod === 'insurance') {
            $insurancePrice = InsurancePrice::where([
                'clinic_id' => $clinic_id,
                'company_id' => $patient->insurance_company_id,
                'item_type' => $type,
                'item_id' => $item_id,
            ])->first();

            if (!$insurancePrice) {
                throw new \Exception("لا يوجد سعر تأمين لهذا العنصر.");
            }

            // اسم العنصر حسب النوع
            switch ($type) {
                case 'procedure':
                    $procedure = ClinicProcedure::where('id', $item_id)->where('clinic_id', $clinic_id)->first();
                    if (!$procedure) throw new \Exception("الإجراء غير متاح لهذه العيادة.");
                    $item_name = $procedure->procedure_name;
                    $source_id = $source_id ?? null;
                    $qty = 1;

                    // ✅ تسجيل العمولة

                    $doctor = Employee::find($source_id);

                    if (!$doctor) {
                        return response()->json([
                            'status' => false,
                            'message' => 'لم يتم العثور على بيانات الموظف.'
                        ], 404);
                    }

                    $employeeCommission = $doctor->commision; // نسبة العمولة (مثلاً: 10)
                    $commitionAmount = ($procedure->price * $employeeCommission) / 100;



                    DoctorCommition::updateOrCreate([
                        'doctor_id' => $source_id,
                        'patient_id' => $patient_id,
                        'item_name' => $item_name,
                        'type' => 'procedure',
                        'price' => $procedure->price,
                    ], [
                        'commition_amount' => $commitionAmount,
                        'employee_commition' => $employeeCommission,
                    ]);



                    break;

                case 'test':
                    $test = ClinicTest::where('id', $item_id)->where('clinic_id', $clinic_id)->first();
                    if (!$test) throw new \Exception("التحليل غير متاح لهذه العيادة.");
                    $item_name = $test->test_name;
                    break;

                case 'medicine':
                case 'medical_supplies':
                    $mainItem = MainStore::where('product_code', $item_id)->first();
                    if (!$mainItem) throw new \Exception("العنصر غير موجود.");
                    $item_name = $mainItem->product_name;
                    break;
            }

            $specialPrice = $insurancePrice->special_price;
            $coverage = CoverageCategory::find($patient->coverage_category_id);
            if (!$coverage) throw new \Exception("نسبة التغطية غير معرفة.");
            $coveragePercentage = $coverage->coverage_percentage;
            $patientShare = $specialPrice - ($specialPrice * $coveragePercentage / 100);

            $price = $specialPrice;

            $invoice = PatientInvoice::firstOrCreate(
                [
                    'patient_id' => $patient_id,
                    'clinic_id' => $clinic_id,
                    'status' => 'opened',
                    'payment_method' => 'insurance',
                ],
                [
                    'invoice_no' => $this->generateInvoiceNumber($clinic_id),
                    'total_price' => 0,
                    'remaining_amount' => 0, // 👈 إضافة مبدئية
                ]
            );

            $invoice->total_price += $patientShare;

            if ($invoice->wasRecentlyCreated || $invoice->remaining_amount == 0) {
                $invoice->remaining_amount = $invoice->total_price;
            }

            $invoice->save();


            PatientInvoiceItem::create([
                'patient_invoice_id' => $invoice->id,
                'item_id' => $item_id,
                'item_type' => $type,
                'item_name' => $item_name,
                'price' => $specialPrice,
                'patient_share' => $patientShare,
                'coverage_percentage' => $coveragePercentage,
                'source_id' => $source_id,
                'qty' => $qty,
                'total' => $qty * $specialPrice
            ]);
        } else {
            throw new \Exception("طريقة الدفع غير صحيحة.");
        }

        return true;
    }





    public function generateInvoiceNumber($clinic_id)
    {
        // هنجيب آخر فاتورة بنفس العيادة فقط واللي تنسيقها INV_<clinic_id>_رقم
        $lastInvoice = PatientInvoice::where('clinic_id', $clinic_id)
            ->where('invoice_no', 'LIKE', 'INV_' . $clinic_id . '_%')
            ->orderByRaw("CAST(SUBSTRING_INDEX(invoice_no, '_', -1) AS UNSIGNED) DESC")
            ->first();

        $newIndex = 1;

        if ($lastInvoice) {
            // نفصل الرقم الأخير بعد آخر "_"
            $lastIndex = (int) substr($lastInvoice->invoice_no, strrpos($lastInvoice->invoice_no, '_') + 1);
            $newIndex = $lastIndex + 1;
        }

        return 'INV_' . $clinic_id . '_' . str_pad($newIndex, 2, '0', STR_PAD_LEFT);  // مثال: INV_22_01
    }
}
