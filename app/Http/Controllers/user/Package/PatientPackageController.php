<?php

namespace App\Http\Controllers\user\Package;

use App\Helpers\PriceHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Package\CreatePatientPackageRequest;
use App\Models\user\Package\Package;
use App\Models\user\Package\PatientPackage;
use App\Models\user\Package\PatientsPackageDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class PatientPackageController extends Controller
{
    protected $priceHelper;

    public function __construct(PriceHelper $priceHelper)
    {
        $this->priceHelper = $priceHelper;
    }
    public function index(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);
        $clinicId = Auth::user()->clinic_id;
        $patientPackages = PatientPackage::with('patientsPackageDetails')->where(['clinic_id'  => $clinicId, 'patient_id' => $request->patient_id,])->get();
        $totalSessions = $patientPackages->sum('number_of_sessions');
        $completeSessions = $patientPackages->flatMap->patientsPackageDetails->where('status', 'completed')->count();
        $patientPackages = $patientPackages->map(function ($package) {
            $completed = $package->patientsPackageDetails->where('status', 'completed')->count();
            $total = $package->number_of_sessions;
            $package->percentage = $total > 0 ? round(($completed / $total) * 100, 2) : 0;
            $package->completed_count = $completed;
            return $package;
        });

        return response()->json([
            'message'           => 'تم جلب جميع الباقات بنجاح.',
            'status'            => true,
            'total_session'     => $totalSessions,
            'complete_session'  => $completeSessions,
            'data'              => $patientPackages,
        ]);
    }

    public function store(CreatePatientPackageRequest $request)
    {
        DB::beginTransaction();
        try {
            $clinicId = Auth::user()->clinic_id;
            $package = Package::findOrFail($request->package_id);
            $patientPackage = PatientPackage::create([
                'package_name'        => $package->package_name,
                'patient_id'          => $request->patient_id,
                'package_id'          => $request->package_id,
                'number_of_sessions'  => $package->number_of_sessions,
                'price'               => $package->price,
                'clinic_id'           => $clinicId,
            ]);

            for ($i = 0; $i < $package->number_of_sessions; $i++) {
                $patientPackage->patientsPackageDetails()->create();
            }

            $this->priceHelper->getPrice($request->patient_id, $clinicId, $request->package_id, 'package',$request->doctor_id);

            DB::commit();

            return response()->json([
                'message' => 'تم إضافة الباقة بنجاح.',
                'status'  => true,
                'data'    => $patientPackage->load('patientsPackageDetails'),
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'حدث خطأ أثناء إضافة الباقة.',
                'status'  => false,
                'error'   => $e->getMessage(),
            ], 500);
        }
    }



    public function get_sessions(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:patients_package,id',
        ]);
        $sessions = PatientsPackageDetail::where('patients_package_id', $request->package_id)->get();
        return response()->json([
            'message' => 'تم جلب الجلسات الخاصة بالباكدج بنجاح.',
            'status'  => true,
            'data'    => $sessions,
        ]);
    }

    public function session_management(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:patients_package_details,id',
        ]);
        $session = PatientsPackageDetail::findOrFail($request->id);

        if (is_null($session->check_in)) {
            $session->check_in = now();
            $session->status = 'check_in';
            $session->save();
            return response()->json([
                'message' => 'تم تسجيل دخول الجلسة (check_in) بنجاح.',
                'status'  => true,
                'data'    => $session,
            ]);
        }

        if (is_null($session->check_out)) {
            $session->check_out = now();
            $session->status = 'completed';
            $session->save();
            return response()->json([
                'message' => 'تم تسجيل خروج الجلسة (check_out) بنجاح.',
                'status'  => true,
                'data'    => $session,
            ]);
        }

        return response()->json([
            'message' => 'تم إنهاء هذه الجلسة بالفعل.',
            'status'  => false,
            'data'    => $session,
        ]);
    }
}
