     {{-- نافبار --}}
            <nav class="navbar navbar-light bg-light px-4 d-flex justify-content-between">
                <span class="fw-bold">مرحباً، {{ auth()->user()->name ?? 'المستخدم' }}</span>

                <form action="{{ route('admin.logout') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> تسجيل خروج
                    </button>
                </form>


            </nav>