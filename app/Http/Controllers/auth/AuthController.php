<?php

namespace App\Http\Controllers\auth;

use App\Models\User;
use App\Models\admin\Employee;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use App\Models\user\EmployeeWallet;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{



    public function showAdminLoginForm()
{
    // عرض صفحة تسجيل الدخول
    return view('admin.login');
}





public function adminLogin(Request $request)
{
    // التحقق من البيانات المدخلة
    $credentials = $request->validate([
        'username' => 'required|string',
        'password' => 'required|string|min:3',
    ]);

    // محاولة تسجيل الدخول باستخدام العمود name
    if (Auth::attempt(['name' => $credentials['username'], 'password' => $credentials['password']])) {
        $request->session()->regenerate(); // حماية ضد session fixation
        return redirect()->route('admin.dashboard'); // غيّريها لمسار لوحة التحكم
    }

    // في حالة فشل تسجيل الدخول
    return back()->withErrors([
        'username' => 'Invalid username or password.',
    ])->onlyInput('username');
}



    public function login(Request $request)
    {
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:3',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // Find the user (could be admin or regular user) by email
        $user = User::with('clinic')
            ->where('email', $request->email)
            ->whereNull('deleted_at') // 🔒 استبعاد المعمول لهم Soft Delete
            ->first();
        
        if (!$user) {
            return response()->json([
                'message' => 'هذا المستخدم غير موجود',
                'status' => false
            ], 401);
        }
        
        // تحقق من أن الموظف المرتبط لسه موجود (مش معمول له delete)
        $employeeExists = Employee::where('id', $user->employee_id)->exists();
        
        $employee = Employee::find($user->employee_id);

        
        if (!$employeeExists) {
            return response()->json([
                'message' => 'هذا المستخدم غير موجود',
                'status' => false
            ], 401);
        }

        // Check if user exists and the password matches
            if (!Hash::check($request->password, $user->password)) {
                return response()->json([
                    'message' => 'Invalid email or password',
                    'status' => false
                ], 401);
            }



        // Generate a token for the user (admin or regular user)
        $token = $user->createToken('UserToken')->plainTextToken;

        // Return a response with the user data and token
            return response()->json([
                'message' => 'Login successful',
                'status' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'employee_id' => $user->employee_id,
                    'is_active' => $employee->is_active,
                    'clinic_id' => $user->clinic_id,
                    'clinic_name' => $user->clinic->clinic_name ?? null,
                    'clinic_logo' => $user->clinic->logo ?? null,
                    'currency' => $user->clinic->currency_id ? DB::table('currencies')
                        ->select('id', 'currency_name', 'currency_symbol')
                        ->where('id', $user->clinic->currency_id)
                        ->first() : null,
                ],
                'token' => $token,
            ], 200);

        }
    




    public function validateToken(Request $request)
    {
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'status' => false,
                'message' => 'Authorization token not provided or invalid format',
            ], 401);
        }

        $tokenString = str_replace('Bearer ', '', $authHeader);

        // Get the token from DB
        $token = PersonalAccessToken::findToken($tokenString);

        if (!$token) {
            return response()->json([
                'status' => false,
                'message' => 'Token not found or invalid',
            ], 401);
        }

        $user = $token->tokenable;

        // Optional: check if token is expired (if you're managing expiration manually)
        // Sanctum doesn't expire tokens by default unless you manually add logic

        return response()->json([
            'status' => true,
            'message' => 'Token is valid',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $token->created_at,
                'expires_at' => $token->created_at->addWeeks(4)->toDateTimeString(), // Adjust duration if needed
            ]
        ]);
    }
    
    
    
    

    
    public function getClosingBalance(Request $request)
{
    // الأول نحاول من الـ Authorization header
    $authHeader = $request->header('Authorization');

    if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
        $tokenString = str_replace('Bearer ', '', $authHeader);
    } else {
        // لو مش موجود في الهيدر، نحاول من البودي
        $tokenString = $request->input('token');
    }

    if (!$tokenString) {
        return response()->json([
            'status' => false,
            'message' => 'Authorization token not provided',
        ], 401);
    }

    $token = PersonalAccessToken::findToken($tokenString);

    if (!$token) {
        return response()->json([
            'status' => false,
            'message' => 'Token not found or invalid',
        ], 401);
    }

    $user = $token->tokenable;

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'User not found for this token',
        ], 404);
    }

    // هات الرصيد الختامي
    $closingBalance = 0;
    if ($user->employee_id) {
        $wallet = EmployeeWallet::where('employee_id', $user->employee_id)
            ->orderByDesc('id')
            ->first();

        if ($wallet) {
            $closingBalance = (float) $wallet->closing_balance;
        }
    }

    return response()->json([
        'status' => true,
        'message' => 'Token is valid',
        'data' => [
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $token->created_at,
            'expires_at' => $token->created_at->addWeeks(4)->toDateTimeString(),
            'closing_balance' => $closingBalance,
        ]
    ]);
}





    /**
     * Register a new admin.
     */
    public function register(Request $request)
    {
        // Validate request data
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin',
            'facility_id' => 'required|exists:facilities,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $validator->errors(),
            ], 422));
        }

        // Create the user
        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'facility_id' => $request->facility_id,
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'status' => true,
            'data' => $user,
        ], 201);
    }
    
        public function adminLogout(Request $request)
{
    Auth::logout(); // تسجيل خروج المستخدم
    $request->session()->invalidate(); // إلغاء الجلسة
    $request->session()->regenerateToken(); // إعادة إنشاء CSRF Token

    return redirect()->route('login'); // رجوع لصفحة تسجيل الدخول
}




    
}





