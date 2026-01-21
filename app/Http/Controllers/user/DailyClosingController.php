<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Events\WalletUpdated;
use App\Models\user\DailyClosure;
use App\Models\user\EmployeeWallet;
use App\Models\user\PatientPayment;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Events\ProductExpired;


class DailyClosingController extends Controller
{

    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $query = DailyClosure::with(['employee:id,name'])
            ->where('clinic_id', $clinicId);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('closing_date', $request->date);
        }

        $records = $query->orderBy('closing_date', 'desc')->get();

        $data = $records->map(function ($item) {
            return [
                'id' => $item->id,
                'employee_id' => $item->employee_id,
                'employee_name' => $item->employee->name ?? null,
                'amount_required' => $item->amount_required,
                'amount_collected' => $item->amount_collected,
                'date' => $item->closing_date->format('Y-m-d'),
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }


    // public function store(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'employee_id'      => 'required|exists:employees,id',
    //         'amount_required'  => 'required|numeric|min:0',
    //         'amount_collected' => 'required|numeric|min:0',
    //         'date'             => 'nullable|date',
    //     ]);

    //     $validator->after(function ($validator) use ($request) {
    //         // التحقق من أن المبلغ المحصل لا يزيد عن المطلوب
    //         if ($request->amount_collected > $request->amount_required) {
    //             $validator->errors()->add('amount_collected', 'المبلغ المُحصّل لا يمكن أن يكون أكبر من المبلغ المطلوب.');
    //         }

    //         // التحقق من أن التاريخ ليس في المستقبل
    //         if ($request->filled('date')) {
    //             $date = Carbon::parse($request->date)->startOfDay();
    //             $today = Carbon::today();

    //             if ($date->gt($today)) {
    //                 $validator->errors()->add('date', 'لا يمكن إغلاق يومية بتاريخ مستقبلي. يجب أن يكون اليوم أو يوم سابق فقط.');
    //             }
    //         }
    //     });

    //     if ($validator->fails()) {
    //         throw ValidationException::withMessages($validator->errors()->toArray());
    //     }

    //     $clinicId = Auth::user()->clinic_id;
    //     $date = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();

    //     $existing = DailyClosure::where('employee_id', $request->employee_id)
    //         ->where('clinic_id', $clinicId)
    //         ->whereDate('closing_date', $date)
    //         ->first();

    //     if ($existing) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'This employee already has a closing entry for this date.'
    //         ], 409);
    //     }

    //     $record = DailyClosure::create([
    //         'clinic_id'        => $clinicId,
    //         'employee_id'      => $request->employee_id,
    //         'amount_required'  => $request->amount_required,
    //         'amount_collected' => $request->amount_collected,
    //         'closing_date'     => $date,
    //     ]);

    //     $lastWallet = EmployeeWallet::where('employee_id', $request->employee_id)
    //         ->where('clinic_id', $clinicId)
    //         ->latest('closing_date')
    //         ->first();

    //         $opening = $lastWallet?->closing_balance ?? 0;
    //         $expected = (float) $request->amount_required;
    //         $received = (float) $request->amount_collected;
    //         $closingBalance = $opening + ($expected - $received);
        
    //         $wallet = EmployeeWallet::create([
    //             'employee_id'      => $request->employee_id,
    //             'clinic_id'        => $clinicId,
    //             'closing_date'     => $date,
    //             'opening_balance'  => $opening,
    //             'expected_amount'  => $expected,
    //             'received_amount'  => $received,
    //             'closing_balance'  => $closingBalance,
    //         ]);
        
          
    //         // ✅ Safely trigger event without affecting the response
    //         try {
    //             event(new WalletUpdated($request->employee_id, [
    //                 'balance' => $closingBalance
    //             ]));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
                
    //         }
        
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Daily closing and employee wallet record saved successfully.',
    //             'data' => $record
    //         ]);
    // }
    
    
    
// public function store(Request $request)
// {
//     $validator = Validator::make($request->all(), [
//         'employee_id'      => 'required|exists:employees,id',
//         'amount_required'  => 'required|numeric|min:0',
//         'amount_collected' => 'required|numeric|min:0',
//         'date'             => 'required|date',
//     ]);

//     $validator->after(function ($validator) use ($request) {
//         if ($request->amount_collected > $request->amount_required) {
//             $validator->errors()->add('amount_collected', 'المبلغ المُحصّل لا يمكن أن يكون أكبر من المبلغ المطلوب.');
//         }

//         // ✅ التحقق من أن التاريخ = النهاردة فقط
//         $today = Carbon::today()->toDateString();
//         if ($request->date !== $today) {
//             $validator->errors()->add('date', 'مسموح بتاريخ النهاردة فقط: ' . $today);
//         }
//     });

//     if ($validator->fails()) {
//         throw ValidationException::withMessages($validator->errors()->toArray());
//     }

//     $clinicId = Auth::user()->clinic_id;
//     $date = Carbon::today();

// $record = DailyClosure::create([
//     'clinic_id'        => $clinicId,
//     'employee_id'      => $request->employee_id,
//     // دايمًا خليه آخر expected_amount مش ينقص
//     'amount_required'  => (float) $request->amount_required,
//     // دا المبلغ اللي اتسدد في العملية دي
//     'amount_collected' => (float) $request->amount_collected,
//     'closing_date'     => $date,
// ]);


// $wallet = EmployeeWallet::where('employee_id', $request->employee_id)
//     ->where('clinic_id', $clinicId)
//     ->whereDate('closing_date', $date)
//     ->first();

// if ($wallet) {
//     // ✅ تحديث record اليوم
//     // نعتمد القيمة الجديدة للـ expected (مش نجمعها)
//     $wallet->expected_amount = (float) $request->amount_required;

//     // نجمع المبالغ المستلمة فقط
//     $wallet->received_amount += (float) $request->amount_collected;

//     // حساب الرصيد وإلزامه بأن لا يقل عن صفر
//     $rawClosing = $wallet->opening_balance + ($wallet->expected_amount - $wallet->received_amount);
//     $wallet->closing_balance = $rawClosing > 0 ? $rawClosing : 0;

//     $wallet->save();
// } else {
//     // ✅ لو مش موجود → إنشاء record جديد
//     $lastWallet = EmployeeWallet::where('employee_id', $request->employee_id)
//         ->where('clinic_id', $clinicId)
//         ->latest('id')
//         ->first();

//     $opening = $lastWallet?->closing_balance ?? 0;
//     $expected = (float) $request->amount_required;
//     $received = (float) $request->amount_collected;
//     $closingBalance = $opening + ($expected - $received);

//     // منع السالب عند الإنشاء أيضاً
//     if ($closingBalance < 0) {
//         $closingBalance = 0;
//     }

//     $wallet = EmployeeWallet::create([
//         'employee_id'      => $request->employee_id,
//         'clinic_id'        => $clinicId,
//         'closing_date'     => $date,
//         'opening_balance'  => $opening,
//         'expected_amount'  => $expected,
//         'received_amount'  => $received,
//         'closing_balance'  => $closingBalance,
//     ]);
// }



//     // try {
//     //     event(new WalletUpdated($request->employee_id, [
//     //         'balance' => $wallet->closing_balance
//     //     ]));
//     // } catch (\Throwable $e) {
//     //     Log::error('Pusher event failed: ' . $e->getMessage());
//     // }


// try {
//     event(new ProductExpired(
//         'employee', // channelType
//         $request->employee_id, // channelId
//         'wallet_updated', // type
//         [
//             'balance' => $wallet->closing_balance
//         ], 
//         'WalletUpdated' // eventName
//     ));
// } catch (\Throwable $e) {
//     Log::error('Pusher event failed: ' . $e->getMessage());
// }


//     return response()->json([
//         'status' => true,
//         'message' => 'Daily closing and employee wallet record saved successfully.',
//         'data' => $wallet
//     ]);
// }






public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'employee_id'      => 'required|exists:employees,id',
        'amount_required'  => 'required|numeric|min:0',
        'amount_collected' => 'required|numeric|min:0',
        'date'             => 'required|date',
    ]);

    $validator->after(function ($validator) use ($request) {
        if ($request->amount_collected > $request->amount_required) {
            $validator->errors()->add('amount_collected', 'المبلغ المُحصّل لا يمكن أن يكون أكبر من المبلغ المطلوب.');
        }

        // ✅ التحقق من أن التاريخ = النهاردة فقط
        $today = Carbon::today()->toDateString();
        if ($request->date !== $today) {
            $validator->errors()->add('date', 'مسموح بتاريخ النهاردة فقط: ' . $today);
        }
    });

    if ($validator->fails()) {
        throw ValidationException::withMessages($validator->errors()->toArray());
    }

    $clinicId = Auth::user()->clinic_id;
    $date = Carbon::today();

    // ======= نحسب الـ expected الفعلي و total received بعد هذه الدفعة =======
    // هل فيه wallet لليوم؟
    $todayWallet = EmployeeWallet::where('employee_id', $request->employee_id)
        ->where('clinic_id', $clinicId)
        ->whereDate('closing_date', $date)
        ->first();

    if ($todayWallet) {
        // استخدم الـ expected الموجود لليوم، أو حدثه لو الريدكوست بتاع expected أكبر (زي إضافة فاتورة جديدة)
        $expectedToUse = $todayWallet->expected_amount;
        if ((float) $request->amount_required > $expectedToUse) {
            $expectedToUse = (float) $request->amount_required;
        }

        $totalReceivedAfter = $todayWallet->received_amount + (float) $request->amount_collected;
    } else {
        // أول عملية اليوم: expected من الريكوست
        $expectedToUse = (float) $request->amount_required;
        $totalReceivedAfter = (float) $request->amount_collected;
    }

    // المتبقى بعد الدفعة (لا نسمح بسالب)
    $remainingAfter = $expectedToUse - $totalReceivedAfter;
    if ($remainingAfter < 0) {
        $remainingAfter = 0;
    }

    // ======= الآن نُنشئ سجل الـ daily_closings بحيث amount_required يعكس المتبقى بعد هذه الدفعة =======
    $record = DailyClosure::create([
        'clinic_id'        => $clinicId,
        'employee_id'      => $request->employee_id,
        // نحفظ هنا المتبقى بعد هذه الدفعة (كما طلبت: 109 بعد خصم 1 من 110)
        'amount_required'  => $remainingAfter,
        // المبلغ المحصّل في هذه العملية فقط
        'amount_collected' => $request->amount_collected,
        'closing_date'     => $date,
    ]);

    // ======= تحديث أو إنشاء سجل الـ employee_wallet كما كنا نعمل =======
    if ($todayWallet) {
        // حدث expected إذا كان فيه زيادة، اجمع received فقط
        $todayWallet->expected_amount = $expectedToUse;
        $todayWallet->received_amount += (float) $request->amount_collected;

        $rawClosing = $todayWallet->opening_balance + ($todayWallet->expected_amount - $todayWallet->received_amount);
        $todayWallet->closing_balance = $rawClosing > 0 ? $rawClosing : 0;
        $todayWallet->save();

        $wallet = $todayWallet;
    } else {
        // إنشاء سجل جديد لأول مرة اليوم
        $lastWallet = EmployeeWallet::where('employee_id', $request->employee_id)
            ->where('clinic_id', $clinicId)
            ->latest('id')
            ->first();

        $opening = $lastWallet?->closing_balance ?? 0;
        $expected = $expectedToUse;
        $received = (float) $request->amount_collected;
        $closingBalance = $opening + ($expected - $received);
        if ($closingBalance < 0) {
            $closingBalance = 0;
        }

        $wallet = EmployeeWallet::create([
            'employee_id'      => $request->employee_id,
            'clinic_id'        => $clinicId,
            'closing_date'     => $date,
            'opening_balance'  => $opening,
            'expected_amount'  => $expected,
            'received_amount'  => $received,
            'closing_balance'  => $closingBalance,
        ]);
    }

    // حدث الإيفنت كما عندك
    try {
        event(new ProductExpired(
            'employee',
            $request->employee_id,
            'wallet_updated',
            ['balance' => $wallet->closing_balance],
            'wallet'
        ));
    } catch (\Throwable $e) {
        Log::error('Pusher event failed: ' . $e->getMessage());
    }

    return response()->json([
        'status' => true,
        'message' => 'Daily closing and employee wallet record saved successfully.',
        'data' => $wallet
    ]);
}




    
    
 public function getEmployeeDailyCollection(Request $request)
{
    $validator = Validator::make($request->all(), [
        'employee_id' => 'required|exists:employees,id',
        'date' => 'nullable|date',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $employeeId = $request->employee_id;
    $clinicId = Auth::user()->clinic_id;

    // Use provided date or fallback to today
    $date = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();

    // 🟢 هنا هنجيب الـ closing_balance من جدول employee_wallets
    $wallet = EmployeeWallet::where('employee_id', $employeeId)
        ->where('clinic_id', $clinicId)
        ->whereDate('closing_date', $date)
        ->first();

    if ($wallet) {
        $totalCollected = $wallet->closing_balance;
    } else {
        // 🔄 لو مفيش closing balance لسه، نجيب من patient_payments
        $totalCollected = PatientPayment::where('reciever_id', $employeeId)
            ->where('clinic_id', $clinicId)
            ->whereDate('created_at', $date)
            ->sum('paid_amount');
    }

    return response()->json([
        'status' => true,
        'employee_id' => $employeeId,
        'date' => $date->toDateString(),
        'total_collected' => (float) $totalCollected,
    ]);
}


}
