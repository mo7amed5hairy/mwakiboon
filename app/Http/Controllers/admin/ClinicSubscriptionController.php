<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use App\Models\admin\ClinicSubscription;
use App\Models\admin\Clinic;
use Illuminate\Support\Facades\Validator;



class ClinicSubscriptionController extends Controller
{

    // index: list subscriptions for current user's clinic
  
    public function index(Request $request)
    {
        if ($request->ajax()) {
            try {
                $query = ClinicSubscription::with('clinic:id,clinic_name');
    
                // فلترة بالعيادة
                if ($request->filled('clinic_id')) {
                    $query->where('clinic_id', $request->clinic_id);
                }
    
                // فلترة بنوع الاشتراك
                if ($request->filled('type')) {
                    $query->where('type', $request->type);
                }
    
                // باجينيشن
                $subscriptions = $query->orderByDesc('id')->paginate(6); // 6 في الصفحة
    
                return response()->json([
                    'status' => true,
                    'data' => $subscriptions->items(),
                    'pagination' => [
                        'current_page' => $subscriptions->currentPage(),
                        'last_page' => $subscriptions->lastPage(),
                        'next_page_url' => $subscriptions->nextPageUrl(),
                        'prev_page_url' => $subscriptions->previousPageUrl(),
                        'total' => $subscriptions->total(),
                    ],
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء تحميل البيانات',
                    'error' => $e->getMessage()
                ], 500);
            }
        }

    // أول تحميل للصفحة
    $clinics = Clinic::select('id', 'clinic_name')->get();
    return view('admin.clinic_subscriptions.index', compact('clinics'));
}




    public function store(Request $request)
    {
        $rules = [
            'clinic_id' => 'required|exists:clinics,id',
            'subscription_start_date' => 'required|date',
            'subscription_end_date' => 'nullable|date|after_or_equal:subscription_start_date',
            'subscription_amount' => 'required|numeric|min:0',
            'type' => 'required|in:annual,lifetime',
            'contract_image' => 'required|image|max:5120', // 5MB max
        ];
    
        if ($request->input('type') === 'lifetime') {
            $rules['maintenance_fee'] = 'required|numeric|min:0';
        } else {
            $rules['server_fee'] = 'required|numeric|min:0';
            $rules['maintenance_fee'] = 'required|numeric|min:0';
        }
    
        $validator = Validator::make($request->all(), $rules);
    
        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }
    
        try {
            $path = $request->file('contract_image')->store('clinic_subscriptions', 'public');
    
            $data = $validator->validated();
            $data['contract_image'] = $path;
    
            $subscription = ClinicSubscription::create($data);
    
            if ($request->ajax()) {
                return response()->json(['status' => true, 'message' => 'تم حفظ الاشتراك بنجاح', 'data' => $subscription]);
            }
    
            return redirect()->route('admin.clinic_subscriptions.index')->with('success', 'تم حفظ الاشتراك بنجاح');
        } catch (QueryException $e) {
            $msg = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
        } catch (\Exception $e) {
            $msg = 'حدث خطأ غير متوقع: ' . $e->getMessage();
        }
    
        if ($request->ajax()) {
            return response()->json(['status' => false, 'message' => $msg], 500);
        }
        return redirect()->back()->with('error', $msg);
    }


            public function show($id)
            {
                try {
                    $subscription = ClinicSubscription::with('clinic')->findOrFail($id);
            
                    return response()->json([
                        'status' => true,
                        'data' => $subscription,
                    ]);
                } catch (\Exception $e) {
                    return response()->json([
                        'status' => false,
                        'message' => 'حدث خطأ أثناء جلب بيانات الاشتراك.',
                        'error' => $e->getMessage(),
                    ], 500);
                }
            }


        public function edit($id)
        {
            try {

                $subscription = ClinicSubscription::findOrFail($id);
        
                return response()->json([
                    'status' => true,
                    'data' => $subscription,
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء جلب بيانات الاشتراك.',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

           public function update(Request $request, $id)
        {
            try {
                $subscription = ClinicSubscription::findOrFail($id);
        
                $rules = [
                    'clinic_id' => 'required|exists:clinics,id',
                    'subscription_amount' => 'required|numeric|min:0',
                    'maintenance_fee' => 'nullable|numeric|min:0',
                    'server_fee' => 'nullable|numeric|min:0',
                    'subscription_end_date' => 'nullable|date',
                    'type' => 'required|in:annual,lifetime',
                ];
        
                $validator = Validator::make($request->all(), $rules);
                if ($validator->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validator->errors(),
                    ], 422);
                }
        
                $subscription->update($validator->validated());
        
                return response()->json([
                    'status' => true,
                    'message' => 'تم تعديل الاشتراك بنجاح',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء تحديث الاشتراك.',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

            public function destroy($id)
        {
            try {
                $subscription = ClinicSubscription::findOrFail($id);
        
                if ($subscription->contract_image && Storage::disk('public')->exists($subscription->contract_image)) {
                    Storage::disk('public')->delete($subscription->contract_image);
                }
        
                $subscription->delete();
        
                return response()->json([
                    'status' => true,
                    'message' => 'تم حذف الاشتراك بنجاح.',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء حذف الاشتراك.',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }


}
