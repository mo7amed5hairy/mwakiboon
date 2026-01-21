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
           
                <div id="alert-placeholder" class="mb-3"></div>


                <div class="row g-4" id="clinicsContainer"></div>
                <div id="pagination" dir="ltr" class="mt-4 text-center"></div>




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
        <a href="{{ url('admin/clinics/users') }}/${clinic.id}" style="text-decoration:none; color:inherit;">
            <div class="card-body text-center">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 4rem; height: 4rem; border-radius: 0.75rem; background: linear-gradient(141deg, #b2f7ff, #48a3ad);">
                    <i class="bi bi-building" style="color: #00acc1; font-size: 2.5rem;"></i>
                </div>
                <h5 class="card-title">${clinic.clinic_name}</h5>
                <p class="text-muted">${clinic.address || ''}</p>
            </div>
        </a>
    </div>
</div>
`;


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

  










@endsection
