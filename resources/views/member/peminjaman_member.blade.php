@extends('layouts.app')

@section('title', 'Riwayat Peminjaman')
@section('page-title', 'Riwayat Peminjaman')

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
    <!-- Filter Status -->
    <div class="row mb-3">
        <div class="col-md-4">
            <select class="form-select" id="statusFilter" onchange="filterByStatus()">
                <option value="">Semua Status</option>
                <option value="PENDING">Menunggu Persetujuan</option>
                <option value="DIPINJAM">Sedang Dipinjam</option>
                <option value="TERLAMBAT">Terlambat</option>
                <option value="DIKEMBALIKAN">Sudah Dikembalikan</option>
                <option value="DITOLAK">Ditolak</option>
            </select>
        </div>
        <div class="col-md-8 text-end">
            <span class="text-muted">Total: <strong id="totalPeminjaman">0</strong> peminjaman</span>
        </div>
    </div>

    <!-- Peminjaman Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-clock-history"></i> Riwayat Peminjaman Saya</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="peminjamanTable" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Peminjaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success" id="returnBtn" onclick="returnBook()" style="display: none;">
                    <i class="bi bi-arrow-return-left"></i> Kembalikan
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
let peminjamanTable;
let selectedPeminjamanId = null;

$(document).ready(function() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = '/login';
        return;
    }

    initializePeminjamanTable();
});

function initializePeminjamanTable() {
    const token = localStorage.getItem('token');

    peminjamanTable = $('#peminjamanTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        searching: true,
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
        ajax: {
            url: '/api/peminjaman/datatables/member',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + token
            },
            error: function(xhr, error, thrown) {
                console.error('DataTables error:', error);
                if (xhr.status === 401) {
                    window.location.href = '/login';
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat data peminjaman'
                    });
                }
            }
        },
        columns: [
            {
                data: null,
                render: function(data, type, row, meta) {
                    return meta.row + 1;
                },
                width: '50px',
                orderable: false
            },
            {
                data: 'book',
                render: function(data, type, row) {
                    if (data) {
                        const imageUrl = data.image_url || (data.path ? '/storage/' + data.path : '/images/no-image.svg');
                        return `
                            <div class="d-flex align-items-center">
                                <img src="${imageUrl}" alt="${data.judul}"
                                     class="img-thumbnail me-3"
                                     style="width: 50px; height: 60px; object-fit: cover;"
                                     onerror="this.src='/images/no-image.svg'">
                                <div>
                                    <strong>${data.judul}</strong><br>
                                    <small class="text-muted">Pengarang: ${data.pengarang}</small>
                                </div>
                            </div>
                        `;
                    }
                    return 'Buku tidak ditemukan';
                }
            },
            {
                data: 'tanggal_peminjaman',
                render: function(data) {
                    return new Date(data).toLocaleDateString('id-ID');
                }
            },
            {
                data: 'tanggal_pengembalian',
                render: function(data, type, row) {
                    if (row.status === 'DIKEMBALIKAN' && row.tanggal_dikembalikan) {
                        return new Date(row.tanggal_dikembalikan).toLocaleDateString('id-ID');
                    } else if (row.status === 'DIPINJAM') {
                        const targetDate = new Date(data);
                        return '<small class="text-muted">Target: ' + targetDate.toLocaleDateString('id-ID') + '</small>';
                    }
                    return '-';
                }
            },
            {
                data: 'status',
                render: function(data, type, row) {
                    let displayStatus = data;
                    let badgeClass = '';

                    if (data === 'DIPINJAM') {
                        const returnDate = new Date(row.tanggal_pengembalian);
                        const today = new Date();
                        today.setHours(0,0,0,0);
                        returnDate.setHours(0,0,0,0);

                        if (returnDate < today) {
                            displayStatus = 'TERLAMBAT';
                            badgeClass = 'bg-danger';
                        } else {
                            badgeClass = 'bg-warning';
                        }
                    } else if (data === 'DIKEMBALIKAN') {
                        badgeClass = 'bg-success';
                    } else if (data === 'PENDING') {
                        badgeClass = 'bg-info';
                    } else if (data === 'DITOLAK') {
                        badgeClass = 'bg-danger';
                    } else {
                        badgeClass = 'bg-secondary';
                    }

                    const statusText = displayStatus === 'DIPINJAM' ? 'Sedang Dipinjam' :
                                     displayStatus === 'TERLAMBAT' ? 'Terlambat' :
                                     displayStatus === 'DIKEMBALIKAN' ? 'Dikembalikan' :
                                     displayStatus === 'PENDING' ? 'Menunggu Persetujuan' :
                                     displayStatus === 'DITOLAK' ? 'Ditolak' : displayStatus;

                    return `<span class="badge ${badgeClass}">${statusText}</span>`;
                }
            },
            {
                data: null,
                render: function(data, type, row) {
                    let actions = `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-info" onclick="viewDetail(${row.id})" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                    `;

                    if (row.status === 'DIPINJAM') {
                        actions += `
                            <button class="btn btn-outline-success" onclick="returnBookDirect(${row.id})" title="Kembalikan">
                                <i class="bi bi-arrow-return-left"></i>
                            </button>
                        `;
                    }

                    actions += `</div>`;
                    return actions;
                },
                width: '120px',
                orderable: false
            }
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Belum ada data peminjaman",
            info: "Menampilkan halaman _PAGE_ dari _PAGES_",
            infoEmpty: "Tidak ada data yang tersedia",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            searchPlaceholder: "Cari berdasarkan judul buku, pengarang...",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        initComplete: function() {
            $('.dataTables_filter input').attr('placeholder', 'Cari berdasarkan judul buku, pengarang...');
        },
        drawCallback: function(settings) {
            $('#totalPeminjaman').text(settings.json.recordsTotal || 0);
        }
    });
}

function filterByStatus() {
    const status = $('#statusFilter').val();

    let newUrl = '/api/peminjaman/datatables/member';
    if (status) {
        newUrl = `/api/peminjaman/datatables/member/filter/${status}`;
    }

    peminjamanTable.ajax.url(newUrl).load(function() {
    });
}

function reloadTable() {
    peminjamanTable.ajax.reload();
}

function viewDetail(id) {
    selectedPeminjamanId = id;
    const token = localStorage.getItem('token');

    $.ajax({
        url: `/api/peminjaman/show/${id}`,
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                const peminjaman = response.data;
                const book = peminjaman.book;

                let targetReturn = '';
                let statusInfo = '';
                let actualStatus = peminjaman.status;

                if (peminjaman.status === 'DIPINJAM') {
                    const targetDate = new Date(peminjaman.tanggal_pengembalian);
                    const today = new Date();
                    today.setHours(0,0,0,0);
                    targetDate.setHours(0,0,0,0);

                    const diffTime = targetDate - today;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                    if (targetDate < today) {
                        actualStatus = 'TERLAMBAT';
                        statusInfo = `
                            <div class="alert alert-danger mt-2">
                                <strong>⚠️ Buku Terlambat!</strong><br>
                                Buku ini sudah terlambat dikembalikan sebanyak <strong>${Math.abs(diffDays)} hari</strong>.
                                Segera kembalikan untuk menghindari denda.
                            </div>
                        `;
                    } else if (diffDays === 0) {
                        statusInfo = `
                            <div class="alert alert-warning mt-2">
                                <strong>⏰ Jatuh Tempo Hari Ini!</strong><br>
                                Buku ini harus dikembalikan hari ini.
                            </div>
                        `;
                    } else if (diffDays <= 2) {
                        statusInfo = `
                            <div class="alert alert-info mt-2">
                                <strong>📅 Hampir Jatuh Tempo!</strong><br>
                                Buku ini akan jatuh tempo dalam <strong>${diffDays} hari</strong>.
                            </div>
                        `;
                    }

                    targetReturn = `
                        <tr>
                            <td><strong>Target Pengembalian</strong></td>
                            <td>: ${targetDate.toLocaleDateString('id-ID')}</td>
                        </tr>
                    `;
                }

                let actualReturn = '';
                if (peminjaman.tanggal_dikembalikan) {
                    actualReturn = `
                        <tr>
                            <td><strong>Tanggal Dikembalikan</strong></td>
                            <td>: ${new Date(peminjaman.tanggal_dikembalikan).toLocaleDateString('id-ID')}</td>
                        </tr>
                    `;
                }

                const content = `
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center">
                                <img src="${book.image_url || (book.path ? '/storage/' + book.path : '/images/no-image.svg')}"
                                     alt="${book.judul}"
                                     class="img-fluid rounded"
                                     style="max-height: 250px; max-width: 100%;"
                                     onerror="this.src='/images/no-image.svg'">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h4>${book.judul}</h4>
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%"><strong>Pengarang</strong></td>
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
                                    <td>: ${book.category && book.category.nama_kategori ? book.category.nama_kategori : 'Tanpa Kategori'}</td>
                                </tr>
                                <tr class="table-active">
                                    <td><strong>Tanggal Pinjam</strong></td>
                                    <td>: ${new Date(peminjaman.tanggal_peminjaman).toLocaleDateString('id-ID')}</td>
                                </tr>
                                ${targetReturn}
                                ${actualReturn}
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>: <span class="badge ${
                                         actualStatus === 'DIPINJAM' ? 'bg-warning' :
                                         actualStatus === 'TERLAMBAT' ? 'bg-danger' :
                                         actualStatus === 'DIKEMBALIKAN' ? 'bg-success' :
                                         actualStatus === 'PENDING' ? 'bg-info' : 'bg-danger'}">${
                                         actualStatus === 'DIPINJAM' ? 'Sedang Dipinjam' :
                                         actualStatus === 'TERLAMBAT' ? 'Terlambat' :
                                         actualStatus === 'DIKEMBALIKAN' ? 'Dikembalikan' :
                                         actualStatus === 'PENDING' ? 'Menunggu Persetujuan' : 'Ditolak'
                                    }</span></td>
                                </tr>
                            </table>
                            ${statusInfo}
                        </div>
                    </div>
                `;

                $('#detailContent').html(content);

                if (peminjaman.status === 'DIPINJAM') {
                    $('#returnBtn').show();
                } else {
                    $('#returnBtn').hide();
                }

                $('#detailModal').modal('show');
            }
        },
        error: function(xhr) {
            if (xhr.status === 401) {
                window.location.href = '/login';
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat detail peminjaman'
                });
            }
        }
    });
}

function returnBook() {
    if (!selectedPeminjamanId) return;

    const token = localStorage.getItem('token');

    Swal.fire({
        title: 'Konfirmasi Pengembalian',
        text: 'Apakah Anda yakin ingin mengembalikan buku ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Kembalikan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/peminjaman/book/${selectedPeminjamanId}/return`,
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Content-Type': 'application/json'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message
                        });
                        $('#detailModal').modal('hide');
                        peminjamanTable.ajax.reload();
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        window.location.href = '/login';
                    } else {
                        const response = xhr.responseJSON;
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: response?.message || 'Gagal mengembalikan buku'
                        });
                    }
                }
            });
        }
    });
}

function returnBookDirect(peminjamanId) {
    const token = localStorage.getItem('token');

    Swal.fire({
        title: 'Konfirmasi Pengembalian',
        text: 'Apakah Anda yakin ingin mengembalikan buku ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Kembalikan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/api/peminjaman/book/${peminjamanId}/return`,
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Content-Type': 'application/json'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message
                        });
                        peminjamanTable.ajax.reload();
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        window.location.href = '/login';
                    } else {
                        const response = xhr.responseJSON;
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: response?.message || 'Gagal mengembalikan buku'
                        });
                    }
                }
            });
        }
    });
}
</script>
@endpush
