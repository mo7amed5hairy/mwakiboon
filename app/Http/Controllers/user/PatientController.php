<?php

namespace App\Http\Controllers\user;

use App\Models\user\Patient;
use App\Models\user\MedicalCondition;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\InsuranceCompany;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\user\PatientResource;
use App\Models\user\CoverageCategory;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;


class PatientController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $patients = Patient::with([
            'clinic' => fn($q) => $q->whereNull('deleted_at'),
            'doctor' => fn($q) => $q->whereNull('deleted_at'),
            'insuranceCompany' => fn($q) => $q->whereNull('deleted_at'),
            'coverageCategory' => fn($q) => $q->whereNull('deleted_at'),
            'useraddedBy' => fn($q) => $q->whereNull('deleted_at'),
            'medicalConditions' => fn($q) => $q->whereNull('deleted_at'),
        ])
            ->whereNull('deleted_at')
            ->where('clinic_id', $clinicId) // ✅ فلتر العيادة
            ->orderByDesc('created_at') 
            ->get();

        $result = $patients->map(function ($patient) {
            return [
                'id' => $patient->id,
                'patient_name' => $patient->patient_name,
                'dob' => $patient->dob,
                'clinic_name' => $patient->clinic?->clinic_name,
                'gender' => $patient->gender,
                'mobile' => $patient->mobile,
                'whatsapp' => $patient->whatsapp,
                'patient_age' => $patient->patient_age,
                'doctor_name' => $patient->doctor?->name,
                'insurance_company_name' => $patient->insuranceCompany?->name,
                'coverage_category_name' => $patient->coverageCategory?->name,
                'insurance_card_number' => $patient->insurance_card_number,
                'referred_from' => $patient->referred_from,
                'payment_method' => $patient->payment_method,
                'added_by' => $patient->useraddedBy?->name,
                'medical_conditions' => $patient->medicalConditions->pluck('condition_name'),
                'created_at' => $patient->created_at,
                'updated_at' => $patient->updated_at,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }



public function searchPatient(Request $request)
{
    $clinicId = Auth::user()->clinic_id;

    // Validate the input
    $request->validate([
        'patient_name' => 'required|string',
    ]);

    $patientName = $request->patient_name;

    // جلب المريض مع العلاقات المطلوبة
    $patient = Patient::with([
        'clinic' => fn($q) => $q->whereNull('deleted_at'),
        'doctor' => fn($q) => $q->whereNull('deleted_at'),
        'insuranceCompany' => fn($q) => $q->whereNull('deleted_at'),
        'coverageCategory' => fn($q) => $q->whereNull('deleted_at'),
        'useraddedBy' => fn($q) => $q->whereNull('deleted_at'),
        'medicalConditions' => fn($q) => $q->whereNull('deleted_at'),
    ])
    ->whereNull('deleted_at')
    ->where('clinic_id', $clinicId)
    ->where('patient_name', 'like', "%{$patientName}%") // البحث بالاسم
    ->first(); // جلب أول نتيجة فقط

    if (!$patient) {
        return response()->json([
            'status' => false,
            'message' => 'مريض غير موجود',
        ], 404);
    }

    // تجهيز البيانات بنفس شكل index()
    $result = [
        'id' => $patient->id,
        'patient_name' => $patient->patient_name,
        'dob' => $patient->dob,
        'clinic_name' => $patient->clinic?->clinic_name,
        'gender' => $patient->gender,
        'mobile' => $patient->mobile,
        'whatsapp' => $patient->whatsapp,
        'patient_age' => $patient->patient_age,
        'doctor_name' => $patient->doctor?->name,
        'insurance_company_name' => $patient->insuranceCompany?->name,
        'coverage_category_name' => $patient->coverageCategory?->name,
        'insurance_card_number' => $patient->insurance_card_number,
        'referred_from' => $patient->referred_from,
        'payment_method' => $patient->payment_method,
        'added_by' => $patient->useraddedBy?->name,
        'medical_conditions' => $patient->medicalConditions->pluck('condition_name'),
        'created_at' => $patient->created_at,
        'updated_at' => $patient->updated_at,
    ];

    return response()->json([
        'status' => true,
        'data' => $result,
    ]);
}



    // public function store(Request $request)
    // {
    //     $clinicId = Auth::user()->clinic_id;
    //     $addedById = Auth::user()->id;

    //     $validator = Validator::make($request->all(), [
    //         'patient_name' => [
    //             'required',
    //             'string',
    //             Rule::unique('patients', 'patient_name')
    //                 ->where(function ($query) use ($clinicId) {
    //                     return $query->where('clinic_id', $clinicId);
    //                 }),
    //         ],
    //         'gender' => 'required|in:male,female',
        
    //         // رقم الموبايل لا يتكرر إطلاقاً (على مستوى كل الجدول)
    //         'mobile' => [
    //             'required',
    //             'string',
    //             Rule::unique('patients', 'mobile'),
    //         ],
        
    //         'whatsapp'              => 'nullable|string',
    //         'dob'                   => 'required|date|before:today',
    //         'patient_age'           => 'nullable|integer|min:0',
    //         'doctor_id'             => 'required|exists:employees,id',
    //         'referred_from'         => 'nullable|string',
    //         'payment_method'        => 'required|in:cash,insurance',
    //         'insurance_company_id'  => 'nullable|required_if:payment_method,insurance|exists:insurance_companies,id',
    //         'coverage_category_id'  => 'nullable|required_if:payment_method,insurance|exists:coverage_categories,id',
    //         'insurance_card_number' => 'sometimes|required_if:payment_method,insurance|string',
    //     ]);
        
    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'Validation Error',
    //             'errors' => $validator->errors()
    //         ], 422));
    //     }

    //     // التأكد من أن الموظف فعلاً دكتور بنفس العيادة
    //     $doctor = Employee::where('id', $request->doctor_id)
    //         ->where('clinic_id', $clinicId)
    //         ->where('is_dr', '1')
    //         ->first();

    //     if (!$doctor) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'The selected doctor is not valid or does not belong to your clinic.',
    //         ], 422));
    //     }


    //     // التأكد من شركة التأمين بنفس العيادة (لو موجودة)
    //     if ($request->insurance_company_id) {
    //         $insuranceCompany = InsuranceCompany::where('id', $request->insurance_company_id)
    //             ->where('clinic_id', $clinicId)
    //             ->first();
    //         if (!$insuranceCompany) {
    //             throw new HttpResponseException(response()->json([
    //                 'status' => false,
    //                 'message' => 'The selected insurance company does not belong to your clinic.',
    //             ], 422));
    //         }
    //     }

    //     try {
    //         $validated = $validator->validated();
    //         $validated['clinic_id'] = $clinicId;
    //         $validated['added_by'] = $addedById;

    //         $patient = Patient::create($validated);
    //         return new PatientResource($patient);
    //     } catch (\Exception $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'Could not create patient',
    //             'error' => $e->getMessage()
    //         ], 500));
    //     }
    // }
    
    
    
    
    
    public function store(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;
        $addedById = Auth::user()->id;
    
        $validator = Validator::make($request->all(), [
            'patient_name' => [
                'required',
                'string',
                Rule::unique('patients', 'patient_name')
                    ->where(function ($query) use ($clinicId) {
                        return $query->where('clinic_id', $clinicId);
                    }),
            ],
            'gender' => 'required|in:male,female',
    
           'mobile' => [
        'required',
        'string',
        Rule::unique('patients', 'mobile')
            ->where(function ($query) use ($clinicId) {
                return $query->where('clinic_id', $clinicId);
            }),
    ],

    
            'whatsapp'              => 'nullable|string',
            'dob'                   => 'required|date|before:today',
            'patient_age'           => 'nullable|integer|min:0',
            'doctor_id'             => 'required|exists:employees,id',
            'referred_from'         => 'nullable|string',
            'payment_method'        => 'required|in:cash,insurance',
            'insurance_company_id'  => 'nullable|required_if:payment_method,insurance|exists:insurance_companies,id',
            'coverage_category_id'  => 'nullable|required_if:payment_method,insurance|exists:coverage_categories,id',
            'insurance_card_number' => 'sometimes|required_if:payment_method,insurance|string',
        ]);
    
        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422));
        }
    
        // validate doctor belongs to clinic
        $doctor = Employee::where('id', $request->doctor_id)
            ->where('clinic_id', $clinicId)
            ->where('is_dr', '1')
            ->first();
    
        if (!$doctor) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'The selected doctor is not valid or does not belong to your clinic.',
            ], 422));
        }
    
        // validate insurance company belongs to clinic
        if ($request->insurance_company_id) {
            $insuranceCompany = InsuranceCompany::where('id', $request->insurance_company_id)
                ->where('clinic_id', $clinicId)
                ->first();
    
            if (!$insuranceCompany) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'The selected insurance company does not belong to your clinic.',
                ], 422));
            }
        }
    
        try {
            $validated = $validator->validated();
            $validated['clinic_id'] = $clinicId;
            $validated['added_by'] = $addedById;
    
            // ⭐ استدعاء السرفس بدل إنشاء المريض هنا
            $patient = app(\App\Services\PatientWithCredentialsService::class)->create($validated);
            
            return response()->json([
                'status' => true,
                'message' => 'Patient created successfully',
                'data' => [
                    'id' => $patient->id,
                    'patient_name' => $patient->patient_name,
                    'mobile' => $patient->mobile,
                    'clinic_id' => $patient->clinic_id,
                    'gender' => $patient->gender,
                    'dob' => $patient->dob,
                    'whatsapp' => $patient->whatsapp,
                    'patient_age' => $patient->patient_age,
                    'doctor_id' => $patient->doctor_id,
                    'referred_from' => $patient->referred_from,
                    'payment_method' => $patient->payment_method,
                    'insurance_company_id' => $patient->insurance_company_id,
                    'coverage_category_id' => $patient->coverage_category_id,
                    'insurance_card_number' => $patient->insurance_card_number,
                    'password' => $patient->plain_password, // الباسورد العشوائي
                ]
            ], 201);

    
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Could not create patient',
                'error' => $e->getMessage()
            ], 500));
        }
    }




    public function show($id)
    {
        $validator = Validator::make(['id' => $id], [
            'id' => 'required|exists:patients,id,deleted_at,NULL',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422));
        }

        $patient = Patient::with([
            'doctor' => fn($q) => $q->whereNull('deleted_at'),
            'insuranceCompany' => fn($q) => $q->whereNull('deleted_at'),
            'coverageCategory' => fn($q) => $q->whereNull('deleted_at'),
            'useraddedBy' => fn($q) => $q->whereNull('deleted_at'),
            'medicalConditions' => fn($q) => $q->whereNull('deleted_at'),
        ])->whereNull('deleted_at')->find($id);

        if (!$patient || $patient->clinic_id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Patient not found',
            ], 404));
        }

        $result = [
            'id' => $patient->id,
            'patient_name' => $patient->patient_name,
            'gender' => $patient->gender,
            'mobile' => $patient->mobile,
            'whatsapp' => $patient->whatsapp,
            'patient_age' => $patient->patient_age,
            'dob' => $patient->dob,
            'doctor_name' => $patient->doctor?->name,
            'doctor_id' => $patient->doctor?->id,
            'insurance_company_name' => $patient->insuranceCompany?->name,
            'insurance_company_id' => $patient->insuranceCompany?->id,
            'coverage_category_name' => $patient->coverageCategory?->name,
            'coverage_category_id' => $patient->coverageCategory?->id,
            'referred_from' => $patient->referred_from,
            'payment_method' => $patient->payment_method,
            'added_by' => $patient->useraddedBy?->name,
            'medical_conditions' => $patient->medicalConditions->map(function ($pati) {
                return [
                    'id' => $pati->id,
                    'medical_condition_name' => $pati->condition_name
                ];
            }),
            'created_at' => $patient->created_at,
            'updated_at' => $patient->updated_at,
        ];

        return response()->json([
            'status' => true,
            'data' => $result
        ]);
    }




    // public function update(Request $request, $id)
    // {
    //     $clinicId = Auth::user()->clinic_id;
    //     $addedById = Auth::user()->id;

    //     $validator = Validator::make($request->all(), [
    //         'patient_name' => 'required|string|unique:patients,patient_name,' . $id,
    //         'gender' => 'required|in:male,female',
    //         'mobile' => ['required', 'string', function ($attribute, $value, $fail) use ($clinicId, $id) {
    //             $exists = Patient::where('mobile', $value)
    //                 ->where('clinic_id', $clinicId)
    //                 ->where('id', '!=', $id)
    //                 ->exists();
    //             if ($exists) {
    //                 $fail('The mobile number has already been taken in your clinic.');
    //             }
    //         }],
    //         'whatsapp' => 'nullable|string',
    //         'dob' => 'required|date|before:today',
    //         'patient_age' => 'nullable|integer|min:0',
    //         'doctor_id' => 'required|exists:employees,id',
    //         'referred_from' => 'nullable|string',
    //         'payment_method' => 'required|in:cash,insurance',
    //         'insurance_company_id' => 'nullable|exists:insurance_companies,id',
    //         'coverage_category_id' => 'nullable|exists:coverage_categories,id',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'Validation Error',
    //             'errors' => $validator->errors()
    //         ], 422));
    //     }

    //     // التأكد من أن الموظف فعلاً دكتور بنفس العيادة
    //     $doctor = Employee::where('id', $request->doctor_id)
    //         ->where('clinic_id', $clinicId)
    //         ->where('is_dr', 1)
    //         ->first();

    //     if (!$doctor) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'The selected doctor is not valid or does not belong to your clinic.',
    //         ], 422));
    //     }

    //     // التأكد من شركة التأمين بنفس العيادة (لو موجودة)
    //     if ($request->insurance_company_id) {
    //         $insuranceCompany = InsuranceCompany::where('id', $request->insurance_company_id)
    //             ->where('clinic_id', $clinicId)
    //             ->first();
    //         if (!$insuranceCompany) {
    //             throw new HttpResponseException(response()->json([
    //                 'status' => false,
    //                 'message' => 'The selected insurance company does not belong to your clinic.',
    //             ], 422));
    //         }
    //     }

    //     try {
    //         $patient = Patient::findOrFail($id);

    //         $validated = $validator->validated();
    //         $validated['clinic_id'] = $clinicId;
    //         $validated['added_by'] = $addedById;

    //         $patient->update($validated);
    //         return new PatientResource($patient);
    //     } catch (\Exception $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'Could not update patient',
    //             'error' => $e->getMessage()
    //         ], 500));
    //     }
    // }



    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;
        $addedById = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'patient_name' => 'required|string|unique:patients,patient_name,' . $id,
            'gender' => 'required|in:male,female',
            'mobile' => ['required', 'string', function ($attribute, $value, $fail) use ($clinicId, $id) {
                $exists = Patient::where('mobile', $value)
                    ->where('clinic_id', $clinicId)
                    ->where('id', '!=', $id)
                    ->exists();
                if ($exists) {
                    $fail('The mobile number has already been taken in your clinic.');
                }
            }],
            'whatsapp' => 'nullable|string',
            'dob' => 'nullable|date|before:today',
            'patient_age' => 'nullable|integer|min:0',
            'doctor_id' => 'required|exists:employees,id',
            'referred_from' => 'nullable|string',
            'payment_method' => 'required|in:cash,insurance',
            'insurance_company_id' => 'nullable|exists:insurance_companies,id',
            'coverage_category_id' => 'nullable|exists:coverage_categories,id',

            // إضافة التحقق من الحالات الصحية
            'medical_conditions' => 'nullable|array',
            'medical_conditions.*' => 'required',

        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422));
        }

        $doctor = Employee::where('id', $request->doctor_id)
            ->where('clinic_id', $clinicId)
            ->where('is_dr', '1')
            ->first();

        if (!$doctor) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'The selected doctor is not valid or does not belong to your clinic.'
            ], 422));
        }

        $patient = Patient::where('id', $id)->where('clinic_id', $clinicId)->first();

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'Patient not found.'
            ], 404);
        }

        // تحديث بيانات المريض
        $patient->update([
            'patient_name' => $request->patient_name,
            'gender' => $request->gender,
            'mobile' => $request->mobile,
            'whatsapp' => $request->whatsapp,
            'dob' => $request->dob,
            'patient_age' => $request->patient_age,
            'doctor_id' => $request->doctor_id,
            'referred_from' => $request->referred_from,
            'payment_method' => $request->payment_method,
            'insurance_company_id' => $request->insurance_company_id,
            'coverage_category_id' => $request->coverage_category_id,
        ]);

        // تحديث الحالات الصحية
        if ($request->has('medical_condition_ids')) {
            $patient->medicalConditions()->sync($request->medical_condition_ids);
        }
        
        $conditionIds = [];

if ($request->has('medical_conditions')) {
    foreach ($request->medical_conditions as $item) {

        // لو رقم ID جاهز
        if (is_numeric($item)) {

            $exists = MedicalCondition::find($item);
            if ($exists) {
                $conditionIds[] = $item;
                continue;
            }
        }

        // لو String → أنشئ أو رجّع الحالة
        $condition = MedicalCondition::firstOrCreate(
            ['condition_name' => $item],
            ['created_at' => now()]
        );

        $conditionIds[] = $condition->id;
    }

    // اعمل Sync
    $patient->medicalConditions()->sync($conditionIds);
}


        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات المريض بنجاح',
            'data' => $patient->load(['medicalConditions:medical_conditions.id,condition_name'])
        ]);
    }





    public function destroy($id)
    {
        $patient = Patient::find($id);

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'Patient not found',
            ], 404);
        }

        $patient->delete();

        return response()->json([
            'status' => true,
            'message' => 'Patient deleted successfully',
        ]);
    }



    public function getDoctorsByMainSpecialization(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'specilization_id' => 'required|exists:main_specilizations,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors(),
            ], 422));
        }

        $specilizationId = $request->input('specilization_id');
        $clinicId = Auth::user()->clinic_id;

        try {
            $doctors = Employee::where('specilazation_id', $specilizationId)
                ->where('is_dr', '1')
                ->where('clinic_id', $clinicId)  // فلترة حسب العيادة
                ->get(['id', 'name', 'specilazation_id']);

            return response()->json([
                'status' => true,
                'doctors' => $doctors,
            ]);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Server Error',
                'error' => $e->getMessage(),
            ], 500));
        }
    }



    public function getCoverageCategoriesByCompany(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_id' => 'required|exists:insurance_companies,id', // تأكدت من صحة الـ company_id
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors(),
            ], 422));
        }

        $companyId = $request->input('company_id');
        $clinicId = Auth::user()->clinic_id;

        try {
            $categories = CoverageCategory::where('company_id', $companyId)
                ->where('clinic_id', $clinicId)  // فلترة حسب العيادة
                ->get(['id', 'name', 'coverage_percentage']);

            return response()->json([
                'status' => true,
                'coverage_categories' => $categories,
            ]);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Server Error',
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
