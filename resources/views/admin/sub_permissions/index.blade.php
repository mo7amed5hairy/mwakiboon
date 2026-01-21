@extends('layouts.admin.master')

@section('title', 'الصلاحيات الفرعية')

@section('content')
    <div class="d-flex">
        @include('layouts.admin.widgets.sidebar')

        <div class="flex-grow-1">
            @include('layouts.admin.widgets.navbar')

            <div class="container py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>الصلاحيات الفرعية</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubPermissionModal">
                        <i class="bi bi-plus-lg"></i> إضافة صلاحية فرعية جديدة
                    </button>
                </div>

                <div id="alert-placeholder"></div>

                <div class="row g-4" id="sub-permissions-list">
                    {{-- هنا هيتعرض كل الصلاحيات --}}
                </div>
                <div id="pagination" class="mt-4"></div>
            </div>
        </div>
    </div>

    {{-- مودال إضافة صلاحية فرعية --}}
    <div class="modal fade" id="addSubPermissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="addSubPermissionForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة صلاحية فرعية</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="sub_permission_name" class="form-label">اسم الصلاحية</label>
                            <input type="text" class="form-control" id="sub_permission_name" name="sub_permission_name"
                                required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">الوصف</label>
                            <input type="text" class="form-control" id="description" name="description">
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

    {{-- مودال تعديل صلاحية فرعية --}}
    <div class="modal fade" id="editSubPermissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="editSubPermissionForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" id="edit_sub_permission_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل صلاحية فرعية</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_sub_permission_name" class="form-label">اسم الصلاحية</label>
                            <input type="text" class="form-control" id="edit_sub_permission_name"
                                name="sub_permission_name" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">الوصف</label>
                            <input type="text" class="form-control" id="edit_description" name="description">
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

@push('scripts')
    <script>
        function loadSubPermissions(page = 1) {
            $.ajax({
                url: '{{ route('admin.sub-permissions.fetch') }}' + '?page=' + page,
                method: 'GET',
                success: function(response) {
                    let html = '';
                    response.data.forEach(item => {
                        html += `
                <div class="col-md-4 mt-3">
                    <div class="login-card shadow-sm border-0">
                        <div class="card-body text-center">
                            <h5 class="card-title">${item.sub_permission_name}</h5>
                            <p class="text-muted">${item.description ?? ''}</p>
                        </div>
                        <div class="card-footer d-flex justify-content-center gap-3 mt-3">
                            <button style="background: linear-gradient(141deg, #b2f7ff, #48a3ad); color: #223b3f; border: none; width: 36px; height: 36px;" 
                                class="btn btn-sm edit-btn" 
                                data-id="${item.id}" 
                                data-name="${item.sub_permission_name}" 
                                data-description="${item.description ?? ''}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <button style="background: linear-gradient(141deg, #0000004d, #f10303); color: #fff; border: none; width: 36px; height: 36px;" 
                                class="btn btn-sm delete-btn" 
                                data-id="${item.id}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </div>
                </div>`;
                    });

                    $('#sub-permissions-list').html(html);

                    // Pagination
                    let paginationHtml = '';
                    if (response.links) {
                        paginationHtml += `<nav><ul class="pagination justify-content-center">`;
                        response.links.forEach(link => {
                            paginationHtml += `
                        <li class="page-item ${link.active ? 'active' : ''} ${link.url ? '' : 'disabled'}">
                            <a class="page-link" href="#" data-page="${link.url ? new URL(link.url).searchParams.get('page') : ''}">
                                ${link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                            </a>
                        </li>`;
                        });
                        paginationHtml += `</ul></nav>`;
                    }
                    $('#pagination').html(paginationHtml);
                },
                error: function() {
                    showAlert('danger', 'حدث خطأ أثناء جلب البيانات.');
                }
            });
        }

        // عند الضغط على رقم صفحة
        $(document).on('click', '#pagination .page-link', function(e) {
            e.preventDefault();
            let page = $(this).data('page');
            if (page) {
                loadSubPermissions(page);
            }
        });


        $(document).ready(function() {
            loadSubPermissions();


            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // إضافة صلاحية جديدة
            $('#addSubPermissionForm').submit(function(e) {
                e.preventDefault();
                let form = $(this);
                $.ajax({
                    url: '{{ route('admin.sub-permissions.store') }}',
                    method: 'POST',
                    data: form.serialize(),
                    success: function() {
                        $('#addSubPermissionModal').modal('hide');
                        form.trigger('reset');
                        loadSubPermissions();
                        showAlert('success', 'تمت إضافة الصلاحية بنجاح.');
                    },
                    error: function(xhr) {
                        handleValidationErrors(xhr, form);
                    }
                });
            });

            // تعبئة بيانات التعديل
            $(document).on('click', '.edit-btn', function() {
                $('#edit_sub_permission_id').val($(this).data('id'));
                $('#edit_sub_permission_name').val($(this).data('name'));
                $('#edit_description').val($(this).data('description'));
                $('#editSubPermissionModal').modal('show');
            });

            // تعديل الصلاحية
            $('#editSubPermissionForm').submit(function(e) {
                e.preventDefault();
                let id = $('#edit_sub_permission_id').val();
                // استخدم URL مطلق داخل Blade عشان مايطلعش نسبي
                let url = '{{ url('admin/sub-permissions') }}/' + id;
                // لو في @method('PUT') داخل الفورم فserialize() هيتضمن _method=PUT
                let data = $(this).serialize();

                $.ajax({
                    url: url,
                    method: 'POST', // نرسل POST مع _method=PUT في البيانات
                    data: data,
                    success: function() {
                        $('#editSubPermissionModal').modal('hide');
                        loadSubPermissions();
                        showAlert('success', 'تم تعديل الصلاحية بنجاح.');
                    },
                    error: function(xhr) {
                        handleValidationErrors(xhr, $('#editSubPermissionForm'));
                    }
                });
            });

            // حذف الصلاحية
            $(document).on('click', '.delete-btn', function() {
                if (!confirm('هل أنت متأكد من الحذف؟')) return;

                let id = $(this).data('id');
                let url = '{{ url('admin/sub-permissions') }}/' + id;

                // طريقتان: 1) إرسال DELETE مع هيدر CSRF (حاليا فعلناه أعلاه) — أو 2) إرسال POST مع _method=DELETE
                $.ajax({
                    url: url,
                    method: 'DELETE', // لأننا ضفنا X-CSRF-TOKEN via ajaxSetup، Laravel سيتقبل الطلب
                    success: function() {
                        loadSubPermissions();
                        showAlert('success', 'تم حذف الصلاحية.');
                    },
                    error: function(xhr) {
                        // لو ظهر 419 => خطأ توكن CSRF
                        showAlert('danger',
                            'حدث خطأ أثناء الحذف. '
                        );
                    }
                });
            });

            // دالة التنبيهات
            function showAlert(type, message) {
                $('#alert-placeholder').html(`
                <div class="alert alert-${type} alert-dismissible fade show">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            }

            // دالة الأخطاء
            function handleValidationErrors(xhr, form) {
                form.find('.is-invalid').removeClass('is-invalid');
                form.find('.invalid-feedback').text('');
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    for (let field in errors) {
                        let input = form.find(`[name="${field}"]`);
                        input.addClass('is-invalid');
                        input.next('.invalid-feedback').text(errors[field][0]);
                    }
                }
            }
        });
    </script>
@endpush
