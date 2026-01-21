@extends('layouts.admin.master')

@section('title', 'الصلاحيات الرئيسية للموظفين')

@section('content')
    <div class="d-flex">
        @include('layouts.admin.widgets.sidebar')

        <div class="flex-grow-1 p-3">
            <h4>إدارة الصلاحيات الرئيسية للموظفين</h4>

            <table class="table table-bordered text-center">
                <thead>
                    <tr>
                        <th>الموظف</th>
                        <th>عدد الصلاحيات</th>
                        <th>تعديل / حذف</th>
                    </tr>
                </thead>
                <tbody id="permissionsTableBody">
                    <!-- الصفوف هتيجي هنا -->
                </tbody>
            </table>

            <!-- الباجيناشن تحت الجدول -->
            <nav>
                <ul class="pagination justify-content-center" id="paginationLinks"></ul>
            </nav>
        </div>

    </div>



    <!-- تعديل الصلاحيات -->
    <!-- مودال تعديل صلاحيات الموظف -->
    <div class="modal fade" id="editPermissionsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form id="editPermissionsForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_employee_id" name="employee_id">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل صلاحيات الموظف</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body" id="permissionsCheckboxList">
                        <!-- هنا هيتحمل كل الـ checkboxes dynamically -->
                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">حفظ</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    let currentPage = 1;

    function loadPermissions(page = 1) {
        $.get("{{ route('admin.employee-main-permissions.fetch') }}", {
            page
        }, function(response) {
            let tbody = '';
            response.data.forEach(emp => {
                tbody += `
                <tr>
                    <td>${emp.employee_name}</td>
                    <td>${emp.permission_id}</td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="showEditPermissions(${emp.employee_id})">تعديل</button>
                    </td>
                </tr>
            `;
            });
            $('#permissionsTableBody').html(tbody);

            // بناء أزرار التصفح
            let pagination = '';
            response.links.forEach(link => {
                pagination += `<li class="page-item ${link.active ? 'active' : ''}">
                <a class="page-link" href="#" onclick="loadPermissions(${link.url ? new URL(link.url).searchParams.get('page') : currentPage})">
                    ${link.label}
                </a>
            </li>`;
            });
            $('#paginationLinks').html(pagination);
        });
    }

    function showEditPermissions(employeeId) {
        let url = "{{ route('admin.emp.showEditPermissions', ['employeeId' => '__EMP_ID__']) }}";
        url = url.replace('__EMP_ID__', employeeId);

        $.get(url, function(response) {
            $('#edit_employee_id').val(response.employee.id);

            const groupsPerRow = 6; // عدد المجموعات في كل صف
            let checkboxes = '<div class="container"><div class="row">';

            response.all_permissions.forEach((perm, index) => {
                let checked = response.employee_permissions.includes(perm.id) ? 'checked' : '';
                checkboxes += `
                <div class="col-md-${12 / groupsPerRow} mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permission_ids[]" value="${perm.id}" ${checked}>
                        <label class="form-check-label">${perm.permission_name.ar}</label>
                    </div>
                </div>
            `;
                if ((index + 1) % groupsPerRow === 0 && (index + 1) !== response.all_permissions
                    .length) {
                    checkboxes += '</div><div class="row">';
                }
            });

            checkboxes += '</div></div>';
            $('#permissionsCheckboxList').html(checkboxes);

            let editModal = new bootstrap.Modal(document.getElementById('editPermissionsModal'));
            editModal.show();
        });
    }



$('#editPermissionsForm').submit(function(e) {
    e.preventDefault();

    let employeeId = $('#edit_employee_id').val();
    let url = "{{ route('admin.employee-main-permissions.update', ['employeeId' => '__EMP_ID__']) }}";
    url = url.replace('__EMP_ID__', employeeId);

    $.ajax({
        url: url,
        method: 'POST',
        data: $(this).serialize(),
        headers: { 'X-CSRF-TOKEN': $('input[name="_token"]').val() },
        success: function(response) {
            bootstrap.Modal.getInstance(document.getElementById('editPermissionsModal')).hide();
            if(typeof loadPermissions === 'function') loadPermissions(currentPage);
            if(typeof showAlert === 'function') showAlert('success', response.message);
        },
        error: function(xhr) {
            let message = xhr.responseJSON?.message || 'حدث خطأ';
            if(typeof showAlert === 'function') showAlert('error', message);
        }
    });
});








    function deletePermissions(employeeId) {
        if (confirm('هل أنت متأكد من حذف جميع الصلاحيات لهذا الموظف؟')) {
            $.ajax({
                url: `/admin/employee-main-permissions/${employeeId}`,
                method: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: '{{ csrf_token() }}'
                },
                success: function() {
                    loadPermissions(currentPage);
                    showAlert('success', 'تم حذف الصلاحيات.');
                }
            });
        }
    }

    $(document).ready(function() {
        loadPermissions();
    });
</script>
