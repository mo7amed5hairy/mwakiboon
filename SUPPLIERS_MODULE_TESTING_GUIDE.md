# 🧪 دليل الاختبار - موديول الموردين

دليل سريع لاختبار الموديول الجديد باستخدام Postman أو أي أداة API

## 📝 المتطلبات المسبقة

1. أن تكون مسجل دخول في التطبيق (الحصول على access token)
2. معرفة رقم clinic_id الخاص بك
3. أداة لاختبار API (Postman, Insomnia, Thunder Client, etc)

## 🔑 الحصول على Access Token

```
POST /api/auth/login
Body:
{
  "email": "your-email@example.com",
  "password": "your-password"
}

Response:
{
  "data": {
    "access_token": "YOUR_TOKEN_HERE",
    ...
  }
}
```

## 🧪 سيناريو الاختبار الكامل

### 1️⃣ إنشاء مورد جديد

```
POST /api/suppliers
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE
  Content-Type: application/json

Body:
{
  "supplier_name": "شركة المستلزمات الطبية الكبرى",
  "representative_name": "أحمد محمد السيد",
  "primary_phone": "+201012345678",
  "secondary_phone": "+201001234567"
}

Expected Response (201):
{
  "status": true,
  "data": {
    "id": 1,
    "clinic_id": 1,
    "clinic_name": "عيادة الدكتور محمود",
    "supplier_name": "شركة المستلزمات الطبية الكبرى",
    "representative_name": "أحمد محمد السيد",
    "primary_phone": "+201012345678",
    "secondary_phone": "+201001234567",
    "invoices_count": 0,
    "created_at": "2026-01-24T12:00:00.000000Z",
    "updated_at": "2026-01-24T12:00:00.000000Z"
  },
  "message": "تم إضافة المورد بنجاح"
}
```

### 2️⃣ جلب جميع الموردين

```
GET /api/suppliers
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE

Expected Response (200):
{
  "status": true,
  "data": [
    {
      "id": 1,
      "clinic_id": 1,
      "clinic_name": "عيادة الدكتور محمود",
      "supplier_name": "شركة المستلزمات الطبية الكبرى",
      ...
    }
  ],
  "message": "تم جلب بيانات الموردين بنجاح"
}
```

### 3️⃣ جلب بيانات مورد معين

```
GET /api/suppliers/1
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE

Expected Response (200): نفس بيانات المورد الواحد
```

### 4️⃣ تعديل بيانات مورد

```
PUT /api/suppliers/1
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE
  Content-Type: application/json

Body:
{
  "supplier_name": "شركة المستلزمات الطبية المحدثة",
  "representative_name": "محمد علي أحمد",
  "primary_phone": "+201112345678",
  "secondary_phone": "+201101234567"
}

Expected Response (200): بيانات المورد المحدثة
```

### 5️⃣ إنشاء فاتورة موردين

```
POST /api/supplier-invoices
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE
  Content-Type: application/json

Body:
{
  "supplier_id": 1,
  "invoice_no": "INV-2026-001",
  "products": [
    {
      "category_id": 1,
      "product_name": "حقن المضاد الحيوي أموكسيسيللين",
      "product_code": "AMOX-001",
      "product_status": "New_Product",
      "quantity": 100,
      "purchase_price": 50.00,
      "sale_price": 75.00,
      "total_purchase_price": 5000.00,
      "min_stock": 10,
      "expiration_date": "2027-12-31"
    },
    {
      "category_id": 2,
      "product_name": "مسحات طبية",
      "product_code": "SWAB-001",
      "product_status": "Previously_Available",
      "quantity": 500,
      "purchase_price": 2.00,
      "sale_price": 3.50,
      "total_purchase_price": 1000.00,
      "min_stock": 50,
      "expiration_date": "2028-06-30"
    }
  ],
  "notes": "طلب منتظم - الدفع عند الاستلام"
}

Expected Response (201):
{
  "status": true,
  "data": {
    "id": 1,
    "clinic_id": 1,
    "clinic_name": "عيادة الدكتور محمود",
    "supplier_id": 1,
    "supplier_name": "شركة المستلزمات الطبية الكبرى",
    "invoice_no": "INV-2026-001",
    "invoice_total_price": 6000.00,
    "total_paid": 0,
    "remaining": 6000.00,
    "items": [
      {
        "id": 1,
        "product_name": "حقن المضاد الحيوي أموكسيسيللين",
        "quantity": 100,
        "purchase_price": 50.00,
        "total_purchase_price": 5000.00,
        "expiration_date": "2027-12-31",
        ...
      },
      ...
    ],
    "payments": [],
    "notes": "طلب منتظم - الدفع عند الاستلام"
  },
  "message": "تم إنشاء الفاتورة بنجاح"
}
```

### 6️⃣ جلب فواتير مورد معين

```
GET /api/supplier-invoices?supplier_id=1
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE

Query Parameters (اختياري):
  - from_date: 2026-01-01
  - to_date: 2026-12-31

Expected Response (200): مصفوفة من الفواتير
```

### 7️⃣ تسجيل مدفوعة على فاتورة

```
POST /api/supplier-invoice-payments
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE
  Content-Type: application/json

Body:
{
  "supplier_id": 1,
  "supplier_invoice_id": 1,
  "payment_method": "check",
  "check_no": "CHK-001",
  "paid_amount": 3000.00,
  "payment_status": "completed",
  "recipient_name": "محمد علي",
  "notes": "دفع الجزء الأول من الفاتورة"
}

Expected Response (201):
{
  "status": true,
  "data": {
    "id": 1,
    "clinic_id": 1,
    "supplier_id": 1,
    "supplier_invoice_id": 1,
    "invoice_no": "INV-2026-001",
    "payment_method": "check",
    "check_no": "CHK-001",
    "paid_amount": 3000.00,
    "payment_status": "completed",
    "recipient_name": "محمد علي",
    "notes": "دفع الجزء الأول من الفاتورة",
    "created_at": "2026-01-24T12:05:00.000000Z"
  },
  "message": "تم تسجيل المدفوعة بنجاح"
}
```

### 8️⃣ جلب الفواتير غير المسددة

```
GET /api/supplier-unpaid-invoices?supplier_id=1
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE

Expected Response (200):
{
  "status": true,
  "data": [
    {
      "id": 1,
      "invoice_no": "INV-2026-001",
      "total": 6000.00,
      "paid": 3000.00,
      "remaining": 3000.00
    }
  ]
}
```

### 9️⃣ جلب مدفوعات مورد معين

```
GET /api/supplier-invoice-payments?supplier_id=1
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE

Expected Response (200): مصفوفة من المدفوعات
```

### 🔟 تسجيل مدفوعة إضافية (سداد باقي المبلغ)

```
POST /api/supplier-invoice-payments
Headers:
  Authorization: Bearer YOUR_TOKEN_HERE
  Content-Type: application/json

Body:
{
  "supplier_id": 1,
  "supplier_invoice_id": 1,
  "payment_method": "transfer",
  "paid_amount": 3000.00,
  "payment_status": "completed",
  "recipient_name": "محمد علي",
  "notes": "دفع الجزء الثاني - سداد كامل الفاتورة"
}

Expected Response (201): تم تسجيل المدفوعة الثانية
```

## ⚠️ حالات الخطأ المتوقعة

### 1. جلب مورد غير موجود
```
GET /api/suppliers/999
Response (404):
{
  "status": false,
  "message": "المورد غير موجود"
}
```

### 2. محاولة إنشاء مورد مكرر
```
POST /api/suppliers (بنفس الاسم)
Response (409):
{
  "status": false,
  "message": "هذا المورد موجود بالفعل في عيادتك"
}
```

### 3. محاولة دفع أكثر من المبلغ المتبقي
```
POST /api/supplier-invoice-payments
Body:
{
  ...
  "paid_amount": 10000.00  // وهذا أكثر من المتبقي (3000)
}
Response (422):
{
  "status": false,
  "message": "المبلغ المدفوع يتجاوز المبلغ المتبقي"
}
```

### 4. عدم وجود صلاحيات
```
Response (401 أو 403): بدون Authorization header
```

## 📊 ملخص الحالات

| العملية | الـ HTTP Method | المسار | الحالة المتوقعة |
|---------|----------------|----|------------|
| جلب الموردين | GET | /api/suppliers | 200 |
| إنشاء مورد | POST | /api/suppliers | 201 |
| جلب مورد | GET | /api/suppliers/1 | 200 |
| تعديل مورد | PUT | /api/suppliers/1 | 200 |
| حذف مورد | DELETE | /api/suppliers/1 | 200 |
| جلب الفواتير | GET | /api/supplier-invoices?supplier_id=1 | 200 |
| إنشاء فاتورة | POST | /api/supplier-invoices | 201 |
| تسجيل مدفوعة | POST | /api/supplier-invoice-payments | 201 |

## 🎯 نصائح للاختبار

1. **استخدم Postman Collections**: أنشئ مجلد في Postman وأضف جميع الـ requests
2. **حفظ البيانات**: احفظ رقم المورد الذي تنشئه لاستخدامه في الاختبارات
3. **اختبر الـ Validation**: حاول إرسال بيانات غير صحيحة لترى رسائل الخطأ
4. **اختبر التفويض**: تأكد من أن المستخدم يرى فقط بيانات عيادته
5. **اختبر الحسابات**: تأكد من حساب المبلغ المتبقي بشكل صحيح

---

تم! الآن يمكنك اختبار الموديول بنجاح ✅
