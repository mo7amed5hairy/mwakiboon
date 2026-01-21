# 📚 Refactoring Documentation

## 🎯 الهدف
إعادة هيكلة المشروع بطريقة موحدة واحترافية باستخدام:
- **Repository Pattern** للبيانات
- **Service Pattern** للمنطق التجاري
- **Modularity** لسهولة الصيانة والتطوير
- **Localization** لدعم اللغات المتعددة
- **Standardized Responses** للـ APIs

---

## 📁 البنية الأساسية

### Core Package (`app/Core/`)

**الغرض:** كود مشترك قابل لإعادة الاستخدام في جميع الموديولات

```
Core/
├── Contracts/
│   ├── RepositoryInterface.php     (جميع العمليات الأساسية)
│   └── ServiceInterface.php        (واجهة الخدمات)
├── Repositories/
│   └── BaseRepository.php          (الفئة الأساسية للـ Repos)
├── Services/
│   └── BaseService.php             (الفئة الأساسية للـ Services)
├── Traits/
│   ├── ApiResponse.php             (الرد على الـ requests)
│   └── ImageUploadTrait.php        (رفع الصور)
├── Exceptions/
│   └── BusinessException.php       (استثناءات موحدة)
├── DTO/
│   └── BaseDTO.php                 (نقل البيانات)
├── Helpers/
│   └── ResponseHelper.php          (مساعدات الرد)
└── Providers/
    └── (Service providers if needed)
```

### Modules (`app/Modules/`)

**الغرض:** كل موديول يحتوي على كود خاص به بشكل منعزل

```
Modules/
└── Employees/          (مثال على موديول)
    ├── Models/
    │   ├── Employee.php
    │   ├── EmployeeAttachment.php
    │   └── ...
    ├── Repositories/
    │   ├── EmployeeRepository.php
    │   ├── EmployeeAttachmentRepository.php
    │   └── ...
    ├── Services/
    │   ├── EmployeeService.php
    │   ├── EmployeeAttachmentService.php
    │   └── ...
    ├── Http/
    │   ├── Controllers/
    │   │   ├── EmployeeController.php
    │   │   ├── EmployeeAttachmentController.php
    │   │   └── ...
    │   └── Requests/
    │       ├── StoreEmployeeRequest.php
    │       ├── UpdateEmployeeRequest.php
    │       └── ...
    ├── Traits/
    │   └── (Module-specific traits)
    ├── Language/
    │   ├── ar/
    │   │   ├── messages.php
    │   │   └── validation.php
    │   └── en/
    │       ├── messages.php
    │       └── validation.php
    ├── Routes/
    │   └── api.php
    └── README.md
```

---

## 🔧 كيفية استخدام الأنماط

### 1️⃣ Repository Pattern

**الهدف:** عزل منطق البيانات عن بقية التطبيق

#### BaseRepository يوفر:
```php
- all()              // جلب الكل
- find($id)          // جلب واحد
- paginate()         // جلب مع ترقيم
- create()           // إضافة
- update()           // تحديث
- delete()           // حذف
- softDelete()       // حذف ناعم
- restore()          // استعادة
- exists()           // التحقق من الوجود
- count()            // العد
```

#### مثال:
```php
// app/Modules/Employees/Repositories/EmployeeRepository.php
<?php

namespace App\Modules\Employees\Repositories;

use App\Core\Repositories\BaseRepository;
use App\Modules\Employees\Models\Employee;

class EmployeeRepository extends BaseRepository
{
    protected function setModel()
    {
        $this->model = new Employee();
    }

    // يمكنك إضافة methods خاصة للموديول
    public function getDoctors($clinicId)
    {
        return $this->model
            ->where('clinic_id', $clinicId)
            ->where('is_doctor', true)
            ->get();
    }
}
```

---

### 2️⃣ Service Pattern

**الهدف:** وضع المنطق التجاري وليس فقط عمليات البيانات

#### BaseService يوفر:
```php
- getAll()           // جلب الكل
- getPaginated()     // جلب مع ترقيم
- getById()          // جلب واحد
- create()           // إضافة
- update()           // تحديث
- delete()           // حذف
- softDelete()       // حذف ناعم
- getRepository()    // الوصول للـ repo
```

#### مثال:
```php
// app/Modules/Employees/Services/EmployeeService.php
<?php

namespace App\Modules\Employees\Services;

use App\Core\Services\BaseService;
use App\Modules\Employees\Repositories\EmployeeRepository;

class EmployeeService extends BaseService
{
    protected function setRepository()
    {
        $this->repository = new EmployeeRepository();
    }

    // إضافة منطق تجاري خاص بالموديول
    public function getDoctorsByClinic($clinicId)
    {
        return $this->repository->getDoctors($clinicId);
    }

    public function getEmployeeSalary($employeeId)
    {
        // منطق معقد هنا
        $employee = $this->repository->find($employeeId);
        // احسب الراتب والعلاوات والخصومات
        // return ...
    }
}
```

---

### 3️⃣ Controller Pattern

**الهدف:** طلب البيانات من Service وإرسال الرد

#### مثال:
```php
// app/Modules/Employees/Http/Controllers/EmployeeController.php
<?php

namespace App\Modules\Employees\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Traits\ApiResponse;
use App\Modules\Employees\Services\EmployeeService;
use App\Modules\Employees\Http\Requests\StoreEmployeeRequest;

class EmployeeController extends Controller
{
    use ApiResponse;

    protected $service;

    public function __construct(EmployeeService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $employees = $this->service->getAll();
        return $this->success(
            $employees,
            trans('employees.messages.employee.retrieved')
        );
    }

    public function store(StoreEmployeeRequest $request)
    {
        $employee = $this->service->create($request->validated());
        return $this->created(
            $employee,
            trans('employees.messages.employee.created_successfully')
        );
    }

    public function show($id)
    {
        $employee = $this->service->getById($id);
        
        if (!$employee) {
            return $this->notFound(
                trans('employees.messages.employee.not_found')
            );
        }

        return $this->success($employee);
    }

    public function update(UpdateEmployeeRequest $request, $id)
    {
        $employee = $this->service->update($id, $request->validated());
        return $this->updated(
            $employee,
            trans('employees.messages.employee.updated_successfully')
        );
    }

    public function destroy($id)
    {
        $this->service->softDelete($id);
        return $this->deleted(
            trans('employees.messages.employee.deleted_successfully')
        );
    }
}
```

---

### 4️⃣ Form Request Pattern

**الهدف:** التحقق من الـ input وتنظيفه

#### مثال:
```php
// app/Modules/Employees/Http/Requests/StoreEmployeeRequest.php
<?php

namespace App\Modules\Employees\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check() && auth()->user()->clinic_id;
    }

    public function rules()
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees',
            'phone' => 'required|numeric',
            'clinic_id' => 'required|exists:clinics,id',
            'is_doctor' => 'boolean',
        ];
    }

    public function messages()
    {
        return trans('employees.validation.employee');
    }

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
}
```

---

### 5️⃣ Localization Pattern

**الهدف:** ترجمة الرسائل والأخطاء

#### ملف: `app/Modules/Employees/Language/ar/messages.php`
```php
<?php

return [
    'employee' => [
        'not_found' => 'الموظف غير موجود',
        'created_successfully' => 'تم إنشاء الموظف بنجاح',
        'updated_successfully' => 'تم تحديث الموظف بنجاح',
        'deleted_successfully' => 'تم حذف الموظف بنجاح',
    ],
];
```

#### الاستخدام في Controller:
```php
return $this->success($employee, trans('employees.messages.employee.created_successfully'));
```

---

### 6️⃣ Traits Pattern

#### ApiResponse Trait:
```php
use App\Core\Traits\ApiResponse;

// methods متاحة:
$this->success($data, $message, $statusCode)
$this->error($message, $statusCode, $errors)
$this->notFound($message)
$this->unauthorized($message)
$this->forbidden($message)
$this->validationError($errors, $message)
$this->created($data, $message)
$this->updated($data, $message)
$this->deleted($message)
$this->successPaginated($paginated, $message, $statusCode)
```

#### ImageUploadTrait:
```php
use App\Core\Traits\ImageUploadTrait;

// methods متاحة:
$this->uploadImage($file, $directory, $disk)
$this->uploadMultipleImages($files, $directory, $disk)
$this->deleteImage($path, $disk)
$this->updateImage($newFile, $oldPath, $directory, $disk)
$this->getImageUrl($path, $disk)
```

---

## 🔄 مسار الطلب (Request Flow)

```
1. Route (Routes/api.php)
   ↓
2. Controller (Http/Controllers/)
   ↓ (استدعاء)
3. Service (Services/)
   ↓ (استدعاء)
4. Repository (Repositories/)
   ↓ (query)
5. Model (Models/)
   ↓ (database)
6. Result
   ↓ (return)
7. Repository → Service → Controller
   ↓
8. ApiResponse Trait (format response)
   ↓
9. JSON Response
```

---

## 📋 Checklist لإنشاء موديول جديد

```
☐ إنشاء مجلد الموديول في app/Modules/
☐ إنشاء Models
☐ إنشاء Repositories (يرث BaseRepository)
☐ إنشاء Services (يرث BaseService)
☐ إنشاء Controllers (يستخدم ApiResponse)
☐ إنشاء Form Requests
☐ إنشاء Language files (ar + en)
☐ إنشاء Routes/api.php
☐ تحديث composer.json autoload
☐ تشغيل: php artisan config:cache
☐ اختبار الـ APIs
```

---

## 🚀 الأوامر المفيدة

```bash
# تحديث الـ autoloader
composer dump-autoload

# مسح الـ cache
php artisan config:cache
php artisan cache:clear

# اختبار الـ routes
php artisan route:list | grep employees

# تشغيل الخادم
php artisan serve

# إنشاء migration جديدة
php artisan make:migration create_employees_table

# إنشاء model
php artisan make:model "Modules/Employees/Models/Employee"
```

---

## 📝 نصائح مهمة

✅ **دائماً استخدم `trans()` للرسائل**
```php
return $this->success($data, trans('module.messages.key'));
```

✅ **استخدم Form Requests للـ validation**
```php
public function store(StoreEmployeeRequest $request)
{
    // $request->validated() تحتوي على البيانات المتحقق منها فقط
}
```

✅ **استخدم Soft Delete للحذف الآمن**
```php
$this->service->softDelete($id);  // حذف آمن
```

✅ **رتب المنطق المعقد في Service**
```php
// ❌ لا تضع منطق معقد في Controller
// ✅ ضعه في Service
```

✅ **استخدم Repository للبيانات فقط**
```php
// Repository يتعامل مع Database فقط
// Service يتعامل مع المنطق التجاري
```

---

## 🔗 الموارد

- [Laravel Documentation](https://laravel.com/docs)
- [Repository Pattern](https://laravel.com/docs/eloquent)
- [Service Locator Pattern](https://laravel.com/docs/container)
- [Localization](https://laravel.com/docs/localization)

