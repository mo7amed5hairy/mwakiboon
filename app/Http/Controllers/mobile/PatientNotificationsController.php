<?php

namespace App\Http\Controllers\mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\admin\Employee;
use App\Models\user\Patient;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use DB;

class PatientNotificationsController extends Controller
{
    public function markNotificationAsRead(Request $request, string $id)
    {
        $patient = auth('patient')->user();

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح',
            ], 401);
        }

        $notification = $patient->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json([
                'status' => false,
                'message' => 'الإشعار غير موجود',
            ], 404);
        }

        // تحديث read_at فقط
        $notification->markAsRead();

        return response()->json([
            'status' => true,
            'message' => 'تم تحديد الإشعار كمقروء',
        ]);
    }
}
