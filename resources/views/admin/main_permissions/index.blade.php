@extends('layouts.admin.master')

@section('title', 'الصلاحيات الرئيسية')

@section('content')
    <div class="d-flex">
        @include('layouts.admin.widgets.sidebar')

        <div class="flex-grow-1">
            @include('layouts.admin.widgets.navbar')

            <div class="container py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>الصلاحيات الرئيسية</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPermissionModal">
                        <i class="bi bi-plus-lg"></i> إضافة صلاحية جديدة
                    </button>
                </div>

                <div id="alert-placeholder"></div>

                <div class="row g-4" id="permissions-list">
                    {{-- هنا سيتم عرض كل الصلاحيات --}}
                </div>
            </div>
        </div>
    </div>

    {{-- مودال إضافة صلاحية رئيسية --}}
    <div class="modal fade" id="addPermissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="addPermissionForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة صلاحية رئيسية جديدة</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">

                        {{-- الاسم بالعربي --}}
                        <div class="mb-3">
                            <label for="permission_name_ar" class="form-label">اسم الصلاحية (عربي)</label>
                            <input type="text" class="form-control" id="permission_name_ar" name="permission_name_ar"
                                required>
                            <div class="invalid-feedback"></div>
                        </div>

                        {{-- الاسم بالإنجليزي --}}
                        <div class="mb-3">
                            <label for="permission_name_en" class="form-label">اسم الصلاحية (إنجليزي)</label>
                            <input type="text" class="form-control" id="permission_name_en" name="permission_name_en"
                                required>
                            <div class="invalid-feedback"></div>
                        </div>

                        {{-- الوصف --}}
                        <div class="mb-3">
                            <label for="description" class="form-label">الوصف</label>
                            <input type="text" class="form-control" id="description" name="description">
                            <div class="invalid-feedback"></div>
                        </div>

                        {{-- التمكين --}}
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="permission_value" name="permission_value"
                                value="1">
                            <label class="form-check-label" for="permission_value">تمكين الصلاحية</label>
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


    {{-- مودال تعديل صلاحية رئيسية --}}
    <div class="modal fade" id="editPermissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="editPermissionForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="permission_id" id="edit_permission_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل الصلاحية</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_permission_name_ar" class="form-label">اسم الصلاحية (عربي)</label>
                            <input type="text" class="form-control" id="edit_permission_name_ar"
                                name="permission_name_ar" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_permission_name_en" class="form-label">اسم الصلاحية (إنجليزي)</label>
                            <input type="text" class="form-control" id="edit_permission_name_en"
                                name="permission_name_en" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">الوصف</label>
                            <input type="text" class="form-control" id="edit_description" name="description">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="edit_permission_value"
                                name="permission_value" value="1">
                            <label class="form-check-label" for="edit_permission_value">تمكين الصلاحية</label>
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
    function loadPermissions(page = 1) {
        $.ajax({
            url: '{{ route('admin.main-permissions.fetch') }}?page=' + page,
            method: 'GET',
            success: function(response) {
                let permissions = response.data;
                let html = '';

                permissions.forEach(permission => {
                    const displayNameAr = permission.permission_name.ar || '';
                    const displayNameEn = permission.permission_name.en || '';

                    html += `
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title">${displayNameAr}</h5>
                <h6 class="text-muted">${displayNameEn}</h6>
                <p class="card-text">${permission.description || ''}</p>
                <p>
                    الحالة: 
                    <span class="badge ${permission.permission_value ? 'bg-success' : 'bg-secondary'}">
                        ${permission.permission_value ? 'مفعلة' : 'معطلة'}
                    </span>
                </p>
            </div>
            <div class="card-footer d-flex justify-content-center gap-3">
                <button class="btn btn-sm btn-warning edit-btn" 
                        data-id="${permission.id}" 
                        data-name-ar="${displayNameAr}" 
                        data-name-en="${displayNameEn}" 
                        data-description="${permission.description || ''}" 
                        data-value="${permission.permission_value}"
                        title="تعديل">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-danger delete-btn" 
                        data-id="${permission.id}" 
                        title="حذف">
                    <i class="bi bi-trash-fill"></i>
                </button>
            </div>
        </div>
    </div>`;
                });


                $('#permissions-list').html(html);

                // حذف أي Pagination قديم قبل إضافة جديد
                $('.pagination').remove();

                // نعرض الباجينيشن
                let paginationHtml = '<nav><ul class="pagination justify-content-center mt-4">';
                if (response.prev_page_url) {
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${response.current_page - 1}">السابق</a></li>`;
                } else {
                    paginationHtml +=
                        `<li class="page-item disabled"><span class="page-link">السابق</span></li>`;
                }

                for (let i = 1; i <= response.last_page; i++) {
                    paginationHtml += `<li class="page-item ${i === response.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }

                if (response.next_page_url) {
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${response.current_page + 1}">التالي</a></li>`;
                } else {
                    paginationHtml +=
                        `<li class="page-item disabled"><span class="page-link">التالي</span></li>`;
                }
                paginationHtml += '</ul></nav>';

                $('#permissions-list').after(paginationHtml);
            },
            error: function(xhr) {
                alert('حدث خطأ أثناء جلب البيانات.');
            }
        });
    }

    $(document).ready(function() {
        loadPermissions();

        // التعامل مع الضغط على أرقام الصفحات
        $(document).on('click', '.pagination a.page-link', function(e) {
            e.preventDefault();
            let page = $(this).data('page');
            if (page) {
                loadPermissions(page);
                // ازالة pagination القديمة قبل جلب الجديدة
                $('.pagination').remove();
            }
        });

        // فتح مودال التعديل وملئه بالبيانات
        $(document).on('click', '.edit-btn', function() {
            let id = $(this).data('id');
            let nameAr = $(this).data('name-ar');
            let nameEn = $(this).data('name-en');
            let description = $(this).data('description');
            let value = $(this).data('value');

            $('#edit_permission_id').val(id);
            $('#edit_permission_name_ar').val(nameAr);
            $('#edit_permission_name_en').val(nameEn);
            $('#edit_description').val(description);
            $('#edit_permission_value').prop('checked', value == 1);
            $('#editPermissionModal').modal('show');

            $('#editPermissionForm input').removeClass('is-invalid');
            $('#editPermissionForm .invalid-feedback').text('');
        });


        $('#addPermissionForm').submit(function(e) {
            e.preventDefault();
            let form = $(this);
            let url = '{{ route('admin.main-permissions.store') }}';

            // مسح الأخطاء السابقة
            form.find('input').removeClass('is-invalid');
            form.find('.invalid-feedback').text('');

            let dataArr = form.serializeArray();

            // حذف أي اسم قديم لـ permission_name
            dataArr = dataArr.filter(d => d.name !== 'permission_name_ar' && d.name !==
                'permission_name_en');

            // إضافة القيم بالـ brackets
            dataArr.push({
                name: 'permission_name[ar]',
                value: $('#permission_name_ar').val().trim()
            });
            dataArr.push({
                name: 'permission_name[en]',
                value: $('#permission_name_en').val().trim()
            });

            // لو checkbox مش متعلم، نشيله
            if (!form.find('#permission_value').is(':checked')) {
                dataArr = dataArr.filter(d => d.name !== 'permission_value');
            }

            $.ajax({
                url: url,
                method: 'POST',
                data: $.param(dataArr),
                success: function(response) {
                    $('#addPermissionModal').modal('hide');
                    form.trigger('reset');
                    loadPermissions();
                    showAlert('success', 'تمت إضافة الصلاحية بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors || {};
                        if (errors['permission_name.en']) {
                            $('#permission_name_en').addClass('is-invalid');
                            $('#permission_name_en').next('.invalid-feedback').text(errors[
                                'permission_name.en'][0]);
                        }
                        if (errors['permission_name.ar']) {
                            $('#permission_name_ar').addClass('is-invalid');
                            $('#permission_name_ar').next('.invalid-feedback').text(errors[
                                'permission_name.ar'][0]);
                        }
                        if (errors.description) {
                            $('#description').addClass('is-invalid');
                            $('#description').next('.invalid-feedback').text(errors
                                .description[0]);
                        }
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });



        // تعديل الصلاحية
        $('#editPermissionForm').submit(function(e) {
            e.preventDefault();
            let id = $('#edit_permission_id').val();
            let url = '{{ url('admin/main-permissions') }}/' + id;
            let form = $(this);

            // مسح الأخطاء السابقة
            form.find('input').removeClass('is-invalid');
            form.find('.invalid-feedback').text('');

            let dataArr = form.serializeArray();

            // حذف الحقول القديمة لاسم الصلاحية
            dataArr = dataArr.filter(d => d.name !== 'permission_name_ar' && d.name !==
                'permission_name_en');

            // إضافة الحقول بصيغة array
            dataArr.push({
                name: 'permission_name[ar]',
                value: $('#edit_permission_name_ar').val().trim()
            });
            dataArr.push({
                name: 'permission_name[en]',
                value: $('#edit_permission_name_en').val().trim()
            });

            // إرسال permission_value دايمًا كـ 0 أو 1
            dataArr = dataArr.filter(d => d.name !== 'permission_value');
            dataArr.push({
                name: 'permission_value',
                value: form.find('#edit_permission_value').is(':checked') ? 1 : 0
            });

            $.ajax({
                url: url,
                method: 'PUT',
                data: $.param(dataArr),
                success: function(response) {
                    $('#editPermissionModal').modal('hide');
                    loadPermissions();
                    showAlert('success', 'تم تحديث الصلاحية بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors || {};
                        if (errors['permission_name.en']) {
                            $('#edit_permission_name_en').addClass('is-invalid');
                            $('#edit_permission_name_en').next('.invalid-feedback').text(
                                errors['permission_name.en'][0]);
                        }
                        if (errors['permission_name.ar']) {
                            $('#edit_permission_name_ar').addClass('is-invalid');
                            $('#edit_permission_name_ar').next('.invalid-feedback').text(
                                errors['permission_name.ar'][0]);
                        }
                        if (errors.description) {
                            $('#edit_description').addClass('is-invalid');
                            $('#edit_description').next('.invalid-feedback').text(errors
                                .description[0]);
                        }
                    } else if (xhr.status === 404) {
                        showAlert('danger', 'الصلاحية غير موجودة.');
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });



        // إضافة صلاحية جديدة: لو حابب تضيف اسم انجليزي هناك أيضا، لازم تضيف حقل جديد بالمودال وإرسال JSON في permission_name بنفس الطريقة.

        // حذف الصلاحية
        $(document).on('click', '.delete-btn', function() {
            if (!confirm('هل أنت متأكد من حذف هذه الصلاحية؟')) return;

            let id = $(this).data('id');
            let url = '{{ url('admin/main-permissions') }}/' + id;

            $.ajax({
                url: url,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    loadPermissions();
                    showAlert('success', 'تم حذف الصلاحية بنجاح.');
                },
                error: function() {
                    showAlert('danger', 'حدث خطأ أثناء حذف الصلاحية.');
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
