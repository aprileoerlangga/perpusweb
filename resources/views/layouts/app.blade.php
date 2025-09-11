<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Perpustakaan Web')</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 2px 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.2);
        }
        .main-content {
            min-height: 100vh;
            background: #f8f9fa;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .user-info {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 15px;
            margin: 10px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <!-- Brand -->
                    <div class="text-center mb-4">
                        <h4 class="text-white">
                            <i class="bi bi-book-fill"></i>
                            Perpusweb
                        </h4>
                    </div>

                    <!-- User Info -->
                    <div class="user-info text-center" id="userInfo" style="display: none;">
                        <i class="bi bi-person-circle" style="font-size: 2rem;"></i>
                        <div class="mt-2">
                            <strong id="sidebarUserName">User</strong>
                            <br>
                            <small id="sidebarUserRole">Role</small>
                        </div>
                    </div>

                    <!-- Navigation Menu -->
                    <ul class="nav flex-column" id="sidebarMenu">
                        <!-- Menu akan diisi via JavaScript berdasarkan role -->
                    </ul>

                    <!-- Logout Button -->
                    <div class="mt-4 px-3" id="logoutSection" style="display: none;">
                        <button class="btn btn-outline-light btn-sm w-100" onclick="logout()">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </button>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top Navbar -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">@yield('page-title', 'Dashboard')</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            @yield('page-actions')
                        </div>
                    </div>
                </div>

                <!-- Content -->
                @yield('content')
            </main>
        </div>
    </div>    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>

    <!-- Global Scripts -->
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        function getToken() {
            return localStorage.getItem('token');
        }

        function getUser() {
            const userStr = localStorage.getItem('user');
            return userStr ? JSON.parse(userStr) : null;
        }

        function setupAuthHeader() {
            const token = getToken();
            if (token) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + token
                    }
                });
            }
        }

        function logout() {
            Swal.fire({
                title: 'Konfirmasi Logout',
                text: 'Apakah Anda yakin ingin keluar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    const token = getToken();

                    if(token) {
                        $.ajax({
                            url: '/api/logout',
                            type: 'POST',
                            headers: {
                                'Authorization': 'Bearer ' + token
                            },
                            success: function(response) {
                                localStorage.removeItem('token');
                                localStorage.removeItem('user');

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Logout Berhasil',
                                    text: 'Anda telah berhasil keluar dari sistem.',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = '/login';
                                });
                            },
                            error: function() {
                                localStorage.removeItem('token');
                                localStorage.removeItem('user');
                                window.location.href = '/login';
                            }
                        });
                    } else {
                        window.location.href = '/login';
                    }
                }
            });
        }

        function buildSidebarMenu(user) {
            let menuItems = '';

            if (user && user.roles && user.roles.length > 0) {
                const userRole = user.roles[0].name;

                if (userRole === 'admin') {
                    menuItems = `
                        <li class="nav-item">
                            <a class="nav-link" href="/dashboard">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/book">
                                <i class="bi bi-book"></i> Kelola Buku
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/category">
                                <i class="bi bi-tags"></i> Kelola Kategori
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/member">
                                <i class="bi bi-people"></i> Kelola Member
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/peminjaman">
                                <i class="bi bi-arrow-repeat"></i> Kelola Peminjaman
                            </a>
                        </li>
                    `;
                } else if (userRole === 'member') {
                    menuItems = `
                        <li class="nav-item">
                            <a class="nav-link" href="/member/dashboard">
                                <i class="bi bi-house"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/member/books">
                                <i class="bi bi-search"></i> Cari Buku
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/member/peminjaman">
                                <i class="bi bi-clock-history"></i> Riwayat Peminjaman
                            </a>
                        </li>
                    `;
                }
            }

            $('#sidebarMenu').html(menuItems);

            const currentPath = window.location.pathname;
            $('#sidebarMenu a[href="' + currentPath + '"]').addClass('active');
        }

        function initializeSidebar() {
            const user = getUser();
            const token = getToken();

            if (user && token) {
                setupAuthHeader();

                $('#sidebarUserName').text(user.name);
                $('#sidebarUserRole').text(user.roles && user.roles.length > 0 ? user.roles[0].name.toUpperCase() : 'USER');
                $('#userInfo').show();
                $('#logoutSection').show();

                buildSidebarMenu(user);
            } else {
                if (window.location.pathname !== '/login' && window.location.pathname !== '/register' && window.location.pathname !== '/') {
                    window.location.href = '/login';
                }
            }
        }

        $(document).ready(function() {
            initializeSidebar();
        });
    </script>

    @stack('scripts')
</body>
</html>
