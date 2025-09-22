@extends('layouts.app')

@section('title', 'Member Dashboard')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="text-muted">
                    <i class="bi bi-person-circle"></i> Selamat datang, <span id="memberName">Member</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalBooks">-</h4>
                            <p class="mb-0">Total Buku</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-book" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="myBorrowings">-</h4>
                            <p class="mb-0">Sedang Dipinjam</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-clock-history" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="myOverdue">-</h4>
                            <p class="mb-0">Terlambat</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="myHistory">-</h4>
                            <p class="mb-0">Total Riwayat</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions and Information -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-search"></i> Cari Buku</h5>
                </div>
                <div class="card-body">
                    <div class="input-group mb-3">
                        <input type="text" class="form-control" id="searchInput" placeholder="Cari judul buku, pengarang, atau kategori...">
                        <button class="btn btn-primary" type="button" id="searchBtn">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <button class="btn btn-outline-secondary" type="button" id="clearBtn" style="display: none;">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>
                    <div id="searchResults">
                        <p class="text-muted">Masukkan kata kunci untuk mencari buku</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-clock-history"></i> Peminjaman Terbaru</h5>
                </div>
                <div class="card-body">
                    <div id="recentBorrowings">
                        <p class="text-muted">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const token = localStorage.getItem('token');
    const user = JSON.parse(localStorage.getItem('user') || '{}');

    if (!token) {
        window.location.href = '/login';
        return;
    }

    $('#memberName').text(user.name || 'Member');

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Authorization': 'Bearer ' + token
        }
    });

    loadStats();
    loadRecentBorrowings();

    $('#searchBtn').click(function() {
        searchBooks();
    });

    $('#searchInput').keypress(function(e) {
        if (e.which == 13) {
            searchBooks();
        }
    });

    $('#searchInput').on('input', function() {
        const query = $(this).val().trim();
        if (query.length > 0) {
            $('#clearBtn').show();
        } else {
            $('#clearBtn').hide();
            $('#searchResults').html('<p class="text-muted">Masukkan kata kunci untuk mencari buku</p>');
        }
    });

    $('#clearBtn').click(function() {
        $('#searchInput').val('');
        $('#clearBtn').hide();
        $('#searchResults').html('<p class="text-muted">Masukkan kata kunci untuk mencari buku</p>');
        $('#searchInput').focus();
    });
});

function loadStats() {
    const token = localStorage.getItem('token');

    $.ajax({
        url: '/api/book/',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                $('#totalBooks').text(response.data.length);
            }
        },
        error: function() {
            $('#totalBooks').text('Error');
        }
    });

    $.ajax({
        url: '/api/peminjaman/',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                let activeCount = 0;
                let overdueCount = 0;

                response.data.forEach(p => {
                    if (p.status === 'DIPINJAM') {
                        if (p.tanggal_pengembalian) {
                            const returnDate = new Date(p.tanggal_pengembalian);
                            returnDate.setHours(0, 0, 0, 0);

                            if (returnDate < today) {
                                overdueCount++;
                            } else {
                                activeCount++;
                            }
                        } else {
                            activeCount++;
                        }
                    }
                });

                $('#myBorrowings').text(activeCount);
                $('#myOverdue').text(overdueCount);
                $('#myHistory').text(response.data.length);
            }
        },
        error: function(xhr) {
            console.error('Error loading borrowings stats:', xhr);
            $('#myBorrowings').text('Error');
            $('#myOverdue').text('Error');
            $('#myHistory').text('Error');
        }
    });
}

function loadRecentBorrowings() {
    const token = localStorage.getItem('token');

    $.ajax({
        url: '/api/peminjaman/',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            let html = '';
            if (!response.success || response.data.length === 0) {
                html = '<p class="text-muted">Belum ada peminjaman</p>';
            } else {
                const recent = response.data.slice(0, 3);
                recent.forEach(function(item) {
                    let statusClass, statusText;

                    if (item.status === 'DIPINJAM') {
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const returnDate = new Date(item.tanggal_pengembalian);
                        returnDate.setHours(0, 0, 0, 0);

                        if (returnDate < today) {
                            statusClass = 'danger';
                            statusText = 'Terlambat';
                        } else {
                            statusClass = 'warning';
                            statusText = 'Sedang Dipinjam';
                        }
                    } else {
                        switch(item.status) {
                            case 'DIKEMBALIKAN':
                                statusClass = 'success';
                                statusText = 'Dikembalikan';
                                break;
                            case 'PENDING':
                                statusClass = 'info';
                                statusText = 'Menunggu Persetujuan';
                                break;
                            case 'DITOLAK':
                                statusClass = 'danger';
                                statusText = 'Ditolak';
                                break;
                            default:
                                statusClass = 'secondary';
                                statusText = item.status;
                        }
                    }

                    html += `
                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                            <div>
                                <strong>${item.book ? item.book.judul : 'Unknown Book'}</strong><br>
                                <small class="text-muted">${new Date(item.tanggal_peminjaman).toLocaleDateString('id-ID')}</small>
                            </div>
                            <span class="badge bg-${statusClass}">${statusText}</span>
                        </div>
                    `;
                });
            }
            $('#recentBorrowings').html(html);
        },
        error: function(xhr) {
            console.error('Error loading recent borrowings:', xhr);
            $('#recentBorrowings').html('<p class="text-danger">Error loading data</p>');
        }
    });
}

function searchBooks() {
    const query = $('#searchInput').val().trim();

    $('#searchResults').html('<p class="text-muted">Loading...</p>');

    if (!query) {
        $('#searchResults').html('<p class="text-muted">Masukkan kata kunci pencarian</p>');
        return;
    }

    const token = localStorage.getItem('token');

    $.ajax({
        url: '/api/book/search',
        type: 'POST',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Content-Type': 'application/json'
        },
        data: JSON.stringify({ query: query }),
        success: function(response) {
            let html = '';
            if (!response.success || response.data.length === 0) {
                html = `
                    <div class="alert alert-info" role="alert">
                        <i class="bi bi-info-circle"></i>
                        Tidak ada buku ditemukan untuk pencarian: <strong>"${query}"</strong>
                        <br><small>Coba gunakan kata kunci yang berbeda</small>
                    </div>
                `;
            } else {
                html = `<small class="text-muted mb-2 d-block">Ditemukan ${response.count} buku untuk: <strong>"${query}"</strong></small>`;

                response.data.slice(0, 5).forEach(function(book) {
                    const stockStatus = book.stok > 0 ?
                        `<span class="badge bg-success">Stok: ${book.stok}</span>` :
                        '<span class="badge bg-danger">Habis</span>';

                    html += `
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong>${book.judul}</strong><br>
                                    <small class="text-muted">Pengarang: ${book.pengarang}</small><br>
                                    <small class="text-muted">Kategori: ${book.category ? book.category.nama_kategori : 'Unknown'}</small>
                                </div>
                                <div class="ms-2">
                                    ${stockStatus}
                                </div>
                            </div>
                        </div>
                    `;
                });

                if (response.data.length > 5) {
                    html += `<small class="text-muted">Dan ${response.data.length - 5} buku lainnya...</small>`;
                }
            }
            $('#searchResults').html(html);
        },
        error: function(xhr) {
            console.error('Search error:', xhr);
            const response = xhr.responseJSON;
            $('#searchResults').html(`
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    ${response?.message || 'Error searching books'}
                </div>
            `);
        }
    });
}
</script>
@endpush
