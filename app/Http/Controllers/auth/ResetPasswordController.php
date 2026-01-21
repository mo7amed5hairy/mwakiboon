<?php

namespace App\Http\Controllers\auth;


use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;


class ResetPasswordController extends Controller
{
 
    public function changePassword(Request $request)
    {
        try {
            $authHeader = $request->header('Authorization');

            if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Authorization token not provided or invalid format',
                ], 401);
            }

            $tokenString = str_replace('Bearer ', '', $authHeader);
            $token = PersonalAccessToken::findToken($tokenString);

            if (!$token) {
                return response()->json([
                    'status' => false,
                    'message' => 'Token not found or invalid',
                ], 401);
            }

            $user = $token->tokenable;

            // ✅ Validate input
            $request->validate([
                'old_password' => 'required|string',
                'new_password' => 'required|string|min:6|confirmed', // requires new_password_confirmation field
            ]);

            // ✅ Check old password
            if (!Hash::check($request->old_password, $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Old password is incorrect',
                ], 400);
            }

            // ✅ Update password
            $user->password = Hash::make($request->new_password);
            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'Password updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    

}
