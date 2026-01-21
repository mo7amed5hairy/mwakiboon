@extends('layouts.admin.master')





@section('title', 'Clinic Dashboard')



<style>
    .bi-building::before {
        color: azure !important;
    }
</style>

@section('content')
    <div class="d-flex">
        @include('layouts.admin.widgets.sidebar')

        <div class="flex-grow-1">
            @include('layouts.admin.widgets.navbar')

            <div class="container py-4">
                {{-- زر إضافة عيادة جديدة --}}
                <div class="mb-3 text-end">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createClinicModal">
                        <i class="bi bi-plus-lg"></i> إضافة عيادة جديدة
                    </button>
                </div>


                <div id="alert-placeholder" class="mb-3"></div>


                <div class="row g-4" id="clinicsContainer"></div>
                <div id="pagination" dir="ltr" class="mt-4 text-center"></div>




            </div>
        </div>
    </div>

    {{-- مودال إضافة عيادة جديدة --}}
    <div class="modal fade" id="createClinicModal" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-xl">
            <form id="createClinicForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة عيادة جديدة</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">اسم العيادة</label>
                                    <input type="text" name="clinic_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">الوصف</label>
                                    <textarea name="description" class="form-control"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">العنوان</label>
                                    <input type="text" name="address" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="text" name="mobile" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">التخصصات</label>
                                    <select name="specializations[]" class="select2" multiple required>
                                        @foreach ($main_specilizations as $spec)
                                            <option value="{{ $spec->id }}">{{ $spec->specilization_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">العملة</label>
                                    <select name="currency_id" class="select2"  required>
                                        @foreach ($currencies as $currency)
                                            <option value="{{ $currency->id }}">{{ $currency->currency_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">اسم الموظف</label>
                                    <input type="text" name="employee_name" class="form-control" placeholder="موظف مؤقت">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">الجنس</label>
                                    <select name="employee_gender" class="form-select">
                                        <option value="">اختر الجنس</option>
                                        <option value="male">ذكر</option>
                                        <option value="female">أنثى</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">وقت بداية الدوام</label>
                                    <input type="time" name="duty_start_date" class="form-control" value="09:00">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">وقت نهاية الدوام</label>
                                    <input type="time" name="duty_end_date" class="form-control" value="23:00">
                                </div>
                            </div>
                        </div>


                        {{-- اختيار الصلاحيات الرئيسية --}}
                        <div class="mb-3">
                            <label class="form-label">الصلاحيات الرئيسية</label>
                            <div class="container">
                                <div class="row">
                                    @php
                                        $perRow = 4;
                                        $count = 0;
                                    @endphp

                                    @foreach ($permissions as $perm)
                                        <div class="col-md-{{ 12 / $perRow }} mb-2">
                                            <div class="form-check">
                                                <label class="form-check-label" for="perm_{{ $perm->id }}">
                                                    {{ $perm->ar }}
                                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                                        value="{{ $perm->id }}" id="perm_{{ $perm->id }}">
                                                </label>
                                            </div>
                                        </div>

                                        @php $count++; @endphp
                                        @if ($count % $perRow == 0)
                                </div>
                                <div class="row">
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>





                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إضافة العيادة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    {{-- مودال تعديل عيادة --}}
    <div class="modal fade" id="editClinicModal" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-xl">
            <form id="editClinicForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="clinic_id" id="editClinicId">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل العيادة</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">

                        <!-- بيانات العيادة -->
                        <div class="mb-3">
                            <label class="form-label">اسم العيادة</label>
                            <input type="text" name="clinic_name" id="editClinicName" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea name="description" id="editClinicDescription" class="form-control"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">العنوان</label>
                            <input type="text" name="address" id="editClinicAddress" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">رقم الجوال</label>
                            <input type="text" name="mobile" id="editClinicMobile" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">التخصصات</label>
                            <select name="specializations[]" id="editClinicSpecializations" class="select2" multiple
                                required>
                                @foreach ($main_specilizations as $spec)
                                    <option value="{{ $spec->id }}">{{ $spec->specilization_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">العملة</label>
                            <select name="currency_id" id="editCurrency" class="select2" 
                                required>
                         @foreach ($currencies as $currency)
                        <option value="{{ $currency->id }}">{{ $currency->currency_name }}</option>
                         @endforeach
                            </select>
                        </div>

                        <!-- بيانات الموظف -->
                        <div class="mb-3">
                            <label class="form-label">اسم الموظف</label>
                            <input type="text" name="employee_name" id="editEmployeeName" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الجنس</label>
                            <select name="employee_gender" id="editEmployeeGender" class="form-select">
                                <option value="">اختر الجنس</option>
                                <option value="male">ذكر</option>
                                <option value="female">أنثى</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">وقت بداية الدوام</label>
                            <input type="time" name="duty_start_date" id="editDutyStart" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">وقت نهاية الدوام</label>
                            <input type="time" name="duty_end_date" id="editDutyEnd" class="form-control">
                        </div>

                        <!-- الصلاحيات الرئيسية -->
                        <div class="mb-3">
                            <label class="form-label">الصلاحيات الرئيسية</label>
                            <div class="container">
                                <div class="row">
                                    @php
                                        $perRow = 4;
                                        $count = 0;
                                    @endphp
                                    @foreach ($permissions as $perm)
                                        <div class="col-md-{{ 12 / $perRow }} mb-2">
                                            <div class="form-check">
                                                <label class="form-check-label" for="editPerm_{{ $perm->id }}">
                                                    {{ $perm->ar }}
                                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                                        value="{{ $perm->id }}" id="editPerm_{{ $perm->id }}">
                                                </label>
                                            </div>
                                        </div>
                                        @php $count++; @endphp
                                        @if ($count % $perRow == 0)
                                </div>
                                <div class="row">
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">تحديث العيادة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>



    <!-- Modal لتأكيد الحذف/التوقيف -->
    <div class="modal fade" id="confirmActionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تأكيد العملية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmActionText">أدخل كلمة المرور لتأكيد العملية:</p>
                    <input type="password" id="adminPassword" class="form-control" placeholder="كلمة المرور">
                    <input type="hidden" id="actionItemId">
                    <input type="hidden" id="actionItemUrl">
                    <input type="hidden" id="actionType">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-danger" id="confirmActionBtn">تأكيد</button>
                </div>
            </div>
        </div>
    </div>


    {{-- JS لإرسال البيانات بالـ AJAX --}}

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- CSS الخاص بـ Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- JS الخاص بـ Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


    <script>
        function loadClinics(page = 1) {
            $.ajax({
                url: "{{ route('admin.clinics.fetch') }}?page=" + page,
                method: 'GET',
                success: function(response) {
                    let html = '';
                    response.data.forEach(clinic => {
                        html += `
<div class="col-md-4 clinic-card" data-id="${clinic.id}">
    <div class="login-card shadow-sm border-0">
        <div class="card-body text-center">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 4rem; height: 4rem; border-radius: 0.75rem; background: linear-gradient(141deg, #b2f7ff, #48a3ad);">
                <i class="bi bi-building" style="color: #00acc1; font-size: 2.5rem;"></i>
            </div>
            <h5 class="card-title">${clinic.clinic_name}</h5>
            <p class="text-muted">${clinic.address || ''}</p>
        </div>
        <div class="card-footer d-flex justify-content-center gap-3">
            <!-- تعديل -->
            <button class="btn btn-sm btn-warning edit-btn" 
                data-id="${clinic.id}" 
                data-name="${clinic.clinic_name}"
                data-description="${clinic.description || ''}"
                data-address="${clinic.address || ''}"
                data-mobile="${clinic.mobile || ''}"
                title="تعديل"
                style="background: linear-gradient(141deg, #b2f7ff, #48a3ad); color: #223b3f; border:none; width:36px; height:36px;">
                <i class="bi bi-pencil-square"></i>
            </button>

    <!-- Soft Delete -->
<button class="btn btn-sm btn-secondary delete-btn" 
    data-id="${clinic.id}" 
    data-url="{{ route('admin.clinics.softDelete', ':id') }}"
    data-action="soft"
    title="توقيف"
    style="background: linear-gradient(141deg, #b2f7ff, #999); color:#223b3f; border:none; width:36px; height:36px;">
    <i class="bi bi-pause-circle"></i>
</button>

<!-- Force Delete -->
<button class="btn btn-sm btn-danger delete-btn" 
    data-id="${clinic.id}" 
    data-url="{{ route('admin.clinics.delete', ':id') }}"
    data-action="force"
    title="حذف نهائي"
    style="background: linear-gradient(141deg, #0000004d, #f10303); color:#fff; border:none; width:36px; height:36px;">
    <i class="bi bi-trash-fill"></i>
</button>

          <!-- 🔄 زرار إعادة تفعيل العيادة -->
            <button class="btn btn-sm btn-success restore-btn" 
                data-id="${clinic.id}" 
                data-url="{{ route('admin.clinics.restore', ':id') }}"
                title="إعادة تفعيل"
                style="background: linear-gradient(141deg, #b2f7ff, #4caf50); color:#223b3f; border:none; width:36px; height:36px;">
                <i class="bi bi-play-circle"></i>
            </button>


        </div>
    </div>
</div>`;

                    });

                    $('#clinicsContainer').html(html);

                    // ====== الباجينيشن ======
                    let paginationHtml = '';
                    response.links.forEach(link => {
                        if (link.url) {
                            paginationHtml +=
                                `<span data-page="${link.url.split('page=')[1]}" class="pagination-link ${link.active ? 'active bg-dark text-white' : ''}" style="cursor:pointer; padding:5px 10px; margin:0 2px; border:1px solid #ccc; border-radius:5px;">${link.label}</span>`;
                        } else {
                            paginationHtml +=
                                `<span style="padding:5px 10px; margin:0 2px; color:#999;">${link.label}</span>`;
                        }
                    });
                    $('#pagination').html(paginationHtml);
                },
                error: function(xhr) {
                    console.error('Error loading clinics:', xhr);
                }
            });
        }

        $(document).ready(function() {
            loadClinics();

            // لما يضغط على رقم صفحة
            $('#pagination').on('click', '.pagination-link', function() {
                let page = $(this).data('page');
                loadClinics(page);
            });
        });
    </script>

    <script>
        $('#createClinicForm').submit(function(e) {
            e.preventDefault();
            let formData = $(this).serialize();

            $.ajax({
                url: "{{ route('admin.clinics.store') }}",
                method: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                },
                success: function(response) {
                    if (response.status) {
                        $('#createClinicModal').modal('hide');
                        showAlert('success', response.message);
                        loadClinics(); // لإعادة تحميل الصفحة بعد الإضافة
                    } else {
                        showAlert('error', response.message || 'حدث خطأ.');
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseJSON || xhr);
                    let message = 'حدث خطأ أثناء إضافة العيادة.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    }
                    showAlert('error', message);
                }
            });
        });
    </script>



    <script>
        $(document).ready(function() {

            // تهيئة Select2
            $('#editClinicSpecializations').select2({
                width: '100%',
                dropdownParent: $('#editClinicModal')
            });


    // تهيئة Select2
        $('#editCurrency').select2({
            width: '100%',
            dropdownParent: $('#editClinicModal')
        });

            $(document).on('click', '.edit-btn', function() {
                let clinicId = $(this).data('id');
                let url = "{{ route('admin.clinics.show', ':id') }}".replace(':id', clinicId);

                $.ajax({
                    url: url,
                    method: 'GET',
                    success: function(response) {
                        let clinic = response.clinic;
                        let employee = response.main_employee || {};

                        // تعبئة بيانات العيادة
                        $('#editClinicId').val(clinic.id);
                        $('#editClinicName').val(clinic.clinic_name);
                        $('#editClinicDescription').val(clinic.description);
                        $('#editClinicAddress').val(clinic.address);
                        $('#editClinicMobile').val(clinic.mobile);

                        // تعبئة التخصصات
                        let specIds = clinic.specializations ? clinic.specializations.map(s => s
                            .main_specilization_id.toString()) : [];
                        $('#editClinicSpecializations').val(specIds).trigger('change');
                        
                        // تعبئة العملة
                        let currencyId = clinic.currency_id ? clinic.currency_id.toString() : null;
                        $('#editCurrency').val(currencyId).trigger('change');

                        // تعبئة بيانات الموظف
                        $('#editEmployeeName').val(employee.name || '');
                        $('#editEmployeeGender').val(employee.gender || '');
                        $('#editDutyStart').val(employee.duty_start_date || '');
                        $('#editDutyEnd').val(employee.duty_end_date || '');

                        // إعادة تعيين الصلاحيات
                        $('input[name="permissions[]"]').prop('checked', false);

                        // تحديد الصلاحيات الموجودة للموظف
                        if (employee.permissions && Array.isArray(employee.permissions)) {
                            employee.permissions.forEach(p => {
                                let checkbox = document.getElementById(
                                    `editPerm_${p.permission_id}`);
                                if (checkbox) {
                                    checkbox.checked = p.status == 1; 
                                    // ✅ التشيك بناءً على الحالة
                                }
                            });
                        }


                        // عرض المودال بعد تعبئة البيانات
                        $('#editClinicModal').modal('show');
                    },
                    error: function(xhr) {
                        console.error(xhr.responseJSON || xhr);
                        showAlert('error', 'فشل جلب بيانات العيادة.');
                    }
                });
            });



        });






        // إرسال تعديل العيادة
        $('#editClinicForm').submit(function(e) {
            e.preventDefault();
            let clinicId = $('#editClinicId').val();
            let formData = $(this).serialize(); // يتضمن _method=PUT و _token

            // نستخدم اسم الراوت
            let url = "{{ route('admin.clinics.update', ':id') }}".replace(':id', clinicId);

            $.ajax({
                url: url,
                type: 'POST', // POST مع _method=PUT
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                },
                success: function(response) {
                    if (response.status) {
                        $('#editClinicModal').modal('hide');
                        showAlert('success', response.message);
                        loadClinics(); // إعادة تحميل الكروت
                    } else {
                        showAlert('error', response.message || 'حدث خطأ.');
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseJSON || xhr);
                    let message = 'حدث خطأ أثناء تعديل العيادة.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    }
                    showAlert('error', message);
                }
            });
        });
    </script>


    <script>
        // الحذف والتوقيف
        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            let url = $(this).data('url').replace(':id', id);
            let action = $(this).data('action');

            // نخزن البيانات في المودال
            $('#actionItemId').val(id);
            $('#actionItemUrl').val(url);
            $('#actionType').val(action);
            $('#confirmActionText').text(action === 'soft' ?
                'هل أنت متأكد من توقيف العيادة؟ أدخل كلمة المرور:' :
                'هل أنت متأكد من حذف العيادة نهائيًا؟ أدخل كلمة المرور:'
            );

            $('#adminPassword').val(''); // تفريغ الباسورد
            $('#confirmActionModal').modal('show');
        });

        // لما يضغط على "تأكيد" داخل المودال
        $('#confirmActionBtn').click(function() {
            let id = $('#actionItemId').val();
            let url = $('#actionItemUrl').val();
            let action = $('#actionType').val();
            let password = $('#adminPassword').val();

            $.ajax({
                url: url,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    password: password
                },
                success: function(response) {
                    if (response.status) {
                        $('#confirmActionModal').modal('hide');
                        showAlert('success', response.message);
                        loadClinics();
                    } else {
                        showAlert('error', response.message || 'كلمة المرور غير صحيحة أو حدث خطأ.');
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseJSON || xhr);
                    showAlert('error', 'حدث خطأ أثناء العملية.');
                }
            });
        });
    </script>
    
    
    <script>
    // 🔄 إعادة تفعيل العيادة
    $(document).on('click', '.restore-btn', function() {
        let id = $(this).data('id');
        let url = $(this).data('url').replace(':id', id);

        // نخزن البيانات في المودال
        $('#actionItemId').val(id);
        $('#actionItemUrl').val(url);
        $('#actionType').val('restore'); // نوع العملية

        $('#confirmActionText').text('هل أنت متأكد من إعادة تفعيل العيادة؟ أدخل كلمة المرور:');
        $('#adminPassword').val(''); // تفريغ الباسورد
        $('#confirmActionModal').modal('show');
    });

    // زرار تأكيد داخل المودال (نفس اللي عندك)
    $('#confirmActionBtn').click(function() {
        let id = $('#actionItemId').val();
        let url = $('#actionItemUrl').val();
        let action = $('#actionType').val();
        let password = $('#adminPassword').val();

        // نحدد الميثود بناءً على نوع العملية
        let method = 'DELETE';
        if (action === 'restore') {
            method = 'POST';
        }

        $.ajax({
            url: url,
            method: method,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                password: password
            },
            success: function(response) {
                if (response.status) {
                    $('#confirmActionModal').modal('hide');
                    showAlert('success', response.message);
                    loadClinics();
                } else {
                    showAlert('error', response.message || 'كلمة المرور غير صحيحة أو حدث خطأ.');
                }
            },
            error: function(xhr) {
                console.error(xhr.responseJSON || xhr);
                showAlert('error', 'حدث خطأ أثناء العملية.');
            }
        });
    });
</script>





    <script>
        // دالة التنبيهات
        function showAlert(type, message) {
            $('#alert-placeholder').html(`
                <div class="alert alert-${type} alert-dismissible fade show">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
        }
    </script>

@endsection
