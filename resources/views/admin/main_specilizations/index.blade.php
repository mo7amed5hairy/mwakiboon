@extends('layouts.admin.master')

@section('title', 'التخصصات الرئيسية')

@section('content')
<div class="d-flex">
    @include('layouts.admin.widgets.sidebar')

    <div class="flex-grow-1">
        @include('layouts.admin.widgets.navbar')

        <div class="container py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>التخصصات الرئيسية</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addspecilizationModal">
                    <i class="bi bi-plus-lg"></i> إضافة تخصص جديد
                </button>
            </div>

            <div id="alert-placeholder"></div>

            <div class="row g-4" id="specilizations-list">
                {{-- هنا هيتعرض كل التخصصات --}}
            </div>
        </div>
    </div>
</div>

{{-- مودال إضافة تخصص رئيسي --}}
<div class="modal fade" id="addspecilizationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addspecilizationForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة تخصص رئيسي جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="specilization_name" class="form-label">اسم التخصص</label>
                        <input type="text" class="form-control" id="specilization_name" name="specilization_name" required>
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

{{-- مودال تعديل تخصص رئيسي (سيتم ملؤه ديناميكياً) --}}
<div class="modal fade" id="editspecilizationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editspecilizationForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="specilization_id" id="edit_specilization_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل التخصص</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_specilization_name" class="form-label">اسم التخصص</label>
                        <input type="text" class="form-control" id="edit_specilization_name" name="specilization_name" required>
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
    function loadspecilizations() {
        $.ajax({
            url: '{{ route("admin.specilizations.fetch") }}', // جلب الصفحة (لو أرجعت json من Controller لازم تعدل)
            method: 'GET',
            success: function(specilizations) {
                let html = '';
                specilizations.forEach(dept => {
                    html += `
                    <div class="col-md-4">
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center">
                                <h5 class="card-title">${dept.specilization_name}</h5>
                            </div>
                            <div class="card-footer d-flex justify-content-center gap-3">
                                <button class="btn btn-sm btn-warning edit-btn" data-id="${dept.id}" data-name="${dept.specilization_name}" title="تعديل">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button class="btn btn-sm btn-danger delete-btn" data-id="${dept.id}" title="حذف">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </div>
                        </div>
                    </div>`;
                });
                $('#specilizations-list').html(html);
            },
            error: function(xhr) {
                alert('حدث خطأ أثناء جلب البيانات.');
            }
        });
    }

    $(document).ready(function() {
        loadspecilizations();

        // إضافة تخصص جديد
        $('#addspecilizationForm').submit(function(e) {
            e.preventDefault();
            let form = $(this);
            let url = '{{ route("admin.main-specilizations.store") }}';

            form.find('input').removeClass('is-invalid');
            form.find('.invalid-feedback').text('');

            $.ajax({
                url: url,
                method: 'POST',
                data: form.serialize(),
                success: function(response) {
                    $('#addspecilizationModal').modal('hide');
                    form.trigger('reset');
                    loadspecilizations();
                    showAlert('success', 'تمت إضافة التخصص بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        if (errors.specilization_name) {
                            $('#specilization_name').addClass('is-invalid');
                            $('#specilization_name').next('.invalid-feedback').text(errors.specilization_name[0]);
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
            $('#edit_specilization_id').val(id);
            $('#edit_specilization_name').val(name);
            $('#editspecilizationModal').modal('show');
            $('#editspecilizationForm input').removeClass('is-invalid');
            $('#editspecilizationForm .invalid-feedback').text('');
        });

        // تحديث التخصص
        $('#editspecilizationForm').submit(function(e) {
            e.preventDefault();
            let id = $('#edit_specilization_id').val();
            let url = '{{ url("admin/main-specilizations") }}/' + id; // لأن route() لا يقبل باراميتر id هنا بسهولة في Blade مع JS
            let data = $(this).serialize();

            $('#editspecilizationForm input').removeClass('is-invalid');
            $('#editspecilizationForm .invalid-feedback').text('');

            $.ajax({
                url: url,
                method: 'PUT',
                data: data,
                success: function(response) {
                    $('#editspecilizationModal').modal('hide');
                    loadspecilizations();
                    showAlert('success', 'تم تحديث التخصص بنجاح.');
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        if (errors.specilization_name) {
                            $('#edit_specilization_name').addClass('is-invalid');
                            $('#edit_specilization_name').next('.invalid-feedback').text(errors.specilization_name[0]);
                        }
                    } else if (xhr.status === 404) {
                        showAlert('danger', 'التخصص غير موجود.');
                    } else {
                        showAlert('danger', 'حدث خطأ غير متوقع.');
                    }
                }
            });
        });

        // حذف التخصص
        $(document).on('click', '.delete-btn', function() {
            if (!confirm('هل أنت متأكد من حذف هذا التخصص؟')) return;

            let id = $(this).data('id');
            let url = '{{ url("admin/main-specilizations") }}/' + id;

            $.ajax({
                url: url,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    loadspecilizations();
                    showAlert('success', 'تم حذف التخصص بنجاح.');
                },
                error: function() {
                    showAlert('danger', 'حدث خطأ أثناء حذف التخصص.');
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

