<?php

namespace App\Http\Controllers\user;

use App\Models\user\Bed;
use App\Models\user\Room;
use App\Models\user\PatientBooking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class RoomController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $rooms = Room::with(['roomType:id,room_type', 'clinic:id,clinic_name'])
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $rooms->map(function ($room) {
                return [
                    'id' => $room->id,
                    'room_name' => $room->room_name,
                    'beds_no' => $room->beds_no ?? 0,
                    'room_type' => $room->roomType?->room_type ?? 'غير متوفر',
                    'room_type_id' => $room->roomType?->id ?? 'غير متوفر',
                    'clinic_name' => $room->clinic?->clinic_name ?? 'غير متوفر',
                ];
            })
        ]);
    }




    // public function store(Request $request)
    // {
    //     try {
    //         $data = $request->validate([
    //             'room_name' => 'required|string',
    //             'room_type_id' => 'required|exists:room_types,id',
    //             'beds_no' => 'required|integer|min:1',
    //         ]);

    //         $data['clinic_id'] = Auth::user()->clinic_id;

    //         $exists = Room::where('room_name', $data['room_name'])
    //             ->where('clinic_id', $data['clinic_id'])
    //             ->exists();

    //         if ($exists) {
    //             throw ValidationException::withMessages([
    //                 'room_name' => ['الغرفة موجودة مسبقاً لهذه العيادة.']
    //             ]);
    //         }

    //         // إنشاء الغرفة
    //         $room = Room::create($data);

    //         // جلب آخر رقم سرير في الجدول كله (بغض النظر عن العيادة)
    //         $lastBedNumber = Bed::orderByRaw('CAST(SUBSTRING_INDEX(bed_no, " ", -1) AS UNSIGNED) DESC')
    //             ->value('bed_no');

    //         // استخراج الرقم فقط من آخر سرير (مثلاً "سرير 7" => 7)
    //         $start = 1;
    //         if ($lastBedNumber) {
    //             $parts = explode(' ', $lastBedNumber);
    //             $start = isset($parts[1]) ? ((int) $parts[1]) + 1 : 1;
    //         }

    //         // إنشاء الأسرة بالتسلسل
    //         for ($i = 0; $i < $data['beds_no']; $i++) {
    //             Bed::create([
    //                 'clinic_id' => $data['clinic_id'],
    //                 'room_id' => $room->id,
    //                 'bed_no' => 'سرير ' . ($start + $i),
    //             ]);
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم إنشاء الغرفة والسراير بنجاح',
    //             'data' => $room
    //         ], 201);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'خطأ في التحقق من البيانات',
    //             'errors' => $e->errors()
    //         ], 422));
    //     }
    // }
    
    
    public function store(Request $request)
{
    try {
        // التحقق من البيانات المدخلة باستخدام الفاليديشن
        $data = $request->validate([
            'room_name' => 'required|string',
            'room_type_id' => 'required|exists:room_types,id',
            'beds_no' => 'required|integer|min:1',
        ]);

        // إضافة clinic_id بناءً على العيادة الحالية
        $data['clinic_id'] = Auth::user()->clinic_id;

        // التحقق إذا كانت الغرفة موجودة مسبقاً
        $exists = Room::where('room_name', $data['room_name'])
            ->where('clinic_id', $data['clinic_id'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'room_name' => ['الغرفة موجودة مسبقاً لهذه العيادة.']
            ]);
        }

        // إنشاء الغرفة
        $room = Room::create($data);

        // جلب آخر رقم سرير في الجدول كله (بغض النظر عن العيادة)
        $lastBedNumber = Bed::orderByRaw('CAST(SUBSTRING_INDEX(bed_no, " ", -1) AS UNSIGNED) DESC')
            ->value('bed_no');

        // استخراج الرقم فقط من آخر سرير (مثلاً "سرير 7" => 7)
        $start = 1;
        if ($lastBedNumber) {
            $parts = explode(' ', $lastBedNumber);
            $start = isset($parts[1]) ? ((int) $parts[1]) + 1 : 1;
        }

        // إنشاء الأسرة بالتسلسل
        for ($i = 0; $i < $data['beds_no']; $i++) {
            Bed::create([
                'clinic_id' => $data['clinic_id'],
                'room_id' => $room->id,
                'bed_no' => 'سرير ' . ($start + $i),
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء الغرفة والسراير بنجاح',
            'data' => $room
        ], 201);
    } catch (ValidationException $e) {
        // عرض الأخطاء في حالة الفاليديشن
        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $e->errors() // هذه الدالة تقوم بإرجاع الأخطاء من الفاليديشن
        ], 422);
    } catch (\Exception $e) {
        // التعامل مع أي خطأ آخر
        return response()->json([
            'status' => false,
            'message' => 'خطأ غير متوقع أثناء إنشاء الغرفة',
            'error' => $e->getMessage()
        ], 500);
    }
}





    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $room = Room::with([
            'roomType:id,room_type', 
            'clinic:id,clinic_name',
            'beds' => function ($query) use ($clinicId) {
                $query->where('clinic_id', $clinicId); // 🔒 فلتر الأسرة حسب عيادة المستخدم
            }
        ])
            ->where('clinic_id', $clinicId)  // 🔒 تأكد إن الغرفة ضمن عيادة المستخدم
            ->find($id); // أو ممكن تستخدم ->where('id', $id)->first()

        if (!$room) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الغرفة غير موجودة أو لا تتبع العيادة الخاصة بك.'
            ], 404));
        }

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $room->id,
                'room_name' => $room->room_name,
                'beds_no' => $room->beds_no ?? 0,
                'room_type' => optional($room->roomType)->room_type ?? 'غير متوفر',
                'room_type_id' => optional($room->roomType)->id ?? 'غير متوفر',
                'clinic_name' => optional($room->clinic)->clinic_name ?? 'غير متوفر',
                'beds' => $room->beds->map(function ($bed) {
                    return [
                        'id' => $bed->id,
                        'bed_no' => $bed->bed_no,
                    ];
                })
            ]
        ]);
    }


    public function edit($id)
    {
        // غالبًا نفس show في RESTful APIs
        return $this->show($id);
    }

    // public function update(Request $request, $id)
    // {
    //     $room = Room::find($id);

    //     if (!$room) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'الغرفة غير موجودة'
    //         ], 404));
    //     }

    //     $input = $request->except('clinic_id');

    //     $data = validator($input, [
    //         'room_name' => 'required|string',
    //         'room_type_id' => 'required|exists:room_types,id',
    //         'beds_no' => 'required|integer|min:1',
    //     ])->validate();

    //     $data['clinic_id'] = Auth::user()->clinic_id;

    //     $exists = Room::where('room_name', $data['room_name'])
    //         ->where('clinic_id', $data['clinic_id'])
    //         ->where('id', '!=', $room->id)
    //         ->exists();

    //     if ($exists) {
    //         throw ValidationException::withMessages([
    //             'room_name' => ['الغرفة موجودة مسبقاً لهذه العيادة.']
    //         ]);
    //     }

    //     $room->update($data);

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم تحديث بيانات الغرفة بنجاح',
    //         'data' => $room
    //     ]);
    // }
    
    
    
    public function update(Request $request, $id)
    {
        $room = Room::with('beds')->find($id);
    
        if (!$room) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الغرفة غير موجودة'
            ], 404));
        }
    
        $input = $request->except('clinic_id');
    
        $data = validator($input, [
            'room_name' => 'required|string',
            'room_type_id' => 'required|exists:room_types,id',
            'beds_no' => 'required|integer|min:1',
        ])->validate();
    
        $data['clinic_id'] = Auth::user()->clinic_id;
    
        $exists = Room::where('room_name', $data['room_name'])
            ->where('clinic_id', $data['clinic_id'])
            ->where('id', '!=', $room->id)
            ->exists();
    
        if ($exists) {
            throw ValidationException::withMessages([
                'room_name' => ['الغرفة موجودة مسبقاً لهذه العيادة.']
            ]);
        }
    
        $room->update($data);
    
        // ===== إدارة السراير =====
        $currentBeds = $room->beds()->orderBy('id')->get();
        $oldBedCount = $currentBeds->count();
        $newBedCount = $data['beds_no'];
    
        if ($newBedCount > $oldBedCount) {
            // أضف سراير جديدة بعد آخر رقم موجود في نفس الغرفة
            $lastBedNo = $currentBeds->map(function($bed) {
                preg_match('/\d+$/', $bed->bed_no, $matches);
                return (int)($matches[0] ?? 0);
            })->max();
    
            $bedsToAdd = $newBedCount - $oldBedCount;
            for ($i = 1; $i <= $bedsToAdd; $i++) {
                $room->beds()->create([
                    'bed_no' => 'سرير ' . ($lastBedNo + $i),
                    'clinic_id' => $room->clinic_id,
                ]);
            }
        } elseif ($newBedCount < $oldBedCount) {
            // احذف السراير الغير محجوزة فقط من نهاية التسلسل
            $bedsToRemove = $oldBedCount - $newBedCount;
    
            $availableBeds = $currentBeds->reverse()->filter(function($bed) {
                return !PatientBooking::where('bed_id', $bed->id)
                    ->whereNotIn('status', ['cancelled', 'complete', 'check-out'])
                    ->exists();
            });
    
            // لو عدد الأسرّة المتاحة للحذف أقل من المطلوب، نرجع رسالة خطأ
            if ($availableBeds->count() < $bedsToRemove) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'لا يمكن حذف بعض الأسرّة لأنها مرتبطة بحجوزات نشطة'
                ], 422));
            }
    
            $removedCount = 0;
            foreach ($availableBeds as $bed) {
                $bed->forceDelete();
                $removedCount++;
                if ($removedCount == $bedsToRemove) break;
            }
        }
    
        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات الغرفة بنجاح',
            'data' => $room->load('beds')
        ]);
    }





    public function destroy($id)
    {
        $room = Room::find($id);

        if (!$room) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الغرفة غير موجودة'
            ], 404));
        }

        $room->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الغرفة بنجاح'
        ]);
    }
}
