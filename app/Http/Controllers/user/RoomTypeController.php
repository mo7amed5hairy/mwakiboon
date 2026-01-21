<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\RoomType;
use App\Http\Controllers\Controller;
use App\Http\Resources\user\RoomTypeResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class RoomTypeController extends Controller
{
    public function index()
    {
        $types = RoomType::all();
        return response()->json([
            'status' => true,
            'data' => RoomTypeResource::collection($types)
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'room_type' => 'required|string|max:255',
        ]);

        if (RoomType::where('room_type', $request->room_type)->exists()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'هذا النوع موجود بالفعل.',
            ], 422));
        }

        $type = RoomType::create([
            'room_type' => $request->room_type,
        ]);

        return response()->json([
            'status' => true,
            'data' => new RoomTypeResource($type),
            'message' => 'تم الحفظ بنجاح',
        ], 201);
    }

    public function show($id)
    {
        $type = RoomType::find($id);

        if (!$type) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'النوع غير موجود',
            ], 404));
        }

        return response()->json([
            'status' => true,
            'data' => new RoomTypeResource($type),
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'room_type' => 'required|string|max:255',
        ]);

        $type = RoomType::find($id);

        if (!$type) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'النوع غير موجود',
            ], 404));
        }

        if (RoomType::where('room_type', $request->room_type)->where('id', '!=', $id)->exists()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'يوجد نوع بنفس الاسم مسبقًا.',
            ], 422));
        }

        $type->update([
            'room_type' => $request->room_type,
        ]);

        return response()->json([
            'status' => true,
            'data' => new RoomTypeResource($type),
            'message' => 'تم التحديث بنجاح',
        ]);
    }

    public function destroy($id)
    {
        $type = RoomType::find($id);

        if (!$type) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'النوع غير موجود',
            ], 404));
        }

        $type->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم الحذف بنجاح',
        ]);
    }
}