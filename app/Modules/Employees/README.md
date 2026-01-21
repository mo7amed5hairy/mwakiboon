# Employees Module

## نظرة عامة
موديول شامل لإدارة الموظفين يتضمن:
- إدارة بيانات الموظفين
- إدارة المرفقات الخاصة بالموظفين
- إدارة الصلاحيات (رئيسية وفرعية)
- إدارة الرواتب والمكافآت
- تقارير الأداء اليومي

## Structure

```
Employees/
├── Models/
│   ├── Employee.php
│   ├── EmployeeAttachment.php
│   ├── EmployeeMainPermission.php
│   └── EmployeeSubPermission.php
├── Repositories/
│   ├── EmployeeRepository.php
│   ├── EmployeeAttachmentRepository.php
│   └── EmployeePermissionRepository.php
├── Services/
│   ├── EmployeeService.php
│   ├── EmployeeAttachmentService.php
│   ├── EmployeePermissionService.php
│   └── EmployeeSalaryService.php
├── Http/
│   ├── Controllers/
│   │   ├── EmployeeController.php
│   │   ├── EmployeeAttachmentController.php
│   │   ├── EmployeePermissionController.php
│   │   └── EmployeeSalaryController.php
│   └── Requests/
│       ├── StoreEmployeeRequest.php
│       ├── UpdateEmployeeRequest.php
│       └── EmployeeAttachmentRequest.php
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

## APIs

### الموظفين
- `GET /api/employees` - جلب جميع الموظفين
- `POST /api/employees` - إضافة موظف جديد
- `GET /api/employees/{id}` - جلب بيانات موظف
- `PUT /api/employees/{id}` - تحديث بيانات موظف
- `DELETE /api/employees/{id}` - حذف موظف

### الأطباء
- `GET /api/employees/doctors-by-clinic/{clinicId}` - جلب الأطباء بالعيادة
- `GET /api/employees/doctor/{doctorId}` - جلب بيانات طبيب

### الموظفين غير الأطباء
- `GET /api/employees/non-doctors/list` - جلب الموظفين غير الأطباء

### الصلاحيات
- `POST /api/employee-permissions/main` - تعيين صلاحية رئيسية
- `GET /api/employee-permissions/main/{employeeId}` - جلب الصلاحيات الرئيسية
- `POST /api/employee-permissions/sub` - تعيين صلاحية فرعية
- `GET /api/employee-permissions/sub/{employeeId}` - جلب الصلاحيات الفرعية

### المرفقات
- `GET /api/employee-attachments` - جلب جميع المرفقات
- `POST /api/employee-attachments` - إضافة مرفق
- `DELETE /api/employee-attachments/{id}` - حذف مرفق

### الرواتب
- `GET /api/employee-salary/{employeeId}` - جلب معلومات الراتب
- `GET /api/employee-salary-history/{employeeId}` - جلب سجل الرواتب
- `GET /api/employee-daily-collection/{employeeId}` - جلب الإيرادات اليومية

