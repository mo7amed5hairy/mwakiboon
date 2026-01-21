@extends('layouts.admin.master')

@section('title', 'اشتراكات العيادة')

@section('content')


<style>
    .card-body {
    flex: 1 1 auto;
    padding:var(--bs-card-spacer-y) var(--bs-card-spacer-x);
    color: var(--bs-card-color);
    box-shadow: 1px 1px 7px 1px #2078a142;
}
</style>
<div class="d-flex">
    @include('layouts.admin.widgets.sidebar')

    <div class="flex-grow-1">
        @include('layouts.admin.widgets.navbar')

        <div class="container py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>اشتراكات العيادة</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubscriptionModal">
                    <i class="bi bi-plus-lg"></i> إضافة اشتراك جديد
                </button>
            </div>

            <div id="alert-placeholder"></div>
            
            
            <!-- فلترة بالعيادة او بنوع الاشتراك -->
            <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">فلترة بالعيادة</label>
                <select id="filter_clinic" class="form-select">
                    <option value="">الكل</option>
                    @foreach($clinics as $clinic)
                        <option value="{{ $clinic->id }}">{{ $clinic->clinic_name }}</option>
                    @endforeach
                </select>
            </div>
        
            <div class="col-md-4">
                <label class="form-label">نوع الاشتراك</label>
                <select id="filter_type" class="form-select">
                    <option value="">الكل</option>
                    <option value="annual">سنوي</option>
                    <option value="permanent">دائم</option>
                </select>
            </div>
        
            <div class="col-md-4 d-flex align-items-end">
                <button class="btn btn-primary w-100" onclick="loadSubscriptions()">تطبيق الفلترة</button>
            </div>
        </div>
            <!-- فلترة بالعيادة او بنوع الاشتراك -->
        
        <hr>
        
        <div class="row" id="subscriptions-list"></div>
        <div class="text-center mt-3" id="pagination"></div>


            <div class="row g-4" id="subscriptions-list">
                {{-- هنا هتتعرض كل الاشتراكات --}}
            </div>
        </div>
    </div>
</div>

{{-- مودال إضافة اشتراك --}}
<div class="modal fade" dir="rtl" id="addSubscriptionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="addSubscriptionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة اشتراك جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                      
                <div class="col-md-12">
                    <label class="form-label">اختر العيادة</label>
                    <select name="clinic_id" class="form-select" required>
                        <option value="">اختر العيادة</option>
                        @foreach($clinics as $clinic)
                            <option value="{{ $clinic->id }}">{{ $clinic->clinic_name }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
                        <div class="col-md-6">
                            <label class="form-label">تاريخ البداية</label>
                            <input type="date" name="subscription_start_date" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">تاريخ النهاية</label>
                            <input type="date" name="subscription_end_date" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">نوع الاشتراك</label>
                            <select name="type" id="subscriptionType" class="form-select" required>
                                <option value="">اختر النوع</option>
                                <option value="annual">سنوي</option>
                                <option value="lifetime">دائم</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">مبلغ الاشتراك</label>
                            <input type="number" step="0.01" name="subscription_amount" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        {{-- خاص بالسنوي --}}
                        <div class="col-md-6 annual-field d-none">
                            <label class="form-label">مبلغ السيرفر</label>
                            <input type="number" step="0.01" name="server_fee" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>

                        {{-- خاص بالسنوي + الدائم --}}
                        <div class="col-md-6">
                            <label class="form-label">مبلغ الصيانة</label>
                            <input type="number" step="0.01" name="maintenance_fee" class="form-control">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">صورة العقد</label>
                            <input type="file" name="contract_image" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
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



<!-- مودال تعديل الاشتراك -->
<div class="modal fade" id="editSubscriptionModal" dir="rtl" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">تعديل الاشتراك</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="editSubscriptionForm">
          @csrf
          <input type="hidden" id="edit_id">

          <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label">اختر العيادة</label>
                <select name="clinic_id" id="edit_clinic_id" class="form-select" required>
                    <option value="">اختر العيادة</option>
                    @foreach($clinics as $clinic)
                        <option value="{{ $clinic->id }}">{{ $clinic->clinic_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">مبلغ الاشتراك</label>
              <input type="number" id="edit_subscription_amount" class="form-control" step="0.01">
            </div>

            <div class="col-md-6">
              <label class="form-label">مبلغ الصيانة</label>
              <input type="number" id="edit_maintenance_fee" class="form-control" step="0.01">
            </div>

            <div class="col-md-6">
              <label class="form-label">تاريخ النهاية</label>
              <input type="date" id="edit_subscription_end_date" class="form-control">
            </div>
            
            <div class="col-md-6 annual-field-edit d-none">
              <label class="form-label">مبلغ السيرفر</label>
              <input type="number" id="edit_server_fee" class="form-control" step="0.01">
            </div>


            <div class="col-md-6">
              <label class="form-label">نوع الاشتراك</label>
              <select id="edit_type"  class="form-select">
                <option value="annual">سنوي</option>
                <option value="lifetime">دائم</option>
              </select>
            </div>

            {{-- لو عايز ترفع صورة جديدة في التعديل، فك التعليق ده --}}
            {{--<div class="col-12">
                <label class="form-label">تحديث صورة العقد (اختياري)</label>
                <input type="file" id="edit_contract_image" class="form-control">
            </div>--}}
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        <button class="btn btn-primary" id="saveEditBtn">حفظ التعديل</button>
      </div>
    </div>
  </div>
</div>





@endsection

@push('scripts')


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    const storageUrl = '{{ asset("storage") }}';
    const indexUrl = '{{ route("admin.clinic_subscriptions.index") }}';
    const storeUrl = '{{ route("admin.clinic_subscriptions.store") }}';
    // قالب الروابط للتحديث والحذف (سنستبدل :id لاحقاً)
    const updateRouteTemplate = '{{ route("admin.clinic_subscriptions.update", ["id" => ":id"]) }}';
    const showUrlBase = '{{ url("admin/clinic-subscriptions") }}'; // GET show -> /admin/clinic-subscriptions/{id}
    const destroyRouteTemplate = '{{ route("admin.clinic_subscriptions.destroy", ["id" => ":id"]) }}';

    loadSubscriptions();

    // تغيير الحقول بناءً على نوع الاشتراك
    $('#subscriptionType').on('change', function() {
        if ($(this).val() === 'annual') {
            $('.annual-field').removeClass('d-none');
        } else {
            $('.annual-field').addClass('d-none');
        }
    });
    
    


function loadSubscriptions(page = 1) {
    $.ajax({
        url: `${indexUrl}?page=${page}`,
        method: 'GET',
        success: function (response) {
            if (!response.status) {
                showAlert('danger', 'حدث خطأ في تحميل البيانات.');
                return;
            }

            const data = response.data || [];
            const pagination = response.pagination || {};

            let html = '';
            if (data.length === 0) {
                html = `<div class="text-center text-muted py-4 w-100">لا توجد اشتراكات حالياً</div>`;
            } else {
                data.forEach(item => {
                    let typeLabel = item.type === 'annual' ? 'اشتراك سنوي' : 'اشتراك دائم';
                    let typeIcon = item.type === 'annual' ? 'bi-calendar3' : 'bi-infinity';

                    const formatDate = date => date ? new Date(date).toLocaleDateString('ar-EG') : '—';

                    html += `
                    <div class="col-md-4 p-1">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="bi bi-building text-primary fs-3 me-2"></i>
                                    <h5 class="mb-0">${item.clinic?.clinic_name ?? '—'}</h5>
                                </div>

                                <p class="mb-2"><i class="${typeIcon} text-info me-2"></i>
                                    <strong>نوع الاشتراك:</strong> ${typeLabel}
                                </p>

                                <p class="mb-2"><i class="bi bi-calendar-event me-2 text-secondary"></i>
                                    <strong>تاريخ البداية:</strong> ${formatDate(item.subscription_start_date)}
                                </p>

                                <p class="mb-2"><i class="bi bi-calendar2-check me-2 text-secondary"></i>
                                    <strong>تاريخ النهاية:</strong> ${formatDate(item.subscription_end_date)}
                                </p>

                                <p class="mb-2"><i class="bi bi-cash-coin me-2 text-success"></i>
                                    <strong>مبلغ الاشتراك:</strong> ${item.subscription_amount} ج.م
                                </p>

                                <p class="mb-2"><i class="bi bi-tools me-2 text-warning"></i>
                                    <strong>مبلغ الصيانة:</strong> ${item.maintenance_fee ?? 0} ج.م
                                </p>

                                ${item.type === 'annual'
                                    ? `<p class="mb-2"><i class="bi bi-hdd-network me-2 text-primary"></i>
                                        <strong>مبلغ السيرفر:</strong> ${item.server_fee ?? 0} ج.م
                                    </p>`
                                    : ''
                                }

                                <div class="d-flex justify-content-center gap-2 mt-3">
                                    <a href="${storageUrl}/${item.contract_image}" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-file-earmark-text"></i> عرض العقد
                                    </a>

                                    <button class="btn btn-sm btn-warning" onclick="editSubscription(${item.id})">
                                        <i class="bi bi-pencil-square"></i> تعديل
                                    </button>

                                    <button class="btn btn-sm btn-danger" onclick="deleteSubscription(${item.id})">
                                        <i class="bi bi-trash"></i> حذف
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>`;
                });
            }

            $('#subscriptions-list').html(html);

            // ===== الباجينيشن =====
            let paginationHtml = '';
            if (pagination.last_page > 1) {
                if (pagination.prev_page_url) {
                    paginationHtml += `<span data-page="${pagination.current_page - 1}" class="pagination-link btn btn-light btn-sm mx-1">السابق</span>`;
                }

                paginationHtml += `<span class="mx-2 text-muted">صفحة ${pagination.current_page} من ${pagination.last_page}</span>`;

                if (pagination.next_page_url) {
                    paginationHtml += `<span data-page="${pagination.current_page + 1}" class="pagination-link btn btn-light btn-sm mx-1">التالي</span>`;
                }
            }

            $('#pagination').html(paginationHtml);
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            showAlert('danger', 'حدث خطأ أثناء جلب البيانات.');
        }
    });
}

// تشغيل أول تحميل
$(document).ready(function () {
    loadSubscriptions();

    // عند الضغط على رقم الصفحة
    $('#pagination').on('click', '.pagination-link', function () {
        let page = $(this).data('page');
        loadSubscriptions(page);
    });
});
    







    // إضافة اشتراك جديد (ابقَ كما هو، استخدم storeUrl)
    $('#addSubscriptionForm').submit(function(e) {
        e.preventDefault();
        let formData = new FormData(this);

        $.ajax({
            url: storeUrl,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                // لو ال API بيرجع status = true
                if (res.status) {
                    $('#addSubscriptionModal').modal('hide');
                    $('#addSubscriptionForm')[0].reset();
                    // يمكنك إعادة تحميل الصفحة لو تحب:
                    // location.reload();
                    loadSubscriptions();
                    showAlert('success', 'تم إضافة الاشتراك بنجاح.');
                } else {
                    showAlert('danger', res.message || 'حدث خطأ.');
                }
            },
            error: function(xhr) {
                handleValidationErrors(xhr, $('#addSubscriptionForm'));
            }
        });
    });

   // ==========================================
// تعديل الاشتراك - جلب البيانات وفتح المودال
window.editSubscription = function(id) {
    const url = `${showUrlBase}/${id}`; // /admin/clinic-subscriptions/{id}
    $.ajax({
        url: url,
        method: 'GET',
        success: function(res) {
            if (!res.status) return showAlert('danger', 'لم يتم جلب بيانات الاشتراك.');
            
            const data = res.data;
            $('#edit_id').val(data.id);
            $('#edit_clinic_id').val(data.clinic_id);
            $('#edit_subscription_amount').val(data.subscription_amount);
            $('#edit_maintenance_fee').val(data.maintenance_fee);
            $('#edit_subscription_end_date').val(data.subscription_end_date ? data.subscription_end_date.split('T')[0] : '');
            $('#edit_type').val(data.type);
            $('#edit_server_fee').val(data.server_fee ?? '');

            // إظهار أو إخفاء خانة السيرفر بناءً على النوع الحالي
            toggleServerField(data.type);

            $('#editSubscriptionModal').modal('show');
        },
        error: function(xhr) {
            console.error(xhr.responseText);
            showAlert('danger', 'حدث خطأ أثناء جلب بيانات الاشتراك.');
        }
    });
};

// ==========================================
// التبديل التلقائي عند اختيار نوع اشتراك مختلف
$('#edit_type').on('change', function() {
    toggleServerField($(this).val());
});

// ==========================================
// دالة مساعدة لإظهار أو إخفاء حقل السيرفر
function toggleServerField(type) {
    if (type === 'annual') {
        $('.annual-field-edit').removeClass('d-none');
    } else {
        $('.annual-field-edit').addClass('d-none');
        $('#edit_server_fee').val(''); // امسح القيمة لو النوع مش سنوي
    }
}

// ==========================================
// حفظ التعديل
$('#saveEditBtn').on('click', function() {
    updateSubscription();
});

function updateSubscription() {
    const id = $('#edit_id').val();
    const updateUrl = updateRouteTemplate.replace(':id', id);

    const payload = {
        clinic_id: $('#edit_clinic_id').val(),
        subscription_amount: $('#edit_subscription_amount').val(),
        maintenance_fee: $('#edit_maintenance_fee').val(),
        subscription_end_date: $('#edit_subscription_end_date').val(),
        type: $('#edit_type').val(),
        server_fee: $('#edit_server_fee').val(), // 👈 تمت الإضافة هنا
        _token: '{{ csrf_token() }}'
    };

    $.ajax({
        url: updateUrl,
        method: 'POST', // عندك route POST للتحديث
        data: payload,
        success: function(res) {
            if (res.status) {
                $('#editSubscriptionModal').modal('hide');
                showAlert('success', 'تم تعديل الاشتراك بنجاح.');
                location.reload(); // إعادة تحميل الصفحة
            } else {
                showAlert('danger', res.message || 'حدث خطأ أثناء التحديث.');
            }
        },
        error: function(xhr) {
            console.error(xhr.responseText);
            if (xhr.status === 422) {
                showAlert('danger', 'خطأ في المدخلات، تحقق من الحقول.');
            } else {
                showAlert('danger', 'حدث خطأ أثناء التحديث.');
            }
        }
    });
}


    // حذف الاشتراك
    window.deleteSubscription = function(id) {
        if (!confirm('هل أنت متأكد من حذف هذا الاشتراك؟')) return;
        const delUrl = destroyRouteTemplate.replace(':id', id);

        $.ajax({
            url: delUrl,
            method: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                if (res.status) {
                    showAlert('success', 'تم حذف الاشتراك بنجاح.');
                    // إعادة تحميل الصفحة بعد الحذف
                    location.reload();
                } else {
                    showAlert('danger', res.message || 'حدث خطأ أثناء الحذف.');
                }
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                showAlert('danger', 'حدث خطأ أثناء الحذف.');
            }
        });
    };

    // تنبيهات
    function showAlert(type, message) {
        $('#alert-placeholder').html(`
            <div class="alert alert-${type} alert-dismissible fade show">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        // اختفاء تلقائي بعد 4 ثواني
        setTimeout(() => { $('.alert').alert('close'); }, 4000);
    }

    // أخطاء التحقق (للفورم الإضافة)
    function handleValidationErrors(xhr, form) {
        form.find('.is-invalid').removeClass('is-invalid');
        form.find('.invalid-feedback').text('');
        if (xhr.status === 422) {
            let errors = xhr.responseJSON.errors || xhr.responseJSON;
            for (let field in errors) {
                // field قد يكون مثل 'subscription_start_date' أو 'clinic_id'
                let input = form.find(`[name="${field}"]`);
                if (input.length) {
                    input.addClass('is-invalid');
                    input.next('.invalid-feedback').text(errors[field][0] || errors[field]);
                }
            }
        } else {
            showAlert('danger', 'حدث خطأ غير متوقع.');
        }
    }

});
</script>



@endpush
