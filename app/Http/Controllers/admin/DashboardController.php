<?php

namespace App\Http\Controllers\admin;

use App\Models\admin\Clinic;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\admin\MainPermission;
use App\Models\admin\ClinicsSpecilization;
use App\Models\admin\MainSpecilization;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{
    public function index()
    {
        // جلب العيادات والتخصصات
        $clinics = Clinic::all();
        $main_specilizations = MainSpecilization::get();
        $currencies = DB::table('currencies')->get();

        // جلب الصلاحيات وتحويل الاسم العربي مباشرة
        $permissions = MainPermission::select('id', 'permission_name')->get()->transform(function ($item) {
            $decoded = json_decode($item->permission_name, true);

            return (object)[
                'id' => $item->id,
                'ar' => $decoded['ar'] ?? $item->permission_name,
                'en' => $decoded['en'] ?? $item->permission_name,
            ];
        });

        // تمرير البيانات للـ view
        return view('admin.Dashboard.index', compact('clinics', 'main_specilizations', 'permissions','currencies'));
    }
}
