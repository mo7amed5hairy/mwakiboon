# 🚀 Git Workflow Instructions

## الخطوة 1: التحقق من الـ Git Status

```bash
cd c:\laragon\www\mwakiboon
git status
```

---

## الخطوة 2: إنشاء Branch جديد للـ Core

```bash
# إنشاء branch جديد
git checkout -b mwakibun-core

# التحقق من البرانش الحالي
git branch -a
```

---

## الخطوة 3: إضافة ملفات Core و Modules

```bash
# إضافة جميع الملفات الجديدة
git add app/Core/
git add app/Modules/
git add composer.json
git add REFACTORING_GUIDE.md
git add ARCHITECTURE.md
git add PROGRESS.md
```

أو:
```bash
# إضافة جميع الملفات
git add .
```

---

## الخطوة 4: Commit الملفات

```bash
git commit -m "feat: add core package and employees module skeleton

- Added Core package with BaseRepository, BaseService, and Traits
- Added ApiResponse and ImageUploadTrait for unified response handling
- Created Employees module structure with routes and localization
- Added comprehensive documentation (ARCHITECTURE.md, REFACTORING_GUIDE.md)
- Updated composer.json to autoload Core and Modules namespaces"
```

---

## الخطوة 5: Push إلى Remote

```bash
# Push البرانش الجديد
git push -u origin mwakibun-core

# أو إذا كنت تريد أن تكون origin tracking
git push origin mwakibun-core
```

---

## الخطوة 6: الرجوع إلى الـ Main

```bash
# الرجوع إلى main/master
git checkout main
# أو
git checkout master

# التحقق
git status
```

---

## الخطوة 7: Merge البرانش (اختياري)

إذا كنت تريد دمج البرانش مع main:

```bash
# تأكد أنك في main
git checkout main

# Merge البرانش
git merge mwakibun-core

# Push التغييرات
git push origin main
```

---

## أوامر مفيدة أخرى

### 1️⃣ عرض جميع البرانشات
```bash
git branch -a
```

### 2️⃣ حذف برانش محلي
```bash
git branch -d mwakibun-core
```

### 3️⃣ حذف برانش من Remote
```bash
git push origin --delete mwakibun-core
```

### 4️⃣ إعادة تسمية برانش
```bash
git branch -m mwakibun-core core-refactoring
```

### 5️⃣ عرض commits البرانش
```bash
git log --oneline mwakibun-core
```

### 6️⃣ إنشاء Pull Request (إذا كنت تستخدم GitHub)
```bash
git push origin mwakibun-core
# ثم روح على GitHub وأنشئ PR
```

---

## 📝 Commit Message Format

استخدم الـ format ده للـ commit messages:

```
feat: إضافة ميزة جديدة
fix: إصلاح bug
docs: تحديث التوثيق
refactor: إعادة هيكلة الكود
perf: تحسين الأداء
test: إضافة اختبارات
chore: تحديثات عامة
```

**مثال:**
```bash
git commit -m "feat: add employees module with service pattern"
git commit -m "fix: correct response format in ApiResponse trait"
git commit -m "docs: update architecture documentation"
```

---

## 🔄 Git Flow:

```
main/master (production)
    ↑
    │ merge (pull request)
    │
mwakibun-core (development)
    ↑
    │ commit & push
    │
local changes
```

---

## ⚠️ نصائح مهمة:

✅ **قبل الـ Push:**
- تأكد من عدم وجود أخطاء بناء
- شغل الاختبارات
- تحقق من الملفات المضافة

✅ **في الـ Commit Messages:**
- اكتب رسائل واضحة
- اذكر WHAT و WHY وليس HOW
- استخدم الـ format الموحد

✅ **عند العمل على ملفات جديدة:**
- لا تقم بتعديل `.env` الخاص بك
- أضف `.env` و `node_modules` إلى `.gitignore`

---

## 📚 مراجع مفيدة:

- [Git Official Documentation](https://git-scm.com/doc)
- [GitHub Guides](https://guides.github.com/)
- [Git Cheat Sheet](https://education.github.com/git-cheat-sheet-education.pdf)

