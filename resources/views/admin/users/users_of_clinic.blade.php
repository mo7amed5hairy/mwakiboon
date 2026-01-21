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
                {{-- رسائل التنبيه --}}
                <div id="alert-placeholder"></div>

                <div class="row">
                    <div id="usersContainer">
                        <div class="row" id="cardsRow">
                            @foreach ($users as $index => $user)
                                <div class="col-md-4 mb-3" id="card-{{ $user->id }}">
                                    <div class="card shadow-sm h-100">
                                        <div class="card-body text-center">
                                            <h5 class="card-title">{{ $user->name }}</h5>
                                            <p class="card-text text-muted">{{ $user->email }}</p>
                                            <span class="badge bg-{{ $user->is_admin ? 'primary' : 'secondary' }}">
                                                {{ $user->is_admin ? 'مدير' : 'مستخدم' }}
                                            </span>
                                        </div>
                                        <div class="card-footer d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-warning edit-btn" data-id="{{ $user->id }}"
                                                data-name="{{ $user->name }}" data-email="{{ $user->email }}"
                                                data-admin="{{ $user->is_admin }}" data-bs-toggle="modal"
                                                data-bs-target="#editUserModal">
                                                تعديل
                                            </button>

                                            <button class="btn btn-sm btn-danger delete-btn" data-id="{{ $user->id }}">
                                                حذف
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    </div>
                </div>
                <div id="paginationLinks">
                    {!! $users->links() !!}
                </div>
            </div>

            {{-- مودال تعديل --}}
            <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form id="editUserForm">
                        @csrf
                        @method('PUT')
                        <input type="hidden" id="edit_id" name="id">

                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تعديل المستخدم</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">الاسم</label>
                                    <input type="text" id="edit_name" name="name" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">البريد الإلكتروني</label>
                                    <input type="email" id="edit_email" name="email" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور (اختياري)</label>
                                    <input type="password" name="password" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">النوع</label>
                                    <select id="edit_is_admin" name="is_admin" class="form-select">
                                        <option value="0">مستخدم عادي</option>
                                        <option value="1">مدير</option>
                                    </select>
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
            
                    
          <!-- مودال حذف المستخدم -->
        <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form id="deleteUserForm">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" id="delete_id" name="id">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">تأكيد حذف المستخدم</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>أدخل كلمة المرور لتأكيد الحذف</label>
                                <input type="password" id="delete_password" name="password" class="form-control" required>
                                <div id="delete-error" class="text-danger mt-2"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-danger">حذف</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>



        @endsection



        {{-- JS لإرسال البيانات بالـ AJAX --}}

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

        <!-- CSS الخاص بـ Select2 -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

        <!-- JS الخاص بـ Select2 -->
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


        <script>
            $(document).ready(function() {
                // التعامل مع الضغط على روابط الباجينيشن
                $(document).on("click", "#paginationLinks a", function(e) {
                    e.preventDefault();
                    let url = $(this).attr("href");

                    $.ajax({
                        url: url,
                        type: "GET",
                        success: function(data) {
                            // هنفترض ان الكنترولر بيرجع نفس الـ Blade كامل
                            // فنستخرج منه الكروت والباجينيشن فقط
                            let newCards = $(data).find("#cardsRow").html();
                            let newPagination = $(data).find("#paginationLinks").html();

                            $("#cardsRow").html(newCards);
                            $("#paginationLinks").html(newPagination);
                        },
                        error: function() {
                            alert("تعذر تحميل الصفحة");
                        }
                    });
                });
            });
        </script>

        <script>
            $(document).ready(function() {
                // تعبئة المودال عند الضغط على تعديل
                $(".edit-btn").on("click", function() {
                    $("#edit_id").val($(this).data("id"));
                    $("#edit_name").val($(this).data("name"));
                    $("#edit_email").val($(this).data("email"));
                    $("#edit_is_admin").val($(this).data("admin"));
                });

                // تحديث المستخدم Ajax
                $("#editUserForm").on("submit", function(e) {
                    e.preventDefault();
                    let id = $("#edit_id").val();

                    $.ajax({
                        url: "{{ route('admin.users.update', ':id') }}".replace(':id', id),
                        method: "POST",
                        data: $(this).serialize() + "&_method=PUT",
                        success: function(res) {
                            location.reload(); // تحديث الكروت
                        },
                        error: function(err) {
                            alert("حدث خطأ أثناء التحديث");
                        }
                    });
                });

                // حذف المستخدم Ajax
       
  // عند الضغط على زر الحذف، افتح المودال
    $(".delete-btn").on("click", function() {
        let id = $(this).data("id");
        $("#delete_id").val(id);
        $("#delete_password").val('');
        $("#delete-error").text('');
        $("#deleteUserModal").modal('show');
    });

    // عند تأكيد الحذف داخل المودال
    $("#deleteUserForm").on("submit", function(e) {
        e.preventDefault();
        let id = $("#delete_id").val();
        let password = $("#delete_password").val();

        $.ajax({
            url: "{{ route('admin.users.destroy', ':id') }}".replace(':id', id),
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                _method: "DELETE",
                password: password
            },
            dataType: "json", // مهم جداً عشان jQuery يتوقع JSON
            success: function(res) {
                if(res.status){
                    $("#deleteUserModal").modal('hide');
                    $(`#card-${id}`).remove();
                    $("#alert-placeholder").html(`<div class="alert alert-success">تم حذف المستخدم بنجاح</div>`);
                }
            },
            error: function(xhr) {
                let msg = 'حدث خطأ أثناء الحذف';
                if(xhr.responseJSON && xhr.responseJSON.error){
                    msg = xhr.responseJSON.error;
                } else if(xhr.status === 403){
                    msg = 'كلمة المرور غير صحيحة';
                }
                $("#delete-error").text(msg);
            }
        });
    });

            });
        </script>
