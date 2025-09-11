@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('page-title', 'Kelola Kategori')

@section('page-actions')
    <button type="button" class="btn btn-primary btn-sm" onclick="showAddModal()">
        <i class="bi bi-plus-lg"></i> Tambah Kategori
    </button>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Search and Filter -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group">
                <input type="text" id="searchInput" class="form-control" placeholder="Cari kategori...">
                <button class="btn btn-outline-secondary" type="button" onclick="searchCategories()">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </div>
        <div class="col-md-8 text-end">
            <span class="text-muted">Total: <strong id="totalCategories">0</strong> kategori</span>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-tags"></i> Daftar Kategori</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="categoriesTable">
                    <thead class="table-light">
                        <tr>
                            <th width="10%">No</th>
                            <th width="70%">Nama Kategori</th>
                            <th width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="categoriesTableBody">
                        <tr>
                            <td colspan="3" class="text-center">
                                <div class="spinner-border spinner-border-sm" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                Loading categories...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="categoryForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="categoryName" class="form-label">Nama Kategori</label>
                        <input type="text" class="form-control" id="categoryName" name="nama" required>
                        <div class="invalid-feedback" id="categoryNameError"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">
                        <span id="saveSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                        <span id="saveText">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let editingCategoryId = null;

$(document).ready(function() {
    loadCategories();

    // Search on enter
    $('#searchInput').keypress(function(e) {
        if (e.which == 13) {
            searchCategories();
        }
    });

    // Form submit
    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        saveCategory();
    });
});

function loadCategories() {
    const token = getToken();

    if (!token) {
        window.location.href = '/login';
        return;
    }

    $.ajax({
        url: '/api/category/all',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                displayCategories(response.data);
                $('#totalCategories').text(response.data.length);
            } else {
                $('#categoriesTableBody').html('<tr><td colspan="3" class="text-center text-danger">Error: ' + response.message + '</td></tr>');
            }
        },
        error: function(xhr) {
            if (xhr.status === 401) {
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                window.location.href = '/login';
                return;
            }

            let errorMessage = 'Error loading categories';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }

            $('#categoriesTableBody').html('<tr><td colspan="3" class="text-center text-danger">' + errorMessage + '</td></tr>');
        }
    });
}

function displayCategories(categories) {
    let html = '';

    if (categories.length === 0) {
        html = '<tr><td colspan="3" class="text-center text-muted">Belum ada kategori</td></tr>';
    } else {
        categories.forEach(function(category, index) {
            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td>
                        <strong>${category.nama_kategori}</strong>
                        <br>
                        <small class="text-muted">ID: ${category.id}</small>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-warning me-1" onclick="editCategory(${category.id}, '${category.nama_kategori.replace(/'/g, "\\'")}')" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(${category.id}, '${category.nama_kategori.replace(/'/g, "\\'")}')" title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }

    $('#categoriesTableBody').html(html);
}

function showAddModal() {
    editingCategoryId = null;
    $('#modalTitle').text('Tambah Kategori');
    $('#categoryName').val('');
    $('#categoryName').removeClass('is-invalid');
    $('#categoryNameError').text('');
    $('#saveText').text('Simpan');
    $('#categoryModal').modal('show');
}

function editCategory(id, nama) {
    editingCategoryId = id;
    $('#modalTitle').text('Edit Kategori');
    $('#categoryName').val(nama);
    $('#categoryName').removeClass('is-invalid');
    $('#categoryNameError').text('');
    $('#saveText').text('Update');
    $('#categoryModal').modal('show');
}

function saveCategory() {
    const nama = $('#categoryName').val().trim();
    const token = getToken();

    if (!token) {
        window.location.href = '/login';
        return;
    }

    // Client validation
    if (!nama) {
        $('#categoryName').addClass('is-invalid');
        $('#categoryNameError').text('Nama kategori wajib diisi');
        return;
    }

    // Show loading
    $('#saveSpinner').removeClass('d-none');
    $('#saveBtn').prop('disabled', true);
    $('#saveText').text('Menyimpan...');

    const url = editingCategoryId ? `/api/category/${editingCategoryId}/update` : '/api/category/create';
    const method = editingCategoryId ? 'PUT' : 'POST';

    $.ajax({
        url: url,
        type: method,
        headers: {
            'Authorization': 'Bearer ' + token
        },
        data: { nama: nama },
        success: function(response) {
            if (response.success) {
                $('#categoryModal').modal('hide');
                loadCategories();

                Swal.fire({
                    icon: 'success',
                    title: editingCategoryId ? 'Kategori Berhasil Diupdate' : 'Kategori Berhasil Ditambahkan',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan',
                    text: response.message || 'Terjadi kesalahan saat menyimpan kategori'
                });
            }
        },
        error: function(xhr) {
            if (xhr.status === 401) {
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                window.location.href = '/login';
                return;
            }

            const response = xhr.responseJSON;

            if (xhr.status === 422 && response?.errors) {
                if (response.errors.nama) {
                    $('#categoryName').addClass('is-invalid');
                    $('#categoryNameError').text(response.errors.nama[0]);
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyimpan',
                    text: response?.message || 'Terjadi kesalahan saat menyimpan kategori'
                });
            }
        },
        complete: function() {
            $('#saveSpinner').addClass('d-none');
            $('#saveBtn').prop('disabled', false);
            $('#saveText').text(editingCategoryId ? 'Update' : 'Simpan');
        }
    });
}

function deleteCategory(id, nama) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        html: `Apakah Anda yakin ingin menghapus kategori:<br><strong>${nama}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const token = getToken();

            if (!token) {
                window.location.href = '/login';
                return;
            }

            $.ajax({
                url: `/api/category/${id}/delete`,
                type: 'DELETE',
                headers: {
                    'Authorization': 'Bearer ' + token
                },
                success: function(response) {
                    if (response.success) {
                        loadCategories();
                        Swal.fire({
                            icon: 'success',
                            title: 'Kategori Berhasil Dihapus',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus',
                            text: response.message || 'Terjadi kesalahan saat menghapus kategori'
                        });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        localStorage.removeItem('token');
                        localStorage.removeItem('user');
                        window.location.href = '/login';
                        return;
                    }

                    const response = xhr.responseJSON;
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menghapus',
                        text: response?.message || 'Terjadi kesalahan saat menghapus kategori'
                    });
                }
            });
        }
    });
}

function searchCategories() {
    const query = $('#searchInput').val().trim();

    if (!query) {
        loadCategories();
        return;
    }

    // Filter displayed categories
    const rows = $('#categoriesTableBody tr');
    let visibleCount = 0;

    rows.each(function() {
        const text = $(this).text().toLowerCase();
        if (text.includes(query.toLowerCase())) {
            $(this).show();
            visibleCount++;
        } else {
            $(this).hide();
        }
    });

    $('#totalCategories').text(visibleCount);
}

function refreshTable() {
    $('#searchInput').val('');
    loadCategories();

    Swal.fire({
        icon: 'success',
        title: 'Data Berhasil Diperbarui',
        timer: 1000,
        showConfirmButton: false
    });
}
</script>
@endpush
