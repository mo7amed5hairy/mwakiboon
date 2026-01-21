<?php

namespace App\Services;

use App\Models\user\Patient;
use App\Models\PatientCredential;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientWithCredentialsService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {

            // 1. إنشاء المريض
            $patient = Patient::create($data);

            // 2. إنشاء باسورد عشوائي
            $randomPassword = Str::random(8); // 8 أحرف عشوائية

            // 3. إنشاء credential بدون patient_id
            $credential = PatientCredential::create([
                'mobile'   => $data['mobile'],
                'password' => Hash::make($randomPassword),
            ]);

            // 4. ربط credential + patient + clinic
            DB::table('clinic_patient_credentials')->insert([
                'clinic_id'     => $data['clinic_id'],
                'patient_id'    => $patient->id,
                'credential_id' => $credential->id,
            ]);

            // 5. إرجاع المريض مع الباسورد العشوائي
            $patient->plain_password = $randomPassword; // نضيفه ديناميكياً

            return $patient;
        });
    }
}
