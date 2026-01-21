<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;


class FoodController extends Controller
{
public function index(Request $request)
{
    $query = $request->query('query');

    $json = file_get_contents(public_path('data/foods_data.json'));
    $allData = json_decode($json, true); // هيكون object من الكاتيجوريز

    if ($query) {
        // ابحث عن الكاتيجوري اللي بتساوي الـ query (case insensitive)
        $matchedCategory = collect($allData)
            ->filter(function ($items, $category) use ($query) {
                return mb_strtolower($category) === mb_strtolower($query);
            })
            ->first(); // هيرجع أول نتيجة

        $data = $matchedCategory ?? []; // لو مفيش، رجع مصفوفة فاضية
    } else {
        // رجع كل الداتا
        $data = $allData;
    }

    return response()->json([
        'status' => true,
        'data' => $data
    ]);
}



    public function food_categories()
    {
        $path = public_path('data/foods_data.json');

        if (!file_exists($path)) {
            return response()->json([
                'status' => false,
                'message' => 'File not found.',
            ], 404);
        }

        $json = file_get_contents($path);
        $decoded = json_decode($json, true);

        // تحقّق إن فعلاً JSON تم فكّه
        if (!is_array($decoded)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid JSON structure.',
            ]);
        }

        $categories = array_keys($decoded);

        return response()->json([
            'status' => true,
            'categories' => $categories,
        ]);
    }
}
