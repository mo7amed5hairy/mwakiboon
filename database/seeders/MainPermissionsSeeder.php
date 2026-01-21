<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\admin\MainPermission;

class MainPermissionsSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            ['en' => 'dashboard', 'ar' => 'لوحة التحكم'],
            ['en' => 'calendar', 'ar' => 'التقويم'],
            ['en' => 'add_patient', 'ar' => 'إضافة مريض'],
            ['en' => 'patient_file', 'ar' => 'ملف المريض'],
            ['en' => 'chart', 'ar' => 'الرسم البياني'],
            ['en' => 'closing_shift', 'ar' => 'إغلاق الشيفت'],
            ['en' => 'General_report', 'ar' => 'التقرير العام'],
            ['en' => 'net_profit', 'ar' => 'صافي الربح'],
            ['en' => 'insurance_companies', 'ar' => 'شركات التأمين'],
            ['en' => 'patients_payments', 'ar' => 'مدفوعات المرضى'],
            ['en' => 'patient_items', 'ar' => 'عناصر المريض'],
            ['en' => 'remaining_amount', 'ar' => 'المبلغ المتبقي'],
            ['en' => 'advance_revenue', 'ar' => 'الإيراد المقدم'],
            ['en' => 'clinic_expenses', 'ar' => 'مصروفات العيادة'],
            ['en' => 'item_list', 'ar' => 'قائمة العناصر'],
            ['en' => 'sub_item_list', 'ar' => 'قائمة العناصر الفرعية'],
            ['en' => 'medications_list', 'ar' => 'قائمة الأدوية'],
            ['en' => 'sub_medications_list', 'ar' => 'قائمة الأدوية الفرعية'],
            ['en' => 'Suppliers', 'ar' => 'الموردين'],
            ['en' => 'clinic_settings', 'ar' => 'إعدادات العيادة'],
            ['en' => 'dep_list', 'ar' => 'قائمة الأقسام'],
            ['en' => 'ListOfEntries', 'ar' => 'قائمة القيود'],
            ['en' => 'clinic_lab_list', 'ar' => 'قائمة مختبر العيادة'],
            ['en' => 'lab_teeth', 'ar' => 'مختبر الأسنان'],
            ['en' => 'procedures_list', 'ar' => 'قائمة الإجراءات'],
        ];

        foreach ($permissions as $perm) {
            MainPermission::create([
                'permission_name' => $perm,
                'description' => null,
            ]);
        }
    }
}
