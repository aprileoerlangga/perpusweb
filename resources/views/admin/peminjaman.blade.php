@extends('layouts.app')

@section('title', 'Kelola Peminjaman')
@section('page-title', 'Kelola Peminjaman')

@push('styles')
<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

<style>
    .table td {
        vertical-align: middle;
    }

    .btn-group .btn {
        margin-right: 2px;
    }

    .btn-group .btn:last-child {
        margin-right: 0;
    }

    .img-thumbnail {
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .badge {
        font-size: 0.85em;
        padding: 0.5em 0.8em;
    }

    #peminjamanTable tbody tr:hover {
        background-color: #f8f9fa;
    }

    .form-label {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .card-header h5 {
        margin-bottom: 0;
        color: #495057;
    }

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
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalBorrowed">0</h4>
                            <small>Sedang Dipinjam</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-book fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalReturned">0</h4>
                            <small>Dikembalikan</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalOverdue">0</h4>
                            <small>Terlambat</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalPending">0</h4>
                            <small>Pending</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Peminjaman Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="fas fa-list"></i> Daftar Peminjaman</h5>
        </div>
        <div class="card-body">
            <!-- Filter Controls -->
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="statusFilter" class="form-label">Filter Status:</label>
                    <select class="form-select" id="statusFilter" onchange="filterByStatus()">
                        <option value="">Semua Status</option>
                        <option value="PENDING">Pending</option>
                        <option value="DIPINJAM">Dipinjam</option>
                        <option value="DIKEMBALIKAN">Dikembalikan</option>
                        <option value="DITOLAK">Ditolak</option>
                        <option value="TERLAMBAT">Terlambat</option>
                    </select>
                </div>
                <div class="col-md-9 text-end align-self-end">
                    <span class="text-muted">Total: <strong id="totalRecords">0</strong> records</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover" id="peminjamanTable" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th width="40px">No</th>
                            <th width="80px">Cover</th>
                            <th>Buku</th>
                            <th>Member</th>
                            <th width="100px">Tgl Pinjam</th>
                            <th width="100px">Tgl Kembali</th>
                            <th width="120px">Status</th>
                            <th width="140px">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Peminjaman Detail Modal -->
<div class="modal fade" id="peminjamanDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Peminjaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="peminjamanDetailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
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
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>

<script>
let peminjamanTable;

$(document).ready(function() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = '/login';
        return;
    }

    peminjamanTable = $('#peminjamanTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        searching: true,
        ajax: {
            url: '/api/peminjaman/datatables?view=admin',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + getToken()
            },
            error: function(xhr, error, thrown) {
                console.error('DataTables error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data peminjaman'
                });
            }
        },
        columns: [
            {
                data: null,
                name: 'no',
                orderable: false,
                searchable: false,
                width: '40px',
                render: function(data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            {
                data: 'book_cover',
                name: 'book_cover',
                orderable: false,
                searchable: false,
                width: '80px'
            },
            { data: 'book_title', name: 'book_title' },
            { data: 'member_name', name: 'member_name' },
            { data: 'tanggal_peminjaman', name: 'tanggal_peminjaman', width: '100px' },
            { data: 'tanggal_pengembalian', name: 'tanggal_pengembalian', width: '100px' },
            { data: 'status_badge', name: 'status', orderable: false, width: '120px' },
            { data: 'action', name: 'action', orderable: false, searchable: false, width: '140px' }
        ],
        order: [[4, 'desc']],
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan halaman _PAGE_ dari _PAGES_",
            infoEmpty: "Tidak ada data yang tersedia",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            searchPlaceholder: "Cari berdasarkan buku, member...",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        drawCallback: function(settings) {
            $('#totalRecords').text(settings.json.recordsTotal || 0);
        },
        initComplete: function() {
            $('.dataTables_filter input').attr('placeholder', 'Cari berdasarkan buku, member...');
        }
    });

    loadStatistics();
});

function loadStatistics() {
    $.ajax({
        url: '/api/peminjaman/dashboard/stats',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + getToken()
        },
        success: function(response) {
            if (response.success) {
                const stats = response.data;
                $('#totalBorrowed').text(stats.buku_dipinjam || 0);
                $('#totalReturned').text(stats.buku_dikembalikan || 0);
                $('#totalOverdue').text(stats.buku_terlambat || 0);
                $('#totalPending').text(stats.buku_pending || 0);
            }
        },
        error: function() {
        }
    });
}

function viewPeminjamanDetail(id) {
    $.ajax({
        url: `/api/peminjaman/admin/show/${id}`,
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + getToken()
        },
        success: function(response) {
            if (response.success) {
                const peminjaman = response.data;

                // Calculate duration
                const startDate = new Date(peminjaman.tanggal_peminjaman);
                const endDate = new Date(peminjaman.tanggal_pengembalian);
                const duration = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));

                // Calculate days remaining or overdue
                const today = new Date();
                const returnDate = new Date(peminjaman.tanggal_pengembalian);
                const diffTime = returnDate - today;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                let daysInfo = '';
                if (peminjaman.status === 'DIPINJAM') {
                    if (diffDays > 0) {
                        daysInfo = `<span class="badge bg-info">📅 ${diffDays} hari lagi</span>`;
                    } else if (diffDays === 0) {
                        daysInfo = `<span class="badge bg-warning">⚠️ Jatuh tempo hari ini</span>`;
                    } else {
                        daysInfo = `<span class="badge bg-danger">🚨 Terlambat ${Math.abs(diffDays)} hari</span>`;
                    }
                }

                let statusBadge = '';
                let actualStatus = peminjaman.status;

                if (peminjaman.status === 'DIPINJAM' && diffDays < 0) {
                    actualStatus = 'TERLAMBAT';
                }

                if (actualStatus === 'PENDING') {
                    statusBadge = '<span class="badge bg-info">🕐 Pending</span>';
                } else if (actualStatus === 'DIPINJAM') {
                    statusBadge = '<span class="badge bg-warning">📖 Dipinjam</span>';
                } else if (actualStatus === 'TERLAMBAT') {
                    statusBadge = '<span class="badge bg-danger">🚨 Terlambat</span>';
                } else if (actualStatus === 'DIKEMBALIKAN') {
                    statusBadge = '<span class="badge bg-success">✅ Dikembalikan</span>';
                } else if (actualStatus === 'DITOLAK') {
                    statusBadge = '<span class="badge bg-danger">❌ Ditolak</span>';
                }

                const content = `
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="fas fa-clipboard-list"></i> Informasi Peminjaman</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>${statusBadge}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Pinjam:</strong></td>
                                            <td><i class="fas fa-calendar"></i> ${new Date(peminjaman.tanggal_peminjaman).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Kembali:</strong></td>
                                            <td><i class="fas fa-calendar-check"></i> ${new Date(peminjaman.tanggal_pengembalian).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Durasi Pinjam:</strong></td>
                                            <td><i class="fas fa-clock"></i> ${duration} hari</td>
                                        </tr>
                                        ${daysInfo ? `
                                        <tr>
                                            <td><strong>Status Waktu:</strong></td>
                                            <td>${daysInfo}</td>
                                        </tr>` : ''}
                                        ${peminjaman.tanggal_dikembalikan ? `
                                        <tr>
                                            <td><strong>Dikembalikan:</strong></td>
                                            <td><i class="fas fa-check-circle text-success"></i> ${new Date(peminjaman.tanggal_dikembalikan).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</td>
                                        </tr>` : ''}
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td><small class="text-muted">${new Date(peminjaman.created_at).toLocaleString('id-ID')}</small></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                                            <td><small class="text-muted">${new Date(peminjaman.updated_at).toLocaleString('id-ID')}</small></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Buku & Member</h6>
                                </div>
                                <div class="card-body">
                                    <!-- Book Info -->
                                    <div class="row mb-3">
                                        <div class="col-4">
                                            ${peminjaman.book && peminjaman.book.path ?
                                                `<img src="${window.location.origin}/storage/${peminjaman.book.path}"
                                                     class="img-thumbnail" style="width: 100%; max-height: 120px; object-fit: cover;"
                                                     onerror="this.src='${window.location.origin}/images/no-image.svg'">` :
                                                `<img src="${window.location.origin}/images/no-image.svg" class="img-thumbnail" style="width: 100%; max-height: 120px;">`
                                            }
                                        </div>
                                        <div class="col-8">
                                            <h6 class="text-primary">${peminjaman.book ? peminjaman.book.judul : '-'}</h6>
                                            <p class="mb-1"><small><strong>Pengarang:</strong> ${peminjaman.book ? peminjaman.book.pengarang : '-'}</small></p>
                                            <p class="mb-1"><small><strong>Kategori:</strong> ${peminjaman.book && peminjaman.book.category ? peminjaman.book.category.nama_kategori : '-'}</small></p>
                                            <p class="mb-1"><small><strong>Penerbit:</strong> ${peminjaman.book ? peminjaman.book.penerbit : '-'}</small></p>
                                        </div>
                                    </div>

                                    <hr>

                                    <!-- Member Info -->
                                    <h6 class="text-primary"><i class="fas fa-user"></i> Informasi Member</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td width="30%"><strong>Nama:</strong></td>
                                            <td>${peminjaman.member ? peminjaman.member.name : '-'}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td><a href="mailto:${peminjaman.member ? peminjaman.member.email : ''}" class="text-decoration-none">${peminjaman.member ? peminjaman.member.email : '-'}</a></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Bergabung:</strong></td>
                                            <td><small class="text-muted">${peminjaman.member ? new Date(peminjaman.member.created_at).toLocaleDateString('id-ID') : '-'}</small></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    ${peminjaman.status === 'PENDING' ? `
                    <div class="alert alert-info mt-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle fa-2x text-primary me-3"></i>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">Aksi Diperlukan</h6>
                                <p class="mb-2">Peminjaman ini menunggu persetujuan Anda sebagai admin.</p>
                                <button class="btn btn-success btn-sm me-2" onclick="approvePeminjamanFromModal(${peminjaman.id})">
                                    <i class="fas fa-check"></i> Setujui Peminjaman
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="rejectPeminjamanFromModal(${peminjaman.id})">
                                    <i class="fas fa-times"></i> Tolak Peminjaman
                                </button>
                            </div>
                        </div>
                    </div>
                    ` : ''}

                    ${peminjaman.status === 'DIPINJAM' && diffDays < 0 ? `
                    <div class="alert alert-warning mt-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning me-3"></i>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">Peringatan Keterlambatan</h6>
                                <p class="mb-0">Buku ini sudah terlambat dikembalikan sebanyak <strong>${Math.abs(diffDays)} hari</strong>. Segera hubungi member untuk mengembalikan buku.</p>
                            </div>
                        </div>
                    </div>
                    ` : ''}
                `;

                $('#peminjamanDetailContent').html(content);
                $('#peminjamanDetailModal').modal('show');
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal memuat detail peminjaman'
            });
        }
    });
}

function approvePeminjaman(id) {
    Swal.fire({
        title: 'Konfirmasi Persetujuan',
        text: 'Apakah Anda yakin ingin menyetujui peminjaman ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Setujui!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/peminjaman/book/${id}/accept`,
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + getToken()
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        peminjamanTable.ajax.reload();
                        loadStatistics();
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response?.message || 'Gagal menyetujui peminjaman'
                    });
                }
            });
        }
    });
}

function rejectPeminjaman(id) {
    Swal.fire({
        title: 'Konfirmasi Penolakan',
        text: 'Apakah Anda yakin ingin menolak peminjaman ini?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Tolak!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/peminjaman/book/${id}/reject`,
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + getToken()
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        peminjamanTable.ajax.reload();
                        loadStatistics();
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response?.message || 'Gagal menolak peminjaman'
                    });
                }
            });
        }
    });
}

function approvePeminjamanFromModal(id) {
    $('#peminjamanDetailModal').modal('hide');
    approvePeminjaman(id);
}

function rejectPeminjamanFromModal(id) {
    $('#peminjamanDetailModal').modal('hide');
    rejectPeminjaman(id);
}

function filterPending() {
    $('#statusFilter').val('PENDING');
    filterByStatus();
}

function reloadTable() {
    peminjamanTable.ajax.url('/api/peminjaman/datatables?view=admin').load();
    loadStatistics();
    Swal.fire({
        icon: 'success',
        title: 'Data Berhasil Diperbarui',
        timer: 1000,
        showConfirmButton: false
    });
}

function filterByStatus() {
    const status = $('#statusFilter').val();

    if (status) {
        peminjamanTable.ajax.url('/api/peminjaman/datatables?view=admin&status=' + status).load();
    } else {
        peminjamanTable.ajax.url('/api/peminjaman/datatables?view=admin').load();
    }
}

function filterByMember() {
    const member = $('#memberFilter').val();
    peminjamanTable.column(3).search(member).draw();
}


function getToken() {
    return localStorage.getItem('token') || '';
}

</script>
@endpush
