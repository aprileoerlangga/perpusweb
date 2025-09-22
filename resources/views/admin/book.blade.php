@extends('layouts.app')

@section('title', 'Kelola Buku')
@section('page-title', 'Manajemen Buku')

@section('page-actions')
    <div class="btn-group" role="group">
        <button type="button" class="btn btn-primary btn-sm" onclick="showAddModal()">
            <i class="bi bi-plus-lg"></i> Tambah Buku
        </button>
        <button type="button" class="btn btn-success btn-sm" onclick="showImportModal()">
            <i class="bi bi-upload"></i> Import Excel
        </button>
        <button type="button" class="btn btn-info btn-sm" onclick="exportBooks('excel')">
            <i class="bi bi-download"></i> Export Excel
        </button>
        <button type="button" class="btn btn-danger btn-sm" onclick="exportBooks('pdf')">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </button>
    </div>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Filter -->
    <div class="row mb-3">
        <div class="col-md-6">
            <select class="form-select" id="categoryFilter" onchange="filterByCategory()">
                <option value="">Semua Kategori</option>
            </select>
        </div>
        <div class="col-md-6 text-end">
            <span class="text-muted">Total: <strong id="totalBooks">0</strong> buku</span>
        </div>
    </div>

    <!-- Books Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-book"></i> Daftar Buku</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="booksTable">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th width="10%">Gambar</th>
                            <th width="25%">Judul</th>
                            <th width="20%">Pengarang</th>
                            <th width="15%">Kategori</th>
                            <th width="10%">Stok</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- DataTables will populate this -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Book Modal -->
<div class="modal fade" id="bookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Buku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bookForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <!-- Baris 1: Judul Buku -->
                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <label for="bookTitle" class="form-label">Judul Buku <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bookTitle" name="judul" required>
                                <div class="invalid-feedback" id="bookTitleError"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 2: Pengarang dan Penerbit -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookAuthor" class="form-label">Pengarang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bookAuthor" name="pengarang" required>
                                <div class="invalid-feedback" id="bookAuthorError"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookPublisher" class="form-label">Penerbit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bookPublisher" name="penerbit" required>
                                <div class="invalid-feedback" id="bookPublisherError"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 3: Kategori dan Tahun -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookCategory" class="form-label">Kategori <span class="text-danger">*</span></label>
                                <select class="form-select" id="bookCategory" name="category_id" required>
                                    <option value="">Pilih Kategori</option>
                                </select>
                                <div class="invalid-feedback" id="bookCategoryError"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookYear" class="form-label">Tahun Terbit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bookYear" name="tahun" required maxlength="4">
                                <div class="form-text">Format: YYYY (contoh: 2025)</div>
                                <div class="invalid-feedback" id="bookYearError"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 4: Stok dan Gambar -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookStock" class="form-label">Stok <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="bookStock" name="stok" min="0" required>
                                <div class="invalid-feedback" id="bookStockError"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bookImage" class="form-label">Gambar Cover Buku</label>
                                <input type="file" class="form-control" id="bookImage" name="image" accept="image/*">
                                <div class="form-text">Format: JPG, PNG, GIF. Maksimal 2MB</div>
                                <div class="invalid-feedback" id="bookImageError"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Preview Gambar -->
                    <div class="row" id="imagePreviewSection" style="display: none;">
                        <div class="col-12">
                            <div class="mb-3">
                                <label class="form-label">Preview Gambar</label>
                                <div class="text-center">
                                    <img id="imagePreview" src="" alt="Preview" class="img-thumbnail" style="max-height: 200px;">
                                    <br><br>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeImagePreview()">
                                        <i class="bi bi-trash"></i> Hapus Gambar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden field untuk menyimpan ID saat edit -->
                    <input type="hidden" id="bookId" name="id">
                    <input type="hidden" id="currentSlug" name="current_slug">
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

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Buku dari Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                                <div class="modal-body">
                    <div class="mb-3">
                        <label for="excelFile" class="form-label">Upload File Excel</label>
                        <input type="file" class="form-control" id="excelFile" name="file" accept=".xlsx,.xls" required>
                        <div class="form-text">Format yang didukung: .xlsx, .xls</div>
                        <div class="invalid-feedback" id="excelFileError"></div>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Catatan:</strong> Pastikan file Excel sesuai dengan template yang disediakan.
                        <br>
                        <small class="d-block mt-2">
                            <a href="javascript:void(0)" onclick="downloadTemplate()" class="text-decoration-none">
                                <i class="bi bi-download"></i> Download template Excel di sini
                            </a>
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="importBtn">
                        <span id="importSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                        <span id="importText">Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- DataTables CSS & JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<style>
/* Custom DataTables Search Box */
.dataTables_filter {
    margin-bottom: 1rem;
}

.dataTables_filter label {
    font-weight: 500;
    margin-bottom: 0;
}

.dataTables_filter input {
    margin-left: 0.5rem;
    border-radius: 0.375rem;
    border: 1px solid #ced4da;
    padding: 0.375rem 0.75rem;
    width: 250px !important;
}

.dataTables_filter input:focus {
    outline: 0;
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .dataTables_filter input {
        width: 100% !important;
    }
}
</style>

<script>
let bookDataTable;
let editingBookId = null;

$(document).ready(function() {
    initializeDataTable();
    loadCategories();

    $('#categoryFilter').change(function() {
        const categoryId = $(this).val();
        bookDataTable.ajax.url('/api/book/datatables?category_filter=' + categoryId).load();
    });

    $('#bookImage').change(function() {
        previewImage(this);
    });

    $('#bookForm').on('submit', function(e) {
        e.preventDefault();
        saveBook();
    });

    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        importBooks();
    });
});

function initializeDataTable() {
    bookDataTable = $('#booksTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
        ajax: {
            url: '/api/book/datatables',
            type: 'GET',
            error: function(xhr, error, thrown) {
                console.error('DataTables Error:', error, thrown);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal memuat data buku. Silakan refresh halaman.'
                });
            }
        },
        columns: [
            {
                data: 'DT_RowIndex',
                name: 'DT_RowIndex',
                orderable: false,
                searchable: false,
                width: '5%'
            },
            {
                data: 'image',
                name: 'image',
                orderable: false,
                searchable: false,
                width: '10%'
            },
            {
                data: 'title_year',
                name: 'judul',
                width: '25%'
            },
            {
                data: 'author_publisher',
                name: 'pengarang',
                width: '20%'
            },
            {
                data: 'category_name',
                name: 'category.nama_kategori',
                width: '18%'
            },
            {
                data: 'stock_status',
                name: 'stok',
                width: '12%'
            },
            {
                data: 'action',
                name: 'action',
                orderable: false,
                searchable: false,
                width: '15%'
            }
        ],
        order: [[2, 'asc']],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        language: {
            processing: "Memuat data...",
            search: "Cari:",
            searchPlaceholder: "Cari judul, pengarang, kategori...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            infoPostFix: "",
            loadingRecords: "Memuat...",
            zeroRecords: "Tidak ada data yang cocok",
            emptyTable: "Tidak ada data di tabel",
            paginate: {
                first: "Pertama",
                previous: "Sebelumnya",
                next: "Selanjutnya",
                last: "Terakhir"
            }
        },
        responsive: true,
        drawCallback: function() {
            const info = bookDataTable.page.info();
            $('#totalBooks').text(info.recordsTotal);
        },
        initComplete: function() {
            $('.dataTables_filter input').attr('placeholder', 'Cari judul, pengarang, kategori...');
        }
    });
}

function saveBook() {
    clearErrorMessages();

    const formData = new FormData();
    const bookId = $('#bookId').val();

    formData.append('judul', $('#bookTitle').val());
    formData.append('slug', generateSlug($('#bookTitle').val()));
    formData.append('pengarang', $('#bookAuthor').val());
    formData.append('penerbit', $('#bookPublisher').val());
    formData.append('tahun', $('#bookYear').val());
    formData.append('category_id', $('#bookCategory').val());
    formData.append('stok', $('#bookStock').val());

    const imageFile = $('#bookImage')[0].files[0];
    if (imageFile) {
        formData.append('image', imageFile);
    }

    let url = '/api/book';
    let method = 'POST';

    if (bookId) {
        url = `/api/book/${bookId}`;
        method = 'POST';
        formData.append('_method', 'PUT');
    }

    $('#saveSpinner').removeClass('d-none');
    $('#saveBtn').prop('disabled', true);
    $('#saveText').text(bookId ? 'Mengupdate...' : 'Menyimpan...');

    $.ajax({
        url: url,
        type: method,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {

                $('#bookModal').modal('hide');
                $('#bookForm')[0].reset();
                removeImagePreview();

                bookDataTable.ajax.reload();

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: bookId ? 'Buku berhasil diupdate' : 'Buku berhasil ditambahkan',
                    timer: 2000
                });
            }
        },
        error: function(xhr) {

            if (xhr.status === 422) {
                const errors = xhr.responseJSON;
                showValidationErrors(errors);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat menyimpan buku'
                });
            }
        },
        complete: function() {

            $('#saveSpinner').addClass('d-none');
            $('#saveBtn').prop('disabled', false);
            $('#saveText').text('Simpan');
        }
    });
}

function deleteBook(id, title) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: `Apakah Anda yakin ingin menghapus buku "${title}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/book/${id}`,
                type: 'DELETE',
                success: function(response) {
                    if (response.success) {
                        bookDataTable.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: 'Buku berhasil dihapus',
                            timer: 2000
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Gagal menghapus buku'
                    });
                }
            });
        }
    });
}

function showAddModal() {
    editingBookId = null;
    $('#modalTitle').text('Tambah Buku Baru');
    $('#bookForm')[0].reset();
    $('#bookId').val('');
    removeImagePreview();
    clearErrorMessages();
    $('#bookModal').modal('show');
}

function editBook(id) {
    editingBookId = id;
    $('#modalTitle').text('Edit Buku');

    $.ajax({
        url: `/api/book/${id}`,
        type: 'GET',
        success: function(response) {
            if (response.success) {
                const book = response.data;

                $('#bookId').val(book.id);
                $('#bookTitle').val(book.judul);
                $('#bookAuthor').val(book.pengarang);
                $('#bookPublisher').val(book.penerbit);
                $('#bookYear').val(book.tahun);
                $('#bookCategory').val(book.category_id);
                $('#bookStock').val(book.stok);

                if (book.path) {
                    showExistingImage(`/storage/${book.path}`);
                } else {
                    removeImagePreview();
                }

                clearErrorMessages();
                $('#bookModal').modal('show');
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Gagal memuat data buku'
            });
        }
    });
}

// Tampilan detail buku
function viewBook(id) {
    $.ajax({
        url: `/api/book/${id}`,
        type: 'GET',
        success: function(response) {
            if (response.success) {
                const book = response.data;
                const imageUrl = book.path ? `/storage/${book.path}` : '/images/no-image.svg';

                Swal.fire({
                    title: book.judul,
                    html: `
                        <div class="text-start">
                            <div class="text-center mb-3">
                                <img src="${imageUrl}" alt="${book.judul}" class="img-thumbnail" style="max-height: 200px;"
                                     onerror="this.src='/images/no-image.svg'">
                            </div>
                            <p><strong>Pengarang:</strong> ${book.pengarang}</p>
                            <p><strong>Penerbit:</strong> ${book.penerbit}</p>
                            <p><strong>Tahun:</strong> ${book.tahun}</p>
                            <p><strong>Kategori:</strong> ${book.category ? book.category.nama_kategori : 'Tanpa Kategori'}</p>
                            <p><strong>Stok:</strong> ${book.stok}</p>
                        </div>
                    `,
                    confirmButtonText: 'Tutup',
                    width: '500px'
                });
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Gagal memuat detail buku'
            });
        }
    });
}

function loadCategories() {
    $.ajax({
        url: '/api/category',
        type: 'GET',
        success: function(response) {
            if (response.success) {
                let options = '<option value="">Pilih Kategori</option>';
                let filterOptions = '<option value="">Semua Kategori</option>';

                response.data.forEach(function(category) {
                    options += `<option value="${category.id}">${category.nama_kategori}</option>`;
                    filterOptions += `<option value="${category.id}">${category.nama_kategori}</option>`;
                });

                $('#bookCategory').html(options);
                $('#categoryFilter').html(filterOptions);
            }
        }
    });
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            $('#imagePreview').attr('src', e.target.result);
            $('#imagePreviewSection').show();
        }

        reader.readAsDataURL(input.files[0]);
    }
}

function showExistingImage(imagePath) {
    $('#imagePreview').attr('src', imagePath);
    $('#imagePreviewSection').show();
}

function removeImagePreview() {
    $('#imagePreview').attr('src', '');
    $('#imagePreviewSection').hide();
    $('#bookImage').val('');
}

function generateSlug(title) {
    return title.toLowerCase()
               .replace(/[^a-z0-9\s]/g, '')
               .replace(/\s+/g, '-')
               .trim();
}

function clearErrorMessages() {
    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').text('');
}

function showValidationErrors(errors) {
    Object.keys(errors).forEach(function(field) {
        const fieldMap = {
            'judul': 'bookTitle',
            'pengarang': 'bookAuthor',
            'penerbit': 'bookPublisher',
            'tahun': 'bookYear',
            'category_id': 'bookCategory',
            'stok': 'bookStock',
            'image': 'bookImage'
        };

        const inputId = fieldMap[field];
        if (inputId) {
            $(`#${inputId}`).addClass('is-invalid');
            $(`#${inputId}Error`).text(errors[field][0]);
        }
    });
}


function filterByCategory() {
    const categoryId = $('#categoryFilter').val();
    bookDataTable.ajax.url('/api/book/datatables?category_filter=' + categoryId).load();
}


function showImportModal() {
    $('#importForm')[0].reset();
    $('#importModal').modal('show');
}

function importBooks() {
    const formData = new FormData();
    const fileInput = $('#excelFile')[0];

    if (!fileInput.files[0]) {
        $('#excelFile').addClass('is-invalid');
        $('#excelFileError').text('File harus dipilih');
        return;
    }

    formData.append('file', fileInput.files[0]);

    $('#importSpinner').removeClass('d-none');
    $('#importBtn').prop('disabled', true);
    $('#importText').text('Mengimport...');

    $.ajax({
        url: '/api/book/import',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                $('#importModal').modal('hide');
                bookDataTable.ajax.reload();

                const successMsg = response.summary ?
                    `${response.summary.success_count} buku berhasil diimport dari ${response.summary.total_rows} baris` :
                    'Beberapa buku berhasil diimport';

                Swal.fire({
                    icon: 'success',
                    title: 'Import Berhasil',
                    html: `${successMsg}${response.summary && response.summary.failed_count > 0 ? '<br><small class="text-warning">Ada ' + response.summary.failed_count + ' baris yang gagal diimport</small>' : ''}`,
                    timer: 5000
                });
            }
        },
        error: function(xhr) {
            Swal.fire({
                icon: 'error',
                title: 'Import Gagal',
                text: xhr.responseJSON?.message || 'Terjadi kesalahan saat import'
            });
        },
        complete: function() {
            $('#importSpinner').addClass('d-none');
            $('#importBtn').prop('disabled', false);
            $('#importText').text('Import');
        }
    });
}

function exportBooks(format = 'excel') {
    const formatText = format === 'pdf' ? 'PDF' : 'Excel';
    const url = format === 'pdf' ? '/export/books/pdf' : '/export/books/excel';

    Swal.fire({
        title: `Export Data Buku`,
        text: `Apakah Anda ingin mengunduh data buku dalam format ${formatText}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: `Ya, Export ${formatText}`,
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Sedang mengekspor...',
                text: `Mohon tunggu, sedang menyiapkan file ${formatText}`,
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });

            window.location.href = url;

            setTimeout(() => {
                Swal.close();
                Swal.fire({
                    icon: 'success',
                    title: 'Export Berhasil',
                    text: `File ${formatText} berhasil diunduh`,
                    timer: 3000
                });
            }, 2000);
        }
    });
}

function downloadTemplate() {
    Swal.fire({
        title: 'Download Template',
        text: 'Apakah Anda ingin mengunduh template import Excel?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Download',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Sedang menyiapkan template...',
                text: 'Mohon tunggu',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });

            window.location.href = '/download/template';

            setTimeout(() => {
                Swal.close();
                Swal.fire({
                    icon: 'success',
                    title: 'Download Berhasil',
                    text: 'Template Excel berhasil diunduh',
                    timer: 3000
                });
            }, 2000);
        }
    });
}

function refreshTable() {
    $('#searchInput').val('');
    $('#categoryFilter').val('');
    bookDataTable.ajax.reload();

    Swal.fire({
        icon: 'success',
        title: 'Data Berhasil Diperbarui',
        timer: 1000,
        showConfirmButton: false
    });
}
</script>
@endpush
