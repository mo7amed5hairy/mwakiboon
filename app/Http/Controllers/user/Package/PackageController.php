<?php

namespace App\Http\Controllers\user\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\PackageRequest;
use App\Models\user\Package\Package;
use Illuminate\Support\Facades\Auth;

class PackageController extends Controller
{

    public function index()
    {
        $clinicId = Auth::user()->clinic_id;
        $packages = Package::with('specialization:id,clinic_specilization_name')->where('clinic_id', $clinicId)->get();
        return response()->json([
            'message' => 'تم جلب جميع الباقات بنجاح.',
            'status' => true,
            'data' => $packages,
        ]);
    }

    public function store(PackageRequest $request)
    {
        $clinicId = Auth::user()->clinic_id;
        $package = Package::create([
            'package_name' => $request->package_name,
            'number_of_sessions' => $request->number_of_sessions,
            'price' => $request->price,
            'clinic_specialization_id' => $request->clinic_specialization_id,
            'clinic_id' => $clinicId,
            'note' => $request->note,
        ]);

        return response()->json([
            'message' => 'تم إنشاء الباقة بنجاح.',
            'status' => true,
            'data' => $package,
        ], 201);
    }

    public function update(PackageRequest $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;
        $package = Package::forClinic($clinicId)->find($id);

        if (!$package) {
            return response()->json([
                'message' => 'لم يتم العثور على الباقة.',
                'status' => false,
            ], 404);
        }
        $package->update([
            'package_name' => $request->package_name,
            'number_of_sessions' => $request->number_of_sessions,
            'price' => $request->price,
            'clinic_specialization_id' => $request->clinic_specialization_id,
            'note' => $request->note,
        ]);
        return response()->json([
            'message' => 'تم تعديل الباقة بنجاح.',
            'status' => true,
            'data' => $package,
        ]);
    }

    public function destroy($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $package = Package::forClinic($clinicId)->find($id);
        if (!$package) {
            return response()->json([
                'message' => 'لم يتم العثور على الباقة.',
                'status' => false,
            ], 404);
        }

        $package->delete();

        return response()->json([
            'message' => 'تم حذف الباقة بنجاح.',
            'status' => true,
        ]);
    }
}
