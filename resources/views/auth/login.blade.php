<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Perpustakaan Web</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  </head>
  <body class="bg-light d-flex justify-content-center align-items-center vh-100">

    <!-- Login Card -->
    <div class="card shadow-lg p-4" style="width: 350px; border-radius: 15px;">
      <div class="text-center mb-4">
        <i class="bi bi-person-circle" style="font-size: 4rem; color: #0d6efd;"></i>
        <h4 class="mt-2">Login</h4>
      </div>

      <!-- Alert untuk error -->
      <div id="errorAlert" class="alert alert-danger d-none" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <span id="errorMessage"></span>
      </div>

      <form id="loginForm">
        @csrf
        <!-- Email -->
        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" placeholder="Masukkan email" required>
          </div>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
          </div>
        </div>

        <!-- Tombol Login -->
        <div class="d-grid mb-3">
          <button type="submit" class="btn btn-primary" id="loginBtn">
            <span id="loginSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span id="loginText">Login</span>
          </button>
        </div>

        <!-- Link -->
        <div class="text-center">
          <small class="text-muted">Belum punya akun? <a href="/register">Register</a></small>
        </div>
      </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#loginForm').on('submit', function(e) {
            e.preventDefault();

            // Show loading
            $('#loginSpinner').removeClass('d-none');
            $('#loginText').text('Loading...');
            $('#loginBtn').prop('disabled', true);
            $('#errorAlert').addClass('d-none');

            // Get form data
            const formData = {
                email: $('#email').val(),
                password: $('#password').val(),
                _token: $('input[name="_token"]').val()
            };

            // Submit login
            $.ajax({
                url: '/api/login',
                type: 'POST',
                data: formData,
                success: function(response) {
                    // Simpan token dan user data ke localStorage
                    localStorage.setItem('token', response.access_token);
                    localStorage.setItem('user', JSON.stringify(response.data));

                    // Redirect berdasarkan role
                    if(response.data.roles && response.data.roles.length > 0) {
                        const userRole = response.data.roles[0].name;
                        if(userRole === 'admin') {
                            window.location.href = '/dashboard';
                        } else {
                            window.location.href = '/member/dashboard';
                        }
                    } else {
                        window.location.href = '/dashboard';
                    }
                },
                error: function(xhr) {
                    // Show error message
                    let errorMessage = 'Terjadi kesalahan';
                    if(xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    $('#errorMessage').text(errorMessage);
                    $('#errorAlert').removeClass('d-none');

                    // Reset button
                    $('#loginSpinner').addClass('d-none');
                    $('#loginText').text('Login');
                    $('#loginBtn').prop('disabled', false);
                }
            });
        });

        // Check if user already logged in
        const token = localStorage.getItem('token');
        if(token) {
            // Redirect if already logged in
            window.location.href = '/dashboard';
        }

        // Check for email parameter in URL
        const urlParams = new URLSearchParams(window.location.search);
        const emailParam = urlParams.get('email');
        if(emailParam) {
            $('#email').val(emailParam);
            $('#password').focus();

            // Show info message
            $('<div class="alert alert-info alert-dismissible fade show" role="alert">' +
                '<i class="bi bi-info-circle"></i> Email sudah diisi otomatis. Silakan masukkan password Anda.' +
                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                '</div>').insertBefore('#loginForm');
        }
    });
    </script>
  </body>
</html>
