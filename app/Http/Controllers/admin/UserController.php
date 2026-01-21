<?php

namespace App\Http\Controllers\admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     
     
        public function create()
    {
        return view('admin.users.index');
    }

   public function usersByClinic($clinicId)
{
    // رجع المستخدمين التابعين للعيادة
    $users = User::where('clinic_id', $clinicId)->paginate(6);

    return view('admin.users.users_of_clinic', compact('users', 'clinicId'));
}

 public function fetchAllUsers()
    {
        try {
            return User::paginate(6);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Failed to fetch users.',
                'status' => false,
                'error' => $e->getMessage(),
            ], 400));
        }
    }

 public function index()
    {
        try {
            return User::all();
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'Failed to fetch users.',
                'status' => false,
                'error' => $e->getMessage(),
            ], 400));
        }
    }

    public function show($id)
    {
        try {
            $user = User::findOrFail($id);
            return $user;
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'User not found.',
                'status' => false,
                'error' => $e->getMessage(),
            ], 404));
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
            'is_admin' => ['sometimes', 'nullable', Rule::in(['0', '1'])],
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Validation failed',
                'status' => false,
                'errors' => $validator->errors(),
            ], 422));
        }

        $data = $validator->validated();

        // لو القيمة موجودة وغير فارغة حدثها، لو فاضية او مش موجودة احتفظ بالقيمة القديمة
        foreach (['name', 'email', 'is_admin'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $user->$field = $data[$field];
            }
        }

        // كلمة السر خاصة: لو موجودة وغير فارغة هنعمل هاش
        if (isset($data['password']) && $data['password'] !== '') {
            $user->password = Hash::make($data['password']);
        }

        try {
            $user->save();
            return response()->json(['message' => 'User updated successfully']);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'error' => 'Failed to update user.',
                'message' => $e->getMessage(),
                'status' => false
            ], 400));
        }
    }

     public function destroy(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string',
        ]);
    
        $admin = Auth::user(); // المستخدم الحالي (الأدمن)
    
        // التحقق من الباسورد الحالي
        if (!Hash::check($request->password, $admin->password)) {
            return response()->json([
                'status' => false,
                'error' => 'كلمة المرور غير صحيحة'
            ], 403); // 403 Forbidden
        }
    
        $user = User::findOrFail($id);
    
        try {
            $user->delete();
            return response()->json([
                'message' => 'تم حذف المستخدم بنجاح',
                'status' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'فشل في حذف المستخدم',
                'message' => $e->getMessage(),
                'status' => false
            ], 400);
        }
}

}
