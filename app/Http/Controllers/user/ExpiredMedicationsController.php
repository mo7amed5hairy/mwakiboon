<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\MainStore;
use App\Models\user\SubStoreStock;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class ExpiredMedicationsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        // منتهية الصلاحية في المخزن الرئيسي للعيادة الحالية فقط
        $mainExpired = MainStore::with('category')
            ->where('clinic_id', $clinicId)
            ->whereDate('expiration_date', '<', now())
            ->where('quantity', '>', 0)
            ->get()
            ->map(function ($item) {
                return [
                    'product_name' => $item->product_name,
                    'expired_quantity' => $item->quantity,
                    'expiration_date' => Carbon::parse($item->expiration_date)->format('Y-m-d'),
                    'store_type' => 'مخزن رئيسي',
                    'store_name' => 'المخزن الرئيسي' . '(' . $item->category->category_name . ')',
                ];
            })->toArray();

        // منتهية الصلاحية في المخازن الفرعية للعيادة الحالية فقط
        $subExpired = SubStoreStock::with(['mainStore', 'subStore.category'])
            ->whereDate('expiration_date', '<', now())
            ->where('quantity', '>', 0)
            ->whereHas('subStore', function ($query) use ($clinicId) {
                $query->where('clinic_id', $clinicId);
            })
            ->get()
            ->map(function ($stock) {
                return [
                    'product_name' => $stock->mainStore->product_name ?? 'غير معروف',
                    'expired_quantity' => $stock->quantity,
                    'expiration_date' => Carbon::parse($stock->expiration_date)->format('Y-m-d'),
                    'store_type' => 'مخزن فرعي',
                    'store_name' => $stock->subStore->store_name . ' ' . '(' . $stock->subStore->category->category_name . ')' ?? 'غير معروف',
                ];
            })->toArray();

        // دمج النتيجتين
        $expired = array_merge($mainExpired, $subExpired);

        return response()->json($expired);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
