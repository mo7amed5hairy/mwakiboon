

<!-- زرار البرجر (يظهر على الشاشات الصغيرة فقط) -->
<button id="sidebarToggle" class="btn btn-light d-lg-none position-absolute top-0 end-0 m-3 z-50" style="z-index:1050;">
    <i class="bi bi-list" style="font-size:1.5rem;"></i>
</button>

<!-- سايدبار -->
<div id="sidebar" class="sidebar text-white position-fixed p-3 top-0 end-0 vh-100"    style="
        width:305px;
        background: linear-gradient(144deg, #208a97, #357ea9cc, #49ebff);
        transition: transform 0.3s ease-in-out;
        z-index: 1049;
     ">


    @php
    $navbarData = [
        ['name' => 'إدارة عيادات', 'route' => 'admin.dashboard', 'icon' => 'bi bi-hospital'],
        [
            'name' => 'إدارة الأقسام',
            'route' => 'admin.main-departments.index',
            'icon' => 'bi bi-layout-text-sidebar-reverse',
        ],
        [
            'name' => 'إدارة التخصصات',
            'route' => 'admin.main-specilizations.index',
            'icon' => 'bi bi-briefcase-fill',
        ],
        [
            'name' => 'إدارة الصلاحيات الأساسية',
            'route' => 'admin.main-permissions.index',
            'icon' => 'bi bi-shield-lock-fill',
        ],
        [
            'name' => 'المستخدمين',
            'route' => 'admin.clinics.users_of_clinic', 
            'icon' => 'bi bi-people-fill'
        ],
        [
            'name' => 'اشتراكات العيادة',
            'route' => 'admin.clinic_subscriptions.index', 
            'icon' => 'bi bi-cash'
        ],
    ];
    @endphp

    <h5 class="mb-4 fw-bold text-center mt-3">
        <i class="bi bi-hospital ms-2"></i> لوحة التحكم
    </h5>

    <ul class="nav flex-column">
        @foreach ($navbarData as $item)
            <li class="nav-item mb-2">
                <a href="{{ route($item['route']) }}"
                    class="nav-link text-white fw-medium py-3 px-2 rounded d-flex align-items-center"
                    style="transition: 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'"
                    onmouseout="this.style.background='transparent'">
                    <i class="{{ $item['icon'] }} ms-2"></i>
                    <span class="flex-grow-1">{{ $item['name'] }}</span>
                </a>
            </li>
        @endforeach

        <li class="nav-item mb-2 d-none">
            <a href="{{ route('admin.employee-main-permissions.create') }}"
                class="nav-link text-white fw-medium py-3 px-2 rounded d-flex align-items-center"
                style="transition: 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'"
                onmouseout="this.style.background='transparent'">
                <i class="bi bi-plus-circle-fill ms-2"></i>
                <span class="flex-grow-1">صلاحيات الموظفين</span>
            </a>
        </li>
    </ul>
</div>
