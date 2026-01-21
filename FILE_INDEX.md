# 📋 File Index & Reference Guide

## 📂 هيكل الملفات الجديدة

### Core Package (`app/Core/`)

#### Contracts
```
app/Core/Contracts/
├── RepositoryInterface.php      ← جميع عمليات البيانات (8 methods)
└── ServiceInterface.php         ← واجهة الخدمات (7 methods)
```

**الاستخدام:**
```php
use App\Core\Contracts\RepositoryInterface;
class MyRepository implements RepositoryInterface { }
```

---

#### Repositories
```
app/Core/Repositories/
└── BaseRepository.php           ← الفئة الأساسية (11 methods)
```

**الوراثة:**
```php
class EmployeeRepository extends BaseRepository {
    protected function setModel() {
        $this->model = new Employee();
    }
}
```

**Methods المتوفرة:**
- `all()` - جلب الكل
- `find($id)` - جلب واحد
- `paginate($perPage, $columns, $relations, $filters)` - جلب مع ترقيم
- `findBy($field, $value)` - جلب برقم
- `create($data)` - إضافة
- `update($id, $data)` - تحديث
- `delete($id)` - حذف
- `softDelete($id)` - حذف ناعم
- `restore($id)` - استعادة
- `forceDelete($id)` - حذف نهائي
- `count($filters)` - عد
- `exists($field, $value)` - تحقق

---

#### Services
```
app/Core/Services/
└── BaseService.php             ← الفئة الأساسية (8 methods)
```

**الوراثة:**
```php
class EmployeeService extends BaseService {
    protected function setRepository() {
        $this->repository = new EmployeeRepository();
    }
}
```

**Methods المتوفرة:**
- `getAll()` - جلب الكل
- `getPaginated()` - جلب مع ترقيم
- `getById($id)` - جلب واحد
- `create($data)` - إضافة
- `update($id, $data)` - تحديث
- `delete($id)` - حذف
- `softDelete($id)` - حذف ناعم
- `getRepository()` - الوصول للـ repo

---

#### Traits
```
app/Core/Traits/
├── ApiResponse.php             ← الرد الموحد (11 methods)
└── ImageUploadTrait.php        ← رفع الصور (5 methods)
```

**ApiResponse Methods:**
```php
use App\Core\Traits\ApiResponse;

$this->success($data, $message, 200);                    // رد ناجح
$this->error($message, 400, $errors);                   // رد خطأ
$this->notFound($message);                              // 404
$this->unauthorized($message);                          // 401
$this->forbidden($message);                             // 403
$this->validationError($errors, $message);              // 422
$this->created($data, $message);                        // 201
$this->updated($data, $message);                        // 200
$this->deleted($message);                               // 200
$this->successPaginated($paginated, $message);          // مع ترقيم
```

**ImageUpload Methods:**
```php
use App\Core\Traits\ImageUploadTrait;

$this->uploadImage($file, 'folder');                    // رفع صورة
$this->uploadMultipleImages($files, 'folder');          // رفع عدة
$this->deleteImage($path);                              // حذف صورة
$this->updateImage($newFile, $oldPath, 'folder');       // تحديث صورة
$this->getImageUrl($path);                              // الرابط
```

---

#### Exceptions
```
app/Core/Exceptions/
└── BusinessException.php       ← استثناء موحد
```

**الاستخدام:**
```php
throw new BusinessException(
    message: 'Something went wrong',
    httpStatusCode: 400,
    errorData: ['field' => 'error']
);
```

---

#### DTO
```
app/Core/DTO/
└── BaseDTO.php                ← نقل البيانات
```

**الاستخدام:**
```php
class EmployeeDTO extends BaseDTO {
    public $id;
    public $name;
    public $email;
}

$dto = EmployeeDTO::fromArray($data);
$array = $dto->toArray();
$json = $dto->toJson();
```

---

#### Helpers
```
app/Core/Helpers/
└── ResponseHelper.php          ← مساعدات الرد (4 methods)
```

**Methods:**
```php
ResponseHelper::success($data, $message);               // رد ناجح
ResponseHelper::error($message, $errors);               // رد خطأ
ResponseHelper::paginated($items, $total, ...);         // مع ترقيم
ResponseHelper::validationError($errors, $message);     // validation
```

---

### Employees Module (`app/Modules/Employees/`)

#### Models
```
app/Modules/Employees/Models/
├── Employee.php                 ← Model الموظف (نموذج: .example)
├── EmployeeAttachment.php       ← نموذج المرفق
├── EmployeeMainPermission.php   ← نموذج الصلاحية الرئيسية
└── EmployeeSubPermission.php    ← نموذج الصلاحية الفرعية
```

---

#### Repositories
```
app/Modules/Employees/Repositories/
├── EmployeeRepository.php       ← Repository الموظف (نموذج: .example)
├── EmployeeAttachmentRepository.php
└── EmployeePermissionRepository.php
```

**Custom Methods في EmployeeRepository:**
```php
getDoctorsByClinic($clinicId)           // جلب أطباء العيادة
getNonDoctors($clinicId)                // جلب الموظفين غير الأطباء
getDoctorById($doctorId)                // جلب بيانات طبيب
getWithRelations($id)                   // جلب مع العلاقات
getByClinic($clinicId, $filters)        // جلب موظفي العيادة
```

---

#### Services
```
app/Modules/Employees/Services/
├── EmployeeService.php         ← Service الموظف (نموذج: .example)
├── EmployeeAttachmentService.php
├── EmployeePermissionService.php
└── EmployeeSalaryService.php
```

**Custom Methods في EmployeeService:**
```php
getDoctorsByClinic($clinicId)           // جلب أطباء العيادة
getNonDoctors($clinicId)                // جلب الموظفين غير الأطباء
getDoctorDetails($doctorId)             // تفاصيل الطبيب
getEmployeeSalary($employeeId)          // معلومات الراتب
getEmployeesByClinic($clinicId, $filters)
```

---

#### HTTP Layer
```
app/Modules/Employees/Http/
├── Controllers/
│   ├── EmployeeController.php           ← Controller الموظف (نموذج: .example)
│   ├── EmployeeAttachmentController.php
│   ├── EmployeePermissionController.php
│   └── EmployeeSalaryController.php
│
└── Requests/
    ├── StoreEmployeeRequest.php         ← Form Request (نموذج: .example)
    ├── UpdateEmployeeRequest.php
    └── EmployeeAttachmentRequest.php
```

**EmployeeController Methods:**
```php
index()                                 // GET /employees
store(StoreEmployeeRequest)             // POST /employees
show($id)                               // GET /employees/{id}
update(UpdateEmployeeRequest, $id)      // PUT /employees/{id}
destroy($id)                            // DELETE /employees/{id}
getDoctorsByClinic($clinicId)          // GET /employees/doctors-by-clinic/{id}
getDoctorById($doctorId)                // GET /employees/doctor/{id}
getNonDoctors()                         // GET /employees/non-doctors/list
```

---

#### Localization
```
app/Modules/Employees/Language/
├── ar/
│   ├── messages.php                   ✅ الرسائل بالعربية
│   └── validation.php                 ✅ أخطاء الـ validation بالعربية
│
└── en/
    ├── messages.php                   ✅ الرسائل بالإنجليزية
    └── validation.php                 ✅ أخطاء الـ validation بالإنجليزية
```

**الاستخدام:**
```php
trans('employees.messages.employee.created_successfully')
trans('employees.validation.employee.email.required')
```

---

#### Routes
```
app/Modules/Employees/Routes/
└── api.php                            ✅ جميع الـ endpoints (19 route)
```

**الـ Endpoints:**
```
Employees CRUD:
  GET    /api/employees
  POST   /api/employees
  GET    /api/employees/{id}
  PUT    /api/employees/{id}
  DELETE /api/employees/{id}

Doctors:
  GET    /api/employees/doctors-by-clinic/{clinicId}
  GET    /api/employees/doctor/{doctorId}
  GET    /api/employees/non-doctors/list

Permissions Main:
  POST   /api/employee-permissions/main
  DELETE /api/employee-permissions/main/{permissionId}
  GET    /api/employee-permissions/main/{employeeId}

Permissions Sub:
  POST   /api/employee-permissions/sub
  DELETE /api/employee-permissions/sub/{permissionId}
  GET    /api/employee-permissions/sub/{employeeId}

Attachments:
  GET    /api/employee-attachments
  POST   /api/employee-attachments
  DELETE /api/employee-attachments/{id}

Salary:
  GET    /api/employee-salary/{employeeId}
  GET    /api/employee-salary-history/{employeeId}
  GET    /api/employee-daily-collection/{employeeId}
```

---

#### Documentation
```
app/Modules/Employees/
└── README.md                         ✅ توثيق الموديول
```

---

### Root Documentation Files

```
GETTING_STARTED.md                    ✅ دليل البدء السريع
ARCHITECTURE.md                       ✅ شرح مفصل للـ Architecture
REFACTORING_GUIDE.md                  ✅ خطوات عملية
GIT_WORKFLOW.md                       ✅ تعليمات Git
PROGRESS.md                           ✅ ملخص التقدم
FILE_INDEX.md                         ✅ هذا الملف
```

---

## 🔍 دليل البحث السريع

### أين أضع...

| أريد أن... | الملف/المجلد |
|-----------|-----------|
| أنشئ model جديد | `Modules/ModuleName/Models/` |
| أكتب logic للبيانات | `Modules/ModuleName/Repositories/` |
| أكتب logic تجاري | `Modules/ModuleName/Services/` |
| أتعامل مع الـ request | `Modules/ModuleName/Http/Controllers/` |
| أتحقق من الـ input | `Modules/ModuleName/Http/Requests/` |
| أضيف رسائل/أخطاء | `Modules/ModuleName/Language/` |
| أعرّف الـ routes | `Modules/ModuleName/Routes/api.php` |
| أستخدم traits موحد | `Core/Traits/` |
| أصنع exception | `Core/Exceptions/` |
| أنقل بيانات | `Core/DTO/` |

---

## 🚀 أسرع طريقة للبدء

### 1. نسخ النماذج
```bash
cd app/Modules/Employees

# انسخ الملفات من .example
copy Models/Employee.php.example Models/Employee.php
copy Repositories/EmployeeRepository.php.example Repositories/EmployeeRepository.php
copy Services/EmployeeService.php.example Services/EmployeeService.php
copy Http/Controllers/EmployeeController.php.example Http/Controllers/EmployeeController.php
copy Http/Requests/StoreEmployeeRequest.php.example Http/Requests/StoreEmployeeRequest.php
```

### 2. دمج الـ Routes
في `routes/api.php`:
```php
// أضف هذا الـ include
require base_path('app/Modules/Employees/Routes/api.php');
```

### 3. مسح الـ Cache
```bash
php artisan config:cache
php artisan route:cache
```

### 4. اختبر
```bash
php artisan serve
# ثم زر: http://localhost:8000/api/employees
```

---

## 📊 ملخص الأرقام

| العنصر | العدد |
|--------|-------|
| Core Contracts | 2 |
| Core Repositories | 1 |
| Core Services | 1 |
| Core Traits | 2 |
| Core Exceptions | 1 |
| Core DTOs | 1 |
| Core Helpers | 1 |
| Employees Models (نموذج) | 4 |
| Employees Repositories (نموذج) | 3 |
| Employees Services (نموذج) | 4 |
| Employees Controllers (نموذج) | 4 |
| Employees Requests (نموذج) | 3 |
| Routes | 19 |
| Language Files | 4 |
| Documentation Files | 6 |

**المجموع: 40+ ملف/فئة جاهز للاستخدام!**

---

## 🎯 كيفية الملاحة

### قراءة أولاً:
1. `GETTING_STARTED.md` - 5 دقائق
2. `ARCHITECTURE.md` - 15 دقيقة
3. `REFACTORING_GUIDE.md` - 10 دقائق

### ثم البدء:
1. نسخ الملفات النموذجية
2. دمج الـ Routes
3. اختبار الـ APIs

### للمرجعية:
- `GIT_WORKFLOW.md` - عند استخدام Git
- `PROGRESS.md` - لرؤية ما تم إنجازه
- `FILE_INDEX.md` - للبحث السريع (هذا الملف)

---

## 🔗 الملفات المرتبطة

```
Core Package
    ├── يستخدم
    │   ├── RepositoryInterface
    │   ├── ServiceInterface
    │   ├── ApiResponse Trait
    │   └── ImageUploadTrait
    │
    └── يُستخدم في
        └── Employees Module

Employees Module
    ├── Models
    ├── Repositories (يرث BaseRepository)
    ├── Services (يرث BaseService)
    ├── Controllers (يستخدم ApiResponse)
    ├── Requests
    ├── Language files
    └── Routes
```

---

**Happy Coding! 🚀**

