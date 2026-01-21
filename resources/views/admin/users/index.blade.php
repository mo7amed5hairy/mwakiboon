@extends('layouts.admin.master')

@section('content')
    <div class="d-flex">
        @include('layouts.admin.widgets.sidebar')

        <div class="flex-grow-1">
            @include('layouts.admin.widgets.navbar')

            <div class="container py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>المستخدمين</h3>
                </div>

                <div id="alert-placeholder"></div>

                <div class="row g-4" id="users-list">
                    {{-- هنا هيتم عرض المستخدمين --}}
                </div>
                <div id="pagination" class="mt-4 d-flex justify-content-center"></div>
            </div>
        </div>
    </div>

    <!-- Modal تعديل المستخدم -->
    <div class="modal fade" id="editUserModal" tabindex="-1" role="dialog">
        <div class="modal-dialog">
            <form id="editUserForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_user_id" name="id">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل بيانات المستخدم</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>الاسم</label>
                            <input type="text" class="form-control" id="edit_name" name="name">
                            <small class="text-danger" id="error_edit_name"></small>
                        </div>

                        <div class="mb-3">
                            <label>البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="edit_email" name="email">
                            <small class="text-danger" id="error_edit_email"></small>
                        </div>

                        <div class="mb-3">
                            <label>كلمة المرور (اختياري)</label>
                            <input type="password" class="form-control" id="edit_password" name="password">
                            <small class="text-danger" id="error_edit_password"></small>
                        </div>

                        <div class="mb-3">
                            <label>مدير؟</label>
                            <select class="form-control" id="edit_is_admin" name="is_admin">
                                <option value="0">لا</option>
                                <option value="1">نعم</option>
                            </select>
                            <small class="text-danger" id="error_edit_is_admin"></small>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">حفظ</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- PASSWORD CONFIRMATION Modal BEFORE DELETE -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تأكيد الحذف</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>أدخل كلمة المرور لتأكيد الحذف:</p>
                    <input type="password" id="adminPassword" class="form-control" placeholder="كلمة المرور">
                    <input type="hidden" id="deleteUserId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">تأكيد الحذف</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let currentPage = 1;

        function loadUsers(page = 1) {
            $.ajax({
                url: '{{ route('admin.users.index') }}?page=' + page,
                method: 'GET',
                success: function(response) {
                    let html = '';
                    response.data.forEach(user => {
                        html += `
                    <div class="col-md-4 mt-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center">
                                <h5>${user.name}</h5>
                                <p class="text-muted">${user.email}</p>
                                <p>${user.is_admin == 1 ? 'مدير' : 'مستخدم عادي'}</p>
                            </div>
                            <div class="card-footer d-flex justify-content-center gap-3">
                                <button class="btn btn-sm btn-warning edit-btn" data-id="${user.id}">تعديل</button>
                                <button class="btn btn-sm btn-danger delete-btn" data-id="${user.id}">حذف</button>
                            </div>
                        </div>
                    </div>
                `;
                    });
                    $('#users-list').html(html);

                    // الباجينيشن
                    let paginationHtml = '';
                    for (let i = 1; i <= response.last_page; i++) {
                        paginationHtml +=
                            `<button class="btn btn-sm ${i === response.current_page ? 'btn-primary' : 'btn-light'} mx-1 page-btn" data-page="${i}">${i}</button>`;
                    }
                    $('#pagination').html(paginationHtml);
                },
                error: function() {
                    alert('حدث خطأ أثناء جلب المستخدمين');
                }
            });
        }

        // تغيير الصفحة
        $(document).on('click', '.page-btn', function() {
            let page = $(this).data('page');
            currentPage = page;
            loadUsers(page);
        });

        // فتح المودال وتعبئته
        $(document).on('click', '.edit-btn', function() {
            let id = $(this).data('id');
            let url = '{{ url('admin/users') }}/' + id;

            $.get(url, function(user) {
                // حط البيانات في الفورم
                $('#edit_user_id').val(user.id);
                $('#edit_name').val(user.name);
                $('#edit_email').val(user.email);
                $('#edit_role').val(user.role_id);
                // هنا بنضبط السلكت حسب القيمة
                $('#edit_is_admin').val(user.is_admin);

                // افتح المودال
                $('#editUserModal').modal('show');
            });
        });


        // تحديث المستخدم
        $('#editUserForm').submit(function(e) {
            e.preventDefault();
            let id = $('#edit_user_id').val();
            let url = '{{ url('admin/users') }}/' + id;
            let data = $(this).serialize();

            // إزالة الأخطاء السابقة
            $('#editUserForm .text-danger').remove();
            $('#editUserForm .is-invalid').removeClass('is-invalid');

            $.ajax({
                url: url,
                method: 'POST', // نرسل POST مع _method=PUT في البيانات
                data: data,
                success: function() {
                    $('#editUserModal').modal('hide');
                    loadUsers(currentPage);
                    showAlert('success', 'تم تعديل بيانات المستخدم بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) { // أخطاء التحقق من الصحة
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(field, messages) {
                            let input = $('#editUserForm').find('[name="' + field + '"]');
                            input.addClass('is-invalid');
                            input.after('<div class="text-danger mt-1">' + messages[0] +
                                '</div>');
                        });
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });


        // حذف المستخدم
        // $(document).on('click', '.delete-btn', function() {
        //     if (!confirm('هل أنت متأكد من الحذف؟')) return;

        //     let id = $(this).data('id');
        //     let url = '{{ url('admin/users') }}/' + id;

        //     $.ajax({
        //         url: url,
        //         method: 'DELETE',
        //         success: function() {
        //             loadUsers(currentPage); // ← تصحيح هنا
        //             showAlert('success', 'تم حذف المستخدم.');
        //         },
        //         error: function(xhr) {
        //             showAlert('danger', 'حدث خطأ أثناء الحذف.');
        //         }
        //     });
        // });



        let deleteId = null;

        // لما يضغط على زرار الحذف
        $(document).on('click', '.delete-btn', function() {
            deleteId = $(this).data('id');
            $('#deleteUserId').val(deleteId);
            $('#confirmDeleteModal').modal('show');
        });

        // لما يضغط على "تأكيد الحذف"
        $('#confirmDeleteBtn').click(function() {
            let id = $('#deleteUserId').val();
            let password = $('#adminPassword').val();
            let url = '{{ url('admin/users') }}/' + id;

            $.ajax({
                url: url,
                method: 'DELETE',
                data: {
                    password: password,
                    _token: '{{ csrf_token() }}'
                },
                success: function(res) {
                    if (res.status) {
                        $('#confirmDeleteModal').modal('hide');
                        loadUsers(currentPage);
                        showAlert('success', res.message);
                    } else {
                        showAlert('danger', res.error);
                    }
                },
                error: function(xhr) {
                    showAlert('danger', xhr.responseJSON?.error || 'حدث خطأ أثناء الحذف.');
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

        // أول تحميل
        loadUsers();
    </script>
@endpush
