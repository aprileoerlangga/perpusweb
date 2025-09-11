@extends('layouts.app')

@section('title', 'Daftar Buku')
@section('page-title', 'Daftar Buku')

@push('styles')
<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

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
@endpush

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
            <h5><i class="bi bi-book"></i> Koleksi Buku Perpustakaan</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="booksTable" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Buku</th>
                            <th>Gambar</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Book Modal -->
<div class="modal fade" id="bookDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Buku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bookDetailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="borrowBtn" onclick="showBorrowForm()">
                    <i class="bi bi-plus-circle"></i> Ajukan Peminjaman
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Borrow Form Modal -->
<div class="modal fade" id="borrowFormModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajukan Peminjaman Buku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="borrowForm">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tanggalPeminjaman" class="form-label">Tanggal Peminjaman</label>
                                <input type="date" class="form-control" id="tanggalPeminjaman" required>
                                <div class="form-text">Tanggal mulai peminjaman</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tanggalPengembalian" class="form-label">Tanggal Pengembalian</label>
                                <input type="date" class="form-control" id="tanggalPengembalian" required>
                                <div class="form-text">Tanggal target pengembalian</div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Informasi:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Maksimal durasi peminjaman: 30 hari</li>
                            <li>Permohonan akan diproses oleh admin</li>
                        </ul>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="submitBorrowRequest()">
                    <i class="bi bi-send"></i> Kirim Permohonan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<script>
let booksTable;
let selectedBookId = null;

$(document).ready(function() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = '/login';
        return;
    }

    booksTable = $('#booksTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        searching: true,
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
        ajax: {
            url: '/api/book/datatables/member',
            type: 'GET',
            headers: {
                'Authorization': function() {
                    const token = localStorage.getItem('token');
                    return token ? 'Bearer ' + token : '';
                }()
            },
            error: function(xhr, error, thrown) {
                console.error('DataTables error:', error);
                if (xhr.status === 401) {
                    window.location.href = '/login';
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat data buku'
                    });
                }
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', width: '50px', orderable: false, searchable: false },
            { data: 'title_year', name: 'title_year' },
            { data: 'image', name: 'image', orderable: false, searchable: false, width: '80px' },
            { data: 'category_name', name: 'category_name' },
            { data: 'stock_status', name: 'stock_status', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, width: '100px' }
        ],
        order: [[1, 'asc']],
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan halaman _PAGE_ dari _PAGES_",
            infoEmpty: "Tidak ada data yang tersedia",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            searchPlaceholder: "Cari judul, pengarang, atau kategori...",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        drawCallback: function(settings) {
            $('#totalBooks').text(settings.json.recordsTotal || 0);
        },
        initComplete: function() {
            // Customize search input placeholder
            $('.dataTables_filter input').attr('placeholder', 'Cari judul, pengarang, kategori...');
        }
    });

    loadCategories();
});

function loadCategories() {
    const token = localStorage.getItem('token');
    $.ajax({
        url: '/api/category/',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            $('#categoryFilter').empty().append('<option value="">Semua Kategori</option>');
            response.data.forEach(function(category) {
                $('#categoryFilter').append(`<option value="${category.id}">${category.nama_kategori}</option>`);
            });
        }
    });
}

function filterByCategory() {
    const categoryId = $('#categoryFilter').val();
    booksTable.ajax.url('/api/book/datatables/member?category_filter=' + categoryId).load();
}

function reloadTable() {
    booksTable.ajax.reload();
}

function viewBook(id) {
    selectedBookId = id;
    const token = localStorage.getItem('token');

    $.ajax({
        url: `/api/book/${id}`,
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                const book = response.data;
                const content = `
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center">
                                <img src="${book.path ? `/storage/${book.path}` : '/images/no-image.svg'}"
                                     alt="${book.judul}" class="img-fluid rounded" style="max-height: 250px;"
                                     onerror="this.src='/images/no-image.svg'">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h4>${book.judul}</h4>
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Pengarang</strong></td>
                                    <td>: ${book.pengarang}</td>
                                </tr>
                                <tr>
                                    <td><strong>Penerbit</strong></td>
                                    <td>: ${book.penerbit}</td>
                                </tr>
                                <tr>
                                    <td><strong>Tahun</strong></td>
                                    <td>: ${book.tahun}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kategori</strong></td>
                                    <td>: ${book.category ? book.category.nama_kategori : 'Tanpa Kategori'}</td>
                                </tr>
                                <tr>
                                    <td><strong>Stok</strong></td>
                                    <td>: ${book.stok} buku</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                `;

                $('#bookDetailContent').html(content);

                if (book.stok > 0) {
                    $('#borrowBtn').show();
                } else {
                    $('#borrowBtn').hide();
                }

                $('#bookDetailModal').modal('show');
            }
        },
        error: function(xhr) {
            if (xhr.status === 401) {
                window.location.href = '/login';
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat detail buku'
                });
            }
        }
    });
}

function showBorrowForm() {
    if (!selectedBookId) return;

    const today = new Date().toISOString().split('T')[0];
    const nextWeek = new Date();
    nextWeek.setDate(nextWeek.getDate() + 7);
    const nextWeekStr = nextWeek.toISOString().split('T')[0];

    $('#tanggalPeminjaman').val(today).attr('min', today);
    $('#tanggalPengembalian').val(nextWeekStr).attr('min', today);

    const maxDate = new Date();
    maxDate.setDate(maxDate.getDate() + 30);
    $('#tanggalPengembalian').attr('max', maxDate.toISOString().split('T')[0]);

    $('#tanggalPeminjaman').on('change', function() {
        const pinjamDate = new Date(this.value);
        const minReturn = new Date(pinjamDate);
        minReturn.setDate(minReturn.getDate() + 1);

        $('#tanggalPengembalian').attr('min', minReturn.toISOString().split('T')[0]);

        const currentReturn = new Date($('#tanggalPengembalian').val());
        if (currentReturn <= pinjamDate) {
            const suggestedReturn = new Date(pinjamDate);
            suggestedReturn.setDate(suggestedReturn.getDate() + 7);
            $('#tanggalPengembalian').val(suggestedReturn.toISOString().split('T')[0]);
        }
    });

    $('#bookDetailModal').modal('hide');
    $('#borrowFormModal').modal('show');
}

function submitBorrowRequest() {
    if (!selectedBookId) return;

    const tanggalPeminjaman = $('#tanggalPeminjaman').val();
    const tanggalPengembalian = $('#tanggalPengembalian').val();

    if (!tanggalPeminjaman || !tanggalPengembalian) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Semua tanggal harus diisi!'
        });
        return;
    }

    const pinjamDate = new Date(tanggalPeminjaman);
    const kembaliDate = new Date(tanggalPengembalian);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (pinjamDate < today) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Tanggal peminjaman tidak boleh mundur dari hari ini!'
        });
        return;
    }

    if (kembaliDate <= pinjamDate) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Tanggal pengembalian harus setelah tanggal peminjaman!'
        });
        return;
    }

    const diffTime = kembaliDate - pinjamDate;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays > 30) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Durasi peminjaman maksimal 30 hari!'
        });
        return;
    }

    const token = localStorage.getItem('token');

    Swal.fire({
        title: 'Konfirmasi Permohonan',
        html: `
            <div class="text-start">
                <p><strong>Tanggal Peminjaman:</strong> ${new Date(tanggalPeminjaman).toLocaleDateString('id-ID')}</p>
                <p><strong>Tanggal Pengembalian:</strong> ${new Date(tanggalPengembalian).toLocaleDateString('id-ID')}</p>
                <p><strong>Durasi:</strong> ${diffDays} hari</p>
                <hr>
                <p class="text-muted">Permohonan akan dikirim ke admin untuk diproses.</p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Kirim!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/peminjaman/book/${selectedBookId}`,
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Content-Type': 'application/json'
                },
                data: JSON.stringify({
                    tanggal_peminjaman: tanggalPeminjaman,
                    tanggal_pengembalian: tanggalPengembalian
                }),
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message
                        });
                        $('#borrowFormModal').modal('hide');
                        booksTable.ajax.reload();
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        window.location.href = '/login';
                    } else {
                        const response = xhr.responseJSON;
                        let errorMessage = 'Gagal mengajukan peminjaman';

                        if (response?.errors) {
                            errorMessage = Object.values(response.errors).flat().join('\n');
                        } else if (response?.message) {
                            errorMessage = response.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: errorMessage
                        });
                    }
                }
            });
        }
    });
}

function borrowBook() {
    showBorrowForm();
}
</script>
@endpush
