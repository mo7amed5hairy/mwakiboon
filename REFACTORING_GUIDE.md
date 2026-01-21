# 🚀 خطوات البدء مع النظام الجديد

## المرحلة 1: Core Package (تم إنجازها ✅)

تم إنشاء Core package في `app/Core/` يحتوي على:

### ✅ What's Included:
```
Core/
├── Contracts/
│   ├── RepositoryInterface.php      ← جميع العمليات الأساسية
│   └── ServiceInterface.php         ← واجهة الخدمات
├── Repositories/
│   └── BaseRepository.php           ← يرث منها جميع الـ Repos
├── Services/
│   └── BaseService.php              ← يرث منها جميع الـ Services
├── Traits/
│   ├── ApiResponse.php              ← success(), error(), etc
│   └── ImageUploadTrait.php         ← uploadImage(), deleteImage()
├── Exceptions/
│   └── BusinessException.php        ← Exception موحد
├── DTO/
│   └── BaseDTO.php                  ← Data Transfer Objects
└── Helpers/
```

## المرحلة 2: Employees Module (في الطريق 🔄)

### الملفات المطلوبة:
1. ✅ `Routes/api.php` - جميع الـ endpoints
2. ✅ `Language/ar + en` - الترجمات
3. ⏳ `Repositories/` - EmployeeRepository.php
4. ⏳ `Services/` - EmployeeService.php
5. ⏳ `Http/Controllers/` - جميع الـ Controllers
6. ⏳ `Http/Requests/` - Form Requests للـ Validation

---

## 📋 قائمة الـ APIs اللي نجمعها للموظفين:

### من `routes/api.php`:
```php
✅ Route::apiResource('employees', EmployeeController::class)
✅ Route::apiResource('employee-attachments', EmployeeAttachmentController::class)
✅ Route::get('get-doctors-by-clinic', [EmployeeController::class, 'doctorsByClinic'])
✅ Route::get('get-doctors-by-id', [EmployeeController::class, 'doctorsByID'])
✅ Route::get('get-employee-total-salary', [HrSalaryRecordController::class, 'getEmployeeTotalSalary'])
✅ Route::get('employee-daily-collection', [DailyClosingController::class, 'getEmployeeDailyCollection'])
✅ Route::apiResource('employee-daily-closing', DailyClosingController::class)
✅ Route::get('get-employees-not-doctors', [GetDataController::class, 'getemployeesnotdoctors'])
```

---

## 🏗️ الهيكل الموحد لأي موديول جديد:

```
Module/
├── Models/                  ← Eloquent Models
├── Repositories/            ← extends BaseRepository
├── Services/                ← extends BaseService
├── Http/
│   ├── Controllers/         ← extends Controller + use ApiResponse
│   └── Requests/            ← Form Requests
├── Traits/                  ← Module-specific traits
├── Resources/               ← API Resources (optional)
├── Language/
│   ├── ar/
│   │   ├── messages.php     ← الرسائل
│   │   └── validation.php   ← أخطاء الـ validation
│   └── en/
│       ├── messages.php
│       └── validation.php
├── Routes/
│   └── api.php              ← جميع الـ endpoints
└── README.md                ← توثيق الموديول
```

---

## 🔧 كيفية استخدام الـ Core Classes:

### 1️⃣ BaseRepository:
```php
class EmployeeRepository extends BaseRepository
{
    protected function setModel()
    {
        $this->model = new Employee();
    }
    
    // يرث: all(), find(), paginate(), create(), update(), delete()
}
```

### 2️⃣ BaseService:
```php
class EmployeeService extends BaseService
{
    protected function setRepository()
    {
        $this->repository = new EmployeeRepository();
    }
    
    // يرث: getAll(), getPaginated(), getById(), create(), update(), delete()
}
```

### 3️⃣ ApiResponse Trait:
```php
class EmployeeController extends Controller
{
    use ApiResponse;  // success(), error(), validationError()
    
    public function index()
    {
        $employees = $this->service->getAll();
        return $this->success($employees, 'Employees retrieved');
    }
}
```

### 4️⃣ ImageUploadTrait:
```php
class EmployeeController extends Controller
{
    use ImageUploadTrait;  // uploadImage(), deleteImage(), updateImage()
    
    public function store(Request $request)
    {
        if ($request->hasFile('image')) {
            $path = $this->uploadImage($request->file('image'), 'employees');
        }
    }
}
```

---

## 📝 Localization استخدام:

### في Controller:
```php
return $this->success($employee, trans('employees.messages.employee.created_successfully'));
```

### في Requests/Validation:
```php
protected function failedValidation(Validator $validator)
{
    throw new HttpResponseException(
        response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422)
    );
}
```

---

## 🎯 الخطوات التالية:

1. **إنشاء Repositories** للموظفين
2. **إنشاء Services** للموظفين
3. **إنشاء Controllers** موحدة
4. **إنشاء Form Requests** للـ validation
5. **دمج الـ Modules في `bootstrap/providers.php`**
6. **Push على branch `mwakibun-core`**

---

## 🚀 نصائح مهمة:

✅ لا تنسى `use ApiResponse;` في كل Controller  
✅ كل error يمر عبر `trans()` للترجمة  
✅ استخدم `$this->success()` و `$this->error()` دائماً  
✅ كل Repository يرث من BaseRepository  
✅ كل Service يرث من BaseService  

