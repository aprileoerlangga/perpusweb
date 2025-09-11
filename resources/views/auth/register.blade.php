<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Perpustakaan Web</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
  </head>
  <body class="bg-light d-flex justify-content-center align-items-center vh-100">

    <!-- Register Card -->
    <div class="card shadow-lg p-4" style="width: 400px; border-radius: 15px;">
      <div class="text-center mb-4">
        <i class="bi bi-person-plus" style="font-size: 4rem; color: #198754;"></i>
        <h4 class="mt-2">Register</h4>
      </div>

      <!-- Alert untuk success -->
      <div id="successAlert" class="alert alert-success d-none" role="alert">
        <i class="bi bi-check-circle"></i> <span id="successMessage"></span>
      </div>

      <!-- Alert untuk error -->
      <div id="errorAlert" class="alert alert-danger d-none" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <span id="errorMessage"></span>
      </div>

      <form id="registerForm">
        @csrf
        <!-- Name -->
        <div class="mb-3">
          <label for="name" class="form-label">Nama Lengkap</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="name" name="name" placeholder="Masukkan nama lengkap" required>
          </div>
          <div class="invalid-feedback" id="nameError"></div>
        </div>

        <!-- Email -->
        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" placeholder="Masukkan email" required>
          </div>
          <div class="invalid-feedback" id="emailError"></div>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password (min. 8 karakter)" required>
          </div>
          <div class="invalid-feedback" id="passwordError"></div>
          <small class="text-muted">Minimal 8 karakter</small>
        </div>

        <!-- Confirm Password -->
        <div class="mb-3">
          <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" required>
          </div>
          <div class="invalid-feedback" id="passwordConfirmationError"></div>
        </div>

        <!-- Tombol Register -->
        <div class="d-grid mb-3">
          <button type="submit" class="btn btn-success" id="registerBtn">
            <span id="registerSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span id="registerText">Register</span>
          </button>
        </div>

        <!-- Link ke Login -->
        <div class="text-center">
          <small class="text-muted">Sudah punya akun? <a href="/login">Login</a></small>
        </div>
      </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#registerForm').on('submit', function(e) {
            e.preventDefault();

            // Reset previous errors
            clearErrors();

            // Show loading
            $('#registerSpinner').removeClass('d-none');
            $('#registerText').text('Processing...');
            $('#registerBtn').prop('disabled', true);
            $('#errorAlert').addClass('d-none');
            $('#successAlert').addClass('d-none');

            // Client-side validation
            if (!validateForm()) {
                resetButton();
                return;
            }

            // Get form data
            const formData = {
                name: $('#name').val(),
                email: $('#email').val(),
                password: $('#password').val(),
                password_confirmation: $('#password_confirmation').val(),
                _token: $('input[name="_token"]').val()
            };

            // Submit register
            $.ajax({
                url: '/api/register',
                type: 'POST',
                data: formData,
                success: function(response) {
                    // Reset button first
                    resetButton();

                    // Show success popup dengan SweetAlert2
                    Swal.fire({
                        icon: 'success',
                        title: 'Registrasi Berhasil!',
                        html: `
                            <p>Akun Anda telah berhasil dibuat dengan email:</p>
                            <strong>${$('#email').val()}</strong>
                            <p class="mt-2">Silakan login menggunakan akun yang baru dibuat.</p>
                        `,
                        showConfirmButton: true,
                        confirmButtonText: 'Login Sekarang',
                        confirmButtonColor: '#0d6efd',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        timer: 8000,
                        timerProgressBar: true,
                        footer: '<small>Otomatis redirect dalam 8 detik</small>'
                    }).then((result) => {
                        // Redirect ke login page
                        window.location.href = '/login';
                    });

                    // Reset form
                    $('#registerForm')[0].reset();
                    clearErrors();
                },
                error: function(xhr) {
                    resetButton();

                    // Handle validation errors
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON;
                        showValidationErrors(errors);

                        // Show validation error alert
                        Swal.fire({
                            icon: 'error',
                            title: 'Validasi Gagal',
                            text: 'Silakan periksa kembali data yang Anda masukkan.',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#dc3545'
                        });
                    } else {
                        // Show general error dengan SweetAlert2
                        let errorMessage = 'Terjadi kesalahan saat registrasi';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Registrasi Gagal',
                            text: errorMessage,
                            confirmButtonText: 'Coba Lagi',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                }
            });
        });

        // Real-time password confirmation validation
        $('#password_confirmation').on('keyup', function() {
            const password = $('#password').val();
            const confirmation = $(this).val();

            if (confirmation && password !== confirmation) {
                $(this).addClass('is-invalid');
                $('#passwordConfirmationError').text('Password tidak cocok');
            } else {
                $(this).removeClass('is-invalid');
                $('#passwordConfirmationError').text('');
            }
        });

        // Check if user already logged in
        const token = localStorage.getItem('token');
        if (token) {
            window.location.href = '/dashboard';
        }
    });

    function validateForm() {
        let isValid = true;

        // Validate name
        const name = $('#name').val().trim();
        if (name.length < 2) {
            $('#name').addClass('is-invalid');
            $('#nameError').text('Nama minimal 2 karakter');
            isValid = false;
        }

        // Validate email
        const email = $('#email').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            $('#email').addClass('is-invalid');
            $('#emailError').text('Format email tidak valid');
            isValid = false;
        }

        // Validate password
        const password = $('#password').val();
        if (password.length < 8) {
            $('#password').addClass('is-invalid');
            $('#passwordError').text('Password minimal 8 karakter');
            isValid = false;
        }

        // Validate password confirmation
        const confirmation = $('#password_confirmation').val();
        if (password !== confirmation) {
            $('#password_confirmation').addClass('is-invalid');
            $('#passwordConfirmationError').text('Password tidak cocok');
            isValid = false;
        }

        return isValid;
    }

    function clearErrors() {
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    }

    function showValidationErrors(errors) {
        for (const field in errors) {
            if (errors.hasOwnProperty(field)) {
                const fieldElement = $('#' + field);
                const errorElement = $('#' + field + 'Error');

                fieldElement.addClass('is-invalid');
                errorElement.text(errors[field][0]);

                // Special handling untuk email yang sudah ada
                if (field === 'email' && errors[field][0].includes('already')) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Email Sudah Terdaftar',
                        html: `
                            <p>Email <strong>${$('#email').val()}</strong> sudah terdaftar dalam sistem.</p>
                            <p>Apakah Anda ingin login dengan email ini?</p>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Login',
                        cancelButtonText: 'Ganti Email',
                        confirmButtonColor: '#0d6efd',
                        cancelButtonColor: '#6c757d'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Redirect ke login dengan email pre-filled
                            window.location.href = '/login?email=' + encodeURIComponent($('#email').val());
                        } else {
                            // Focus ke email field untuk ganti email
                            $('#email').focus().select();
                        }
                    });
                }
            }
        }
    }

    function resetButton() {
        $('#registerSpinner').addClass('d-none');
        $('#registerText').text('Register');
        $('#registerBtn').prop('disabled', false);
    }
    </script>
  </body>
</html>
