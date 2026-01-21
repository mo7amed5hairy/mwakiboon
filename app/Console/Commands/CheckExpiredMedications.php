<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Models\User;
use App\Events\ProductExpired;
use App\Models\user\MainStore;
use Illuminate\Console\Command;
use App\Models\user\SubStoreStock;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Log;
use App\Models\user\ExpirationNotification;
use App\Notifications\ExpiredProductNotification;
use Illuminate\Support\Facades\DB;

class CheckExpiredMedications extends Command
{
    protected $signature = 'expired:check';
    protected $description = 'Check for expired medications, log them, and notify users';

    // public function handle()
    // {
    //     $today = Carbon::today();

    //     // ======================
    //     // المخزن الرئيسي
    //     // ======================
    //     $mainExpired = MainStore::with('category')
    //         ->whereDate('expiration_date', '<=', $today)
    //         ->where('quantity', '>', 0)
    //         ->get();

    //     $mainLog = [];

    //     foreach ($mainExpired as $item) {
    //         $notification = ExpirationNotification::firstOrCreate([
    //             'clinic_id' => $item->clinic_id,
    //             'product_code' => $item->product_code,
    //             'expiration_date' => $item->expiration_date,
    //             'store_type' => 'main',
    //         ]);

    //         // ✅ إرسال البث باستخدام نفس ProductExpired

    //         try {
    //             event(new ProductExpired($notification));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
    //         }

    //         // إشعار المستخدمين
    //         $users = User::where('clinic_id', $item->clinic_id)->get();
    //         foreach ($users as $user) {
    //             $user->notify(new ExpiredProductNotification($notification));
    //         }

    //         $mainLog[] = [
    //             'product_name' => $item->product_name,
    //             'expired_quantity' => $item->quantity,
    //             'expiration_date' => Carbon::parse($item->expiration_date)->format('Y-m-d'),
    //             'store_type' => 'مخزن رئيسي',
    //             'store_name' => 'المخزن الرئيسي (' . ($item->category->category_name ?? 'غير معروف') . ')',
    //         ];
    //     }

    //     // ======================
    //     // المخزن الفرعي
    //     // ======================
    //     $subExpired = SubStoreStock::with('mainStore', 'subStore.category')
    //         ->whereDate('expiration_date', '<=', $today)
    //         ->where('quantity', '>', 0)
    //         ->get();

    //     $subLog = [];

    //     foreach ($subExpired as $stock) {
    //         $notification = ExpirationNotification::firstOrCreate([
    //             'clinic_id' => $stock->clinic_id,
    //             'product_code' => $stock->product_code,
    //             'expiration_date' => $stock->expiration_date,
    //             'store_type' => 'sub',
    //         ]);


    //         try {
    //             event(new ProductExpired($notification));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
    //         }


    //         $users = User::where('clinic_id', $stock->clinic_id)->get();
    //         foreach ($users as $user) {
    //             $user->notify(new ExpiredProductNotification($notification));
    //         }

    //         $subLog[] = [
    //             'product_name' => $stock->mainStore->product_name ?? 'غير معروف',
    //             'expired_quantity' => $stock->quantity,
    //             'expiration_date' => Carbon::parse($stock->expiration_date)->format('Y-m-d'),
    //             'store_type' => 'مخزن فرعي',
    //             'store_name' => $stock->subStore->store_name . ' (' . ($stock->subStore->category->category_name ?? 'غير معروف') . ')',
    //         ];
    //     }

    //     // دمج وتسجيل اللوج
    //     $expired = array_merge($mainLog, $subLog);
    //     Log::info('Expired Medications:', $expired);

    //     $this->info('Expired medications checked, logged, and notifications sent.');
    // }


    // public function handle()
    // {
    //     $today = Carbon::today();

    //     // ======================
    //     // المخزن الرئيسي
    //     // ======================
    //     $mainExpired = MainStore::with('category')
    //         ->whereDate('expiration_date', '<=', $today)
    //         ->where('quantity', '>', 0)
    //         ->get();

    //     $mainLog = [];

    //     foreach ($mainExpired as $item) {
    //         $storeName = 'المخزن الرئيسي (' . ($item->category->category_name ?? 'غير معروف') . ')';

    //         $notification = ExpirationNotification::firstOrCreate([
    //             'clinic_id' => $item->clinic_id,
    //             'product_code' => $item->product_code,
    //             'expiration_date' => $item->expiration_date,
    //             'store_type' => 'main',
    //         ]);

    //         // عدد الإشعارات الغير مقروءة للعيادة
    //         $count = ExpirationNotification::where('clinic_id', $item->clinic_id)
    //             ->whereNull('read_at')
    //             ->count();

    //         // إضافة store_name و count إلى الـ notification
    //         $notification->store_name = $storeName;
    //         $notification->count = $count;

    //         try {
    //             event(new ProductExpired($notification));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
    //         }

    //         $users = User::where('clinic_id', $item->clinic_id)->get();
    //         foreach ($users as $user) {
    //             $user->notify(new ExpiredProductNotification($notification));
    //         }

    //         $mainLog[] = [
    //             'product_name' => $item->product_name,
    //             'expired_quantity' => $item->quantity,
    //             'expiration_date' => Carbon::parse($item->expiration_date)->format('Y-m-d'),
    //             'store_type' => 'مخزن رئيسي',
    //             'store_name' => $storeName,
    //         ];
    //     }

    //     // ======================
    //     // المخزن الفرعي
    //     // ======================
    //     $subExpired = SubStoreStock::with('mainStore', 'subStore.category')
    //         ->whereDate('expiration_date', '<=', $today)
    //         ->where('quantity', '>', 0)
    //         ->get();

    //     $subLog = [];

    //     foreach ($subExpired as $stock) {
    //         $storeName = ($stock->subStore->store_name ?? 'غير معروف') . ' (' . ($stock->subStore->category->category_name ?? 'غير معروف') . ')';

    //         $notification = ExpirationNotification::firstOrCreate([
    //             'clinic_id' => $stock->clinic_id,
    //             'product_code' => $stock->product_code,
    //             'expiration_date' => $stock->expiration_date,
    //             'store_type' => 'sub',
    //         ]);

    //         $count = ExpirationNotification::where('clinic_id', $stock->clinic_id)
    //             ->whereNull('read_at')
    //             ->count();

    //         // إضافة store_name و count
    //         $notification->store_name = $storeName;
    //         $notification->count = $count;

    //         try {
    //             event(new ProductExpired($notification));
    //         } catch (\Throwable $e) {
    //             Log::error('Pusher event failed: ' . $e->getMessage());
    //         }

    //         $users = User::where('clinic_id', $stock->clinic_id)->get();
    //         foreach ($users as $user) {
    //             $user->notify(new ExpiredProductNotification($notification));
    //         }

    //         $subLog[] = [
    //             'product_name' => $stock->mainStore->product_name ?? 'غير معروف',
    //             'expired_quantity' => $stock->quantity,
    //             'expiration_date' => Carbon::parse($stock->expiration_date)->format('Y-m-d'),
    //             'store_type' => 'مخزن فرعي',
    //             'store_name' => $storeName,
    //         ];
    //     }

    //     // دمج وتسجيل اللوج
    //     $expired = array_merge($mainLog, $subLog);
    //     Log::info('Expired Medications:', $expired);

    //     $this->info('Expired medications checked, logged, and notifications sent.');
    // }



    public function handle()
    {
        $today = Carbon::today();
        $messages = [];

        // ======================
        // المخزن الرئيسي
        // ======================
        $mainExpired = MainStore::with('category')
            ->whereDate('expiration_date', '<=', $today)
            ->where('quantity', '>', 0)
            ->get();

        $mainLowStock = MainStore::with('category')
            ->whereColumn('quantity', '<=', 'min_stock')
            ->where('quantity', '>', 0)
            ->get();

        foreach ($mainExpired->merge($mainLowStock) as $item) {
            $isExpired = Carbon::parse($item->expiration_date)->lte($today);
            $storeName = 'المخزن الرئيسي (' . ($item->category->category_name ?? 'غير معروف') . ')';
            $type = $isExpired ? 'expired' : 'low_stock';

            $subject = $isExpired
                ? "انتهت صلاحية المنتج '{$item->product_name}'"
                : "المنتج '{$item->product_name}' قارب على النفاد";

            $description = $isExpired
                ? "انتهت صلاحية المنتج '{$item->product_name}' في المخزن '{$storeName}'. الكمية المتبقية: {$item->quantity}."
                : "المنتج '{$item->product_name}' في المخزن '{$storeName}' قارب على النفاد. الكمية المتبقية: {$item->quantity}.";

            $message = array_merge(
                ['clinic_id' => $item->clinic_id],
                NotificationHelper::make($type, $subject, $description)
            );

            $messages[] = $message;

            // سجل في جدول الإشعارات
            $notification = ExpirationNotification::firstOrCreate([
                'clinic_id' => $item->clinic_id,
                'product_code' => $item->product_code,
                'expiration_date' => $item->expiration_date,
                'store_type' => 'main',
            ]);
            $notification->store_name = $storeName;
            $notification->count = 1;

            // إشعار المستخدمين
            $users = User::where('clinic_id', $item->clinic_id)->get();
                  foreach ($users as $user) {
        // تحقق إذا الإشعار اتسجل قبل كده ولا لأ
        $exists = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('type', ExpiredProductNotification::class)
            ->whereNull('read_at') // ✅ الإضافة دي تمنع read notifications
            ->whereJsonContains('data->product_code', $item->product_code)
            ->whereJsonContains('data->type', $type)

            ->exists();
    
        if (! $exists) {
            $notification->type = $type;
           $user->notify(new ExpiredProductNotification($notification));
        }
    }
        }

        // ======================
        // المخزن الفرعي
        // ======================
        $subExpired = SubStoreStock::with('mainStore', 'subStore.category')
            ->whereDate('expiration_date', '<=', $today)
            ->where('quantity', '>', 0)
            ->get();

        $subLowStock = SubStoreStock::with('mainStore', 'subStore.category')
            ->where('quantity', '>', 0)
            ->get()
            ->filter(function ($stock) {
                return optional($stock->mainStore)->min_stock !== null
                    && $stock->quantity <= $stock->mainStore->min_stock;
            });

        foreach ($subExpired->merge($subLowStock) as $stock) {
            $isExpired = Carbon::parse($stock->expiration_date)->lte($today);
            $storeName = ($stock->subStore->store_name ?? 'غير معروف') . ' (' . ($stock->subStore->category->category_name ?? 'غير معروف') . ')';
            $productName = $stock->mainStore->product_name ?? 'غير معروف';
            $type = $isExpired ? 'expired' : 'low_stock';

            $subject = $isExpired
                ? "انتهت صلاحية المنتج '{$productName}'"
                : "المنتج '{$productName}' قارب على النفاد";

            $description = $isExpired
                ? "انتهت صلاحية المنتج '{$productName}' في المخزن '{$storeName}'. الكمية المتبقية: {$stock->quantity}."
                : "المنتج '{$productName}' في المخزن '{$storeName}' قارب على النفاد. الكمية المتبقية: {$stock->quantity}.";

            $message = array_merge(
                ['clinic_id' => $stock->clinic_id],
                NotificationHelper::make($type, $subject, $description)
            );

            $messages[] = $message;

            // سجل في جدول الإشعارات
            $notification = ExpirationNotification::firstOrCreate([
                'clinic_id' => $stock->clinic_id,
                'product_code' => $stock->product_code,
                'expiration_date' => $stock->expiration_date,
                'store_type' => 'sub',
            ]);
            $notification->store_name = $storeName;
            $notification->count = 1;

            // إشعار المستخدمين
            $users = User::where('clinic_id', $stock->clinic_id)->get();
          
                foreach ($users as $user) {
        // تحقق إذا الإشعار اتسجل قبل كده ولا لأ
        $exists = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('type', ExpiredProductNotification::class)
            ->whereNull('read_at') // ✅ الإضافة دي تمنع read notifications
            ->whereJsonContains('data->product_code', $stock->product_code)
            ->whereJsonContains('data->type', $type)

            ->exists();
    
        if (! $exists) {
           $notification->type = $type;
$user->notify(new ExpiredProductNotification($notification));
        }
    }

        }

        // ======================
        // إرسال الإشعارات المجمعة للبوش
        // ======================
        $grouped = collect($messages)->groupBy('clinic_id');

        foreach ($grouped as $clinicId => $clinicMessages) {
            $formattedItems = [];

            foreach ($clinicMessages as $msg) {
                unset($msg['clinic_id']);
                $formattedItems[] = $msg;
            }

            $payload = [
                'count' => count($formattedItems),
                'notifications' => $formattedItems
            ];

            // Log
            Log::info("📦 إشعارات المنتجات للعيادة {$clinicId}:", $payload);

            // Send to Pusher
            event(new ProductExpired('clinic', $clinicId, 'product', $payload, 'product.expired'));
        }

        $this->info('تم إرسال الإشعارات بنجاح.');
    }
}
