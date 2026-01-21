@extends('layouts.admin.master')

@section('title', 'الأقسام الرئيسية')

@section('content')
<div class="d-flex">
    @include('layouts.admin.widgets.sidebar')

    <div class="flex-grow-1">
        @include('layouts.admin.widgets.navbar')

        <div class="container py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>الأقسام الرئيسية</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="bi bi-plus-lg"></i> إضافة قسم جديد
                </button>
            </div>

            <div id="alert-placeholder"></div>

            <div class="row g-4" id="departments-list">
                {{-- هنا هيتعرض كل الأقسام --}}
            </div>
        </div>
    </div>
</div>

{{-- مودال إضافة قسم رئيسي --}}
<div class="modal fade" id="addDepartmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addDepartmentForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة قسم رئيسي جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="department_name" class="form-label">اسم القسم</label>
                        <input type="text" class="form-control" id="department_name" name="department_name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- مودال تعديل قسم رئيسي (سيتم ملؤه ديناميكياً) --}}
<div class="modal fade" id="editDepartmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editDepartmentForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="department_id" id="edit_department_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل القسم</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_department_name" class="form-label">اسم القسم</label>
                        <input type="text" class="form-control" id="edit_department_name" name="department_name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


<script>
    function loadDepartments() {
        $.ajax({
            url: '{{ route("admin.departments.fetch") }}', // جلب الصفحة (لو أرجعت json من Controller لازم تعدل)
            method: 'GET',
            success: function(departments) {
                let html = '';
                departments.forEach(dept => {
                    html += `
                    <div class="col-md-4 mt-3">
                        <div class="login-card shadow-sm border-0">
                            <div class="card-body text-center">
                                <h5 class="card-title">${dept.department_name}</h5>
                            </div>
                            <div class="card-footer d-flex justify-content-center gap-3 mt-3">
                                <button style="background: linear-gradient(141deg, #b2f7ff, #48a3ad); color: #223b3f; border: none; width: 36px; height: 36px;" class="btn btn-sm btn-warning edit-btn" data-id="${dept.id}" data-name="${dept.department_name}" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button style="background: linear-gradient(141deg, #0000004d, #f10303); color: #fff; border: none; width: 36px; height: 36px;" class="btn btn-sm btn-danger delete-btn" data-id="${dept.id}" title="حذف">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </div>
                        </div>
                    </div>`;
                });
                $('#departments-list').html(html);
            },
            error: function(xhr) {
                alert('حدث خطأ أثناء جلب البيانات.');
            }
        });
    }

    $(document).ready(function() {
        loadDepartments();

        // إضافة قسم جديد
        $('#addDepartmentForm').submit(function(e) {
            e.preventDefault();
            let form = $(this);
            let url = '{{ route("admin.main-departments.store") }}';

            form.find('input').removeClass('is-invalid');
            form.find('.invalid-feedback').text('');

            $.ajax({
                url: url,
                method: 'POST',
                data: form.serialize(),
                success: function(response) {
                    $('#addDepartmentModal').modal('hide');
                    form.trigger('reset');
                    loadDepartments();
                    showAlert('success', 'تمت إضافة القسم بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        if (errors.department_name) {
                            $('#department_name').addClass('is-invalid');
                            $('#department_name').next('.invalid-feedback').text(errors.department_name[0]);
                        }
                    } else if (xhr.status === 409) {
                        showAlert('danger', xhr.responseJSON.message);
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });

        // فتح مودال التعديل وملئه بالبيانات
        $(document).on('click', '.edit-btn', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');
            $('#edit_department_id').val(id);
            $('#edit_department_name').val(name);
            $('#editDepartmentModal').modal('show');
            $('#editDepartmentForm input').removeClass('is-invalid');
            $('#editDepartmentForm .invalid-feedback').text('');
        });

        // تحديث القسم
        $('#editDepartmentForm').submit(function(e) {
            e.preventDefault();
            let id = $('#edit_department_id').val();
            let url = '{{ url("admin/main-departments") }}/' + id; // لأن route() لا يقبل باراميتر id هنا بسهولة في Blade مع JS
            let data = $(this).serialize();

            $('#editDepartmentForm input').removeClass('is-invalid');
            $('#editDepartmentForm .invalid-feedback').text('');

            $.ajax({
                url: url,
                method: 'PUT',
                data: data,
                success: function(response) {
                    $('#editDepartmentModal').modal('hide');
                    loadDepartments();
                    showAlert('success', 'تم تحديث القسم بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        if (errors.department_name) {
                            $('#edit_department_name').addClass('is-invalid');
                            $('#edit_department_name').next('.invalid-feedback').text(errors.department_name[0]);
                        }
                    } else if (xhr.status === 404) {
                        showAlert('danger', 'القسم غير موجود.');
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });

        // حذف القسم
        $(document).on('click', '.delete-btn', function() {
            if (!confirm('هل أنت متأكد من حذف هذا القسم؟')) return;

            let id = $(this).data('id');
            let url = '{{ url("admin/main-departments") }}/' + id;

            $.ajax({
                url: url,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    loadDepartments();
                    showAlert('success', 'تم حذف القسم بنجاح.');
                },
                error: function() {
                    showAlert('danger', 'حدث خطأ أثناء حذف القسم.');
                }
            });
        });

        // دالة عرض التنبيهات
        function showAlert(type, message) {
            $('#alert-placeholder').html(`
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `);
        }
    });
</script>

