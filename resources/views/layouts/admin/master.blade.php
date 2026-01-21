<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Clinic Admin')</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">


    <style>

        @media (min-width: 992px) {
  #sidebar {
    position: relative !important;
    height: auto; /* لو حابب على الشاشات الكبيرة */
  }
}

            /* مبدئياً نخلي السايدبار مختفية على الموبايل */
    @media (max-width: 1200px) {
        .content-wrapper {
            padding-right: 305px;
            /* عرض السايدبار */
        }

        #sidebar {
            transform: translateX(100%);
            /* position: relative !important; */
            /* التحريك من اليمين */
        }

        #sidebar.active {
            transform: translateX(0);
        }
    }
        body {
            background: linear-gradient(135deg, #e0f7fa, #f3f6f9);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cairo', sans-serif;
        }

         #sidebar {

            /* position: fixed !important; */
            /* التحريك من اليمين */
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.08);
            padding: 2rem;
            width: 100%;
            max-width: 420px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .login-header .icon-wrapper {
            background: #00acc1;
            color: white;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2.2rem;
        }

        .form-control {
            border-radius: 10px;
        }

        .btn-primary {
            background-color: #00acc1;
            border: none;
            border-radius: 10px;
        }

        .btn-primary:hover {
            background-color: #008b9e;
        }

        .extra-links {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        .extra-links a {
            text-decoration: none;
            color: #00acc1;
        }

        .extra-links a:hover {
            text-decoration: underline;
        }

        .d-flex {
            display: flex !important;
            width: 100%;
            direction: rtl;
            /* height: 100%; */
        }

        .active {
            background-color: #00abc17e;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #25d9ff !important;
    border: 1px solid #107b85 !important;
        }
    </style>

    @stack('styles')
</head>

<body>

    @yield('content')

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // تفعيل Select2 عند فتح المودال
            $('#createClinicModal').on('shown.bs.modal', function() {
                $(this).find('.select2').select2({
                    placeholder: "اختر التخصصات",
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $(this) // اجبار القائمة على الظهور داخل المودال
                });
            });
        });
    </script>

<script>
document.getElementById('sidebarToggle').addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('active');
});
</script>



    @stack('scripts')
</body>

</html>
