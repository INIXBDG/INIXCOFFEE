<!DOCTYPE html>
<html lang="en" class="layout-menu-fixed layout-compact" data-assets-path="{{ asset('assets/') }}"
    data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>INIXCOFFEE</title>

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">

    <!-- Fonts -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/public-sans.css') }}" />

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />


    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.xss-helpers')

    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/datatables.min.css') }}">

    <!-- Select2 -->
    <link href="{{ asset('assets/vendor/css/select2.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/vendor/css/select2-bootstrap.min.css') }}" rel="stylesheet" />

    <!-- Theme CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <!-- Custom Styles -->
    <style>
        :root {
            --menu-width: 260px;
        }

        .layout-menu {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--menu-width);
            height: 100vh;
            z-index: 1050;
            transition: transform 0.3s ease;
            transform: translateX(0);
        }

        .layout-menu-collapsed .layout-menu {
            transform: translateX(calc(-1 * var(--menu-width)));
        }

        @media (max-width: 1199px) {
            .layout-menu {
                transform: translateX(calc(-1 * var(--menu-width)));
            }

            .layout-menu.active {
                transform: translateX(0);
            }

            .layout-overlay.show {
                opacity: 1;
                visibility: visible;
            }

            #layout-menu {
                z-index: 20;
            }
        }

        .menu-inner {
            padding-bottom: 100px;
            /* ruang untuk tombol logout/sticky footer */
            height: calc(100% - 70px);
            /* sesuaikan dengan tinggi app-brand + lainnya */
            overflow-y: auto;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1rem;
            border-top: 1px solid var(--bs-border-color);
            background: var(--bs-body-bg);
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .layout-menu-collapsed .layout-page {
            margin-left: 0;
        }

        @media (max-width: 1199px) {
            .layout-page {
                margin-left: 0;
            }
        }

        .layout-navbar {
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .layout-wrapper {
            min-height: 100vh;

            background-image: url('/css/background inix office-02.svg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        @media (max-width: 576px) {
            #bgsvg {
                background-image: url('/css/background inix office-02.svg') repeat-y;
                overflow-y: scroll;
            }
        }

        @media (min-width: 577px) and (max-width: 991px) {
            #bgsvg {
                background-image: url('/css/background inix office-02.svg') repeat-y;
            }
        }

        @media (max-width: 400px) {
            body {
                overflow-y: auto;
            }

            #bgsvg {
                background-image: url('/css/background inix office-02.svg') repeat-y;
                overflow-y: scroll;
            }
        }

        .glass-force {
            background: rgba(255, 255, 255, 0.12) !important;
            backdrop-filter: blur(12px) !important;
            -webkit-backdrop-filter: blur(12px) !important;

            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border-radius: 12px;

            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15) !important;
        }
        .cube {
            position: absolute;
            width: 100px;
            height: 100px;
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
            margin: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }

        .cube_item {
            height: 40px;
            width: 40px;
            border-radius: 10px;
            transition: all 0.2s ease-in;
        }

        .cube_x {
            background-color: #182f51;
            animation: animateLoaders 1s infinite;
        }

        .cube_y {
            background-color: #962D2D;
            animation: animateLoaders 1s 0.5s infinite;
        }

        .cube_z {
            background-color: #A5C7EF;
            animation: animateLoaders 1s 0.5s infinite;
        }

        @keyframes animateLoaders {
            0%,
            100% {
                transform: scale(0.8);
            }
            50% {
                transform: scale(1.2);
            }
        }

        .swal2-container {
            z-index: 999999 !important;
        }
    </style>
    @vite(['resources/js/app.js'])
    @yield('css')
    @stack('styles')
    @stack('css')
</head>

<body>
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable" style="max-width: 550px;">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="notificationModalLabel">Alert Pemberitahuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('partials.notification-modal-body')
                </div>
                <div class="modal-footer">
                    @if(($globalUnreadNotifCount ?? 0) > 0)
                        <form action="{{ route('notifications.markAllAsRead') }}" method="POST" class="d-inline">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-4">
                                Tandai Semua sebagai Dibaca
                            </button>
                        </form>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if (app()->environment('staging'))
        <div aria-hidden="true" style="position: fixed; top: 50%; left: 50%; z-index: 999998; color: rgba(220, 38, 38, 0.18); font-size: clamp(4rem, 12vw, 10rem); font-weight: 800; letter-spacing: 0.2em; pointer-events: none; transform: translate(-50%, -50%) rotate(-25deg); user-select: none; white-space: nowrap;">STAGING</div>
    @endif

    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">

            <!-- Menu / Sidebar -->

            <!-- Menu items di sini (dari partial sidebar) -->
            @include('layouts_office.sidebar')

            <!-- / Sidebar -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar content (search, user dropdown, dll) -->
                @include('layouts_office.navbar')
                </nav>
                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        @yield('office_contents')
                    </div>

                    @include('layouts_office.footer')

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- / Content wrapper -->

            </div>
            <!-- / Layout page -->

        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

    </div>
    <!-- / Layout wrapper -->

    <!-- Core JS -->
    <script src="{{ asset('assets/vendor/js/bootstrap.bundle.min.js') }}" defer></script>

    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}" defer></script>

    <!-- Vendor JS -->
    <script src="{{ asset('assets/vendor/js/select2.min.js') }}" defer></script>
    <script src="{{ asset('assets/vendor/js/datatables.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/datatables.bootstrap5.min.js') }}"></script>

    <!-- Template JS -->
    <script src="{{ asset('assets/vendor/js/menu.js') }}" defer></script>
    <script src="{{ asset('assets/js/main.js') }}" defer></script>

    <!-- Iconify -->
    <script src="{{ asset('assets/vendor/js/iconify.min.js') }}" defer></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
    <script src="{{ asset('assets/vendor/js/sweetalert2.min.js') }}" defer></script>


    <!-- Mobile menu toggle logic -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const menuToggle = document.querySelectorAll(".layout-menu-toggle");
            const sidebar = document.getElementById("layout-menu");
            const overlay = document.querySelector(".layout-overlay");

            menuToggle.forEach(toggle => {
                toggle.addEventListener("click", function(e) {
                    e.preventDefault();
                    sidebar.classList.toggle("active");
                    overlay.classList.toggle("show");
                });
            });

            overlay.addEventListener("click", function() {
                sidebar.classList.remove("active");
                overlay.classList.remove("show");
            });

            // Tutup menu saat klik link di mobile
            document.querySelectorAll('#layout-menu .menu-link').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth < 1200) {
                        sidebar.classList.remove("active");
                        overlay.classList.remove("show");
                    }
                });
            });
        });
    </script>

    <!-- User profile AJAX (tetap) -->
    <script>
        $(document).ready(function() {
            $(document).ajaxError(function(_event, xhr) {
                if (xhr.status !== 419 || window.csrfExpiryAlertShown) return;

                window.csrfExpiryAlertShown = true;
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesi berakhir',
                    text: 'Token keamanan sudah kedaluwarsa. Muat ulang halaman untuk melanjutkan.',
                    confirmButtonText: 'Muat ulang',
                    allowOutsideClick: false,
                }).then(() => window.location.reload());
            });

            const profileUrl = "{{ route('crm.profile') }}";
            const defaultAvatar = "{{ asset('assets/img/avatars/1.png') }}";

            $.ajax({
                url: profileUrl,
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    const photo = data.foto || defaultAvatar;
                    const fullName = data.nama_lengkap || data.username || 'User';
                    const role = data.jabatan || 'Staff';

                    $('#userAvatar, #userAvatarDropdown').attr('src', photo);
                    $('#userFullName').text(fullName);
                    $('#userRole').text(role);
                },
                error: function() {
                    $('#userFullName').text('User');
                    $('#userRole').text('Guest');
                }
            });

            $('#logoutButton').on('click', function(e) {
                e.preventDefault();
                $('#logout-form').submit();
            });
        });
    </script>

    <script>
        async function sendShiftDecision(url, payload) {
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            };
            const options = {
                method: 'POST',
                headers,
                body: JSON.stringify(payload),
            };

            let response = await fetch(url, options);
            if (response.status !== 419) return response;

            try {
                const tokenResponse = await fetch(@json(route('csrf-token.refresh')), {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!tokenResponse.ok || tokenResponse.redirected) {
                    throw new Error('Sesi tidak lagi aktif.');
                }

                const data = await tokenResponse.json();
                if (!data.token) throw new Error('Token CSRF tidak tersedia.');

                document.querySelector('meta[name="csrf-token"]').content = data.token;
                document.querySelectorAll('input[name="_token"]').forEach(input => {
                    input.value = data.token;
                });
                window.csrfToken = data.token;
                headers['X-CSRF-TOKEN'] = data.token;
                if (window.axios) {
                    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = data.token;
                }

                response = await fetch(url, options);
                if (response.status === 419) throw new Error('Token CSRF masih ditolak.');

                return response;
            } catch (error) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Sesi berakhir',
                    text: 'Sesi Anda sudah berakhir. Muat ulang halaman untuk melanjutkan.',
                    confirmButtonText: 'Muat ulang',
                    allowOutsideClick: false,
                });
                window.location.reload();
                throw error;
            }
        }
    </script>

    @yield('scripts')
    @stack('js')
    @stack('scripts')
    <script src="{{ asset('assets/vendor/libs/chartjs/chart.js') }}" defer></script>

    @if($errors->any())
    @php
        $swalType = 'error';
        $swalTitle = 'Terjadi Kesalahan!';
        $errorItems = implode('', array_map(fn($e) => '<li>'.$e.'</li>', $errors->all()));
        $swalHtml  = '<ul style="text-align:left;margin:0;padding-left:20px;">'.$errorItems.'</ul>';
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                Swal.fire({
                    icon: @json($swalType),
                    title: @json($swalTitle),
                    html: @json($swalHtml),
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    allowOutsideClick: false
                });
            }, 300);
        });
    </script>
    @endif

    @if (auth()->check() && optional(auth()->user()->karyawan)->jabatan === 'Office Boy')
    <script>
        let swalOpen = false;

        function checkPendingShift() {
            if (swalOpen) return;

            fetch("{{ route('shift.pending') }}", { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    if (!data.pending) return;

                    swalOpen = true;
                    Swal.fire({
                        title: 'Konfirmasi Shift ' + data.shift,
                        text: data.message,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Saya Setuju',
                        cancelButtonText: 'Tolak',
                        allowOutsideClick: false,
                    }).then(result => {
                        const url = result.isConfirmed
                            ? "{{ route('shift.approve') }}"
                            : "{{ route('shift.reject') }}";

                        sendShiftDecision(url, {
                            notification_id: data.notification_id,
                            shift: data.shift,
                            date: data.date,
                        })
                        .then(r => r.json())
                        .then(res => {
                            swalOpen = false;
                            if (res.success) {
                                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000, showConfirmButton: false })
                                    .then(() => location.reload());
                            } else {
                                Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                            }
                        })
                        .catch(() => { swalOpen = false; });
                    });
                })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', checkPendingShift);
        setInterval(checkPendingShift, 60000);
    </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function getCookie(name) {
                let matches = document.cookie.match(new RegExp(
                    "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
                ));
                return matches ? decodeURIComponent(matches[1].replace(/\+/g, ' ')) : undefined;
            }

            let successAlert = getCookie('swal_success');
            let errorAlert = getCookie('swal_error');

            if (successAlert) {
                document.cookie = "swal_success=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                setTimeout(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: successAlert,
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                        allowOutsideClick: false
                    });
                }, 300);
            } else if (errorAlert) {
                document.cookie = "swal_error=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                setTimeout(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: errorAlert,
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                        allowOutsideClick: false
                    });
                }, 300);
            }
        });
    </script>


</body>

</html>
