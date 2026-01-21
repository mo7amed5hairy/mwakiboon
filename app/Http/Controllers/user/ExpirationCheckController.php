<?php

namespace App\Http\Controllers\user;

use App\Models\User;
use Illuminate\Http\Request;
use App\Events\ProductExpired;
use App\Models\user\MainStore;
use Illuminate\Support\Carbon;
use App\Models\user\SubStoreStock;
use App\Http\Controllers\Controller;

use App\Models\user\ExpirationNotification;
use App\Notifications\ExpiredProductNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Http\Exceptions\HttpResponseException;

class ExpirationCheckController extends Controller
{


    public function checkExpiredProducts()
    {
        $today = Carbon::today();

        // check main store
        $mainExpired = MainStore::whereDate('expiration_date', '<=', $today)->get();


        foreach ($mainExpired as $product) {
            $notification = ExpirationNotification::firstOrCreate([
                'clinic_id' => $product->clinic_id,
                'product_code' => $product->product_code,
                'expiration_date' => $product->expiration_date,
                'store_type' => 'main',
            ]);

            $users = User::where('clinic_id', $product->clinic_id)->get();
            broadcast(new ProductExpired($notification));

            foreach ($users as $user) {
                $user->notify(new ExpiredProductNotification($notification));
            }
        }

        // check sub store
        $subExpired = SubStoreStock::whereDate('expiration_date', '<=', $today)->get();

        foreach ($subExpired as $product) {
            $notification = ExpirationNotification::firstOrCreate([
                'clinic_id' => $product->clinic_id,
                'product_code' => $product->product_code,
                'expiration_date' => $product->expiration_date,
                'store_type' => 'sub',
            ]);

            broadcast(new ProductExpired($notification));
            $users = User::where('clinic_id', $product->clinic_id)->get();

            foreach ($users as $user) {
                $user->notify(new ExpiredProductNotification($notification));
            }
        }

        return response()->json(['message' => 'Checked and broadcasted expired products.']);
    }



    public function markAsRead(Request $request)
    {
        $now = now();

        if ($request->has('ids') && is_array($request->ids)) {
            $ids = $request->ids;

            // نجيب الـ IDs الموجودة في الجدولين
            $validExpNotifIds = ExpirationNotification::whereIn('id', $ids)->pluck('id')->toArray();
            $validNotifIds = DatabaseNotification::whereIn('id', $ids)->pluck('id')->toArray();

            // ندمجهم ونجيب الغير موجودة
            $validIds = array_merge($validExpNotifIds, $validNotifIds);
            $invalidIds = array_diff($ids, $validIds);

            // نحدث فقط الـ valid
            if (!empty($validExpNotifIds)) {
                ExpirationNotification::whereIn('id', $validExpNotifIds)->update(['read_at' => $now]);
            }

            if (!empty($validNotifIds)) {
                DatabaseNotification::whereIn('id', $validNotifIds)->update(['read_at' => $now]);
            }

            return response()->json([
                'status' => empty($invalidIds),
                'message' => empty($invalidIds)
                    ? 'All notifications marked as read.'
                    : 'Some notifications were marked as read. Some IDs were invalid.',
                'updated_ids' => $validIds,
                'invalid_ids' => array_values($invalidIds),
            ], empty($invalidIds) ? 200 : 206); // 206 = Partial Content
        }

        // لو مبعتش IDs نحدث الكل
        ExpirationNotification::whereNull('read_at')->update(['read_at' => $now]);
        DatabaseNotification::whereNull('read_at')->update(['read_at' => $now]);

        return response()->json([
            'status' => true,
            'message' => 'Marked all notifications as read.',
        ], 200);
    }
}
