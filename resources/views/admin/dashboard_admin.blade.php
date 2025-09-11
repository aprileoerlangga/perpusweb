@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Dashboard Admin')

@section('page-actions')

@endsection

@section('content')
<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 id="totalMembers">-</h4>
                            <p class="mb-0">Total Member</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-people" style="font-size: 2rem;"></i>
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
                            <h4 id="activeBorrowings">-</h4>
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
                            <h4 id="overdueBorrowings">-</h4>
                            <p class="mb-0">Terlambat</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-bar-chart"></i> Statistik Peminjaman Bulanan</h5>
                </div>
                <div class="card-body">
                    <canvas id="borrowingChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-pie-chart"></i> Kategori Buku Populer</h5>
                </div>
                <div class="card-body">
                    <canvas id="categoryChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-clock-history"></i> Peminjaman Terbaru</h5>
                    <a href="/peminjaman" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Buku</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="recentBorrowings">
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <div class="spinner-border spinner-border-sm" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        Loading data...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-bell"></i> Notifikasi</h5>
                </div>
                <div class="card-body">
                    <div id="notifications">
                        <div class="d-flex align-items-center mb-3">
                            <div class="spinner-border spinner-border-sm me-2" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <span class="text-muted">Loading notifications...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
$(document).ready(function() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = '/login';
        return;
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Authorization': 'Bearer ' + token
        }
    });

    // Load dashboard data
    loadDashboardStats();
    loadRecentBorrowings();
    loadNotifications();
    initCharts();
});

function loadDashboardStats() {
    const token = localStorage.getItem('token');

    $.ajax({
        url: '/api/peminjaman/dashboard/stats',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                $('#totalMembers').text(response.data.total_member || 0);
                $('#totalBooks').text(response.data.total_buku || 0);
                $('#activeBorrowings').text(response.data.buku_dipinjam || 0);
                $('#overdueBorrowings').text(response.data.buku_terlambat || 0);
            }
        },
        error: function(xhr) {
            console.error('Error loading dashboard stats:', xhr);
            $('#totalMembers, #totalBooks, #activeBorrowings, #overdueBorrowings').text('Error');
        }
    });
}

function loadRecentBorrowings() {
    const token = localStorage.getItem('token');

    $.ajax({
        url: '/api/peminjaman/all',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            let html = '';
            if (response.success && response.data && response.data.length > 0) {
                response.data.slice(0, 5).forEach(function(item) {
                    const statusClass = getStatusClass(item.status);
                    const statusText = getStatusText(item.status);

                    html += `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm bg-light rounded-circle me-2 d-flex align-items-center justify-content-center">
                                        <i class="bi bi-person"></i>
                                    </div>
                                    <div>
                                        <strong>${item.member ? item.member.name : 'Unknown'}</strong><br>
                                        <small class="text-muted">${item.member ? item.member.email : ''}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong>${item.book ? item.book.judul : 'Unknown Book'}</strong><br>
                                <small class="text-muted">Pengarang: ${item.book ? item.book.pengarang : '-'}</small>
                            </td>
                            <td>
                                ${new Date(item.tanggal_peminjaman).toLocaleDateString('id-ID')}
                            </td>
                            <td>
                                <span class="badge ${statusClass}">${statusText}</span>
                            </td>
                            <td>
                                <button class="btn btn-outline-primary btn-sm" onclick="viewBorrowing(${item.id})">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html = '<tr><td colspan="5" class="text-center text-muted">Belum ada data peminjaman</td></tr>';
            }
            $('#recentBorrowings').html(html);
        },
        error: function(xhr) {
            console.error('Error loading recent borrowings:', xhr);
            $('#recentBorrowings').html('<tr><td colspan="5" class="text-center text-danger">Error loading data</td></tr>');
        }
    });
}

function loadNotifications() {
    const token = localStorage.getItem('token');

    // Load notifikasi
    $.ajax({
        url: '/api/peminjaman/dashboard/stats',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.success) {
                const data = response.data;
                const notifications = [];

                if (data.buku_terlambat > 0) {
                    notifications.push({
                        type: 'danger',
                        icon: 'bi-exclamation-triangle',
                        message: `${data.buku_terlambat} buku terlambat dikembalikan`,
                        time: 'Sekarang'
                    });
                }

                if (data.buku_pending > 0) {
                    notifications.push({
                        type: 'warning',
                        icon: 'bi-clock',
                        message: `${data.buku_pending} permohonan peminjaman menunggu persetujuan`,
                        time: 'Hari ini'
                    });
                }

                if (data.buku_dipinjam > 0) {
                    notifications.push({
                        type: 'info',
                        icon: 'bi-info-circle',
                        message: `${data.buku_dipinjam} buku sedang dipinjam`,
                        time: 'Hari ini'
                    });
                }

                if (data.buku_dikembalikan > 0) {
                    notifications.push({
                        type: 'success',
                        icon: 'bi-check-circle',
                        message: `${data.buku_dikembalikan} buku telah dikembalikan`,
                        time: 'Total'
                    });
                }

                if (notifications.length === 0) {
                    notifications.push({
                        type: 'info',
                        icon: 'bi-check-circle',
                        message: 'Semua sistem berjalan normal',
                        time: 'Sekarang'
                    });
                }

                let html = '';
                notifications.forEach(function(notif) {
                    html += `
                        <div class="alert alert-${notif.type} alert-dismissible fade show py-2" role="alert">
                            <div class="d-flex">
                                <i class="bi ${notif.icon} me-2"></i>
                                <div class="flex-grow-1">
                                    <small>${notif.message}</small>
                                    <br>
                                    <tiny class="text-muted">${notif.time}</tiny>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                });

                $('#notifications').html(html);
            }
        },
        error: function() {
            $('#notifications').html(`
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    <small>Error memuat notifikasi</small>
                </div>
            `);
        }
    });
}

function initCharts() {
    const borrowingCtx = document.getElementById('borrowingChart').getContext('2d');
    new Chart(borrowingCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Peminjaman',
                data: [12, 19, 3, 5, 2, 3],
                borderColor: 'rgb(75, 192, 192)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: ['Fiksi', 'Non-Fiksi', 'Sains', 'Sejarah'],
            datasets: [{
                data: [30, 25, 25, 20],
                backgroundColor: [
                    'rgb(255, 99, 132)',
                    'rgb(54, 162, 235)',
                    'rgb(255, 205, 86)',
                    'rgb(75, 192, 192)'
                ]
            }]
        },
        options: {
            responsive: true
        }
    });
}

function getStatusClass(status) {
    switch(status) {
        case 'DIPINJAM': return 'bg-warning';
        case 'DIKEMBALIKAN': return 'bg-success';
        case 'PENDING': return 'bg-info';
        case 'DITOLAK': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

function getStatusText(status) {
    switch(status) {
        case 'DIPINJAM': return 'Sedang Dipinjam';
        case 'DIKEMBALIKAN': return 'Dikembalikan';
        case 'PENDING': return 'Menunggu Persetujuan';
        case 'DITOLAK': return 'Ditolak';
        default: return 'Unknown';
    }
}

function viewBorrowing(id) {
    window.location.href = `/peminjaman`;
}

function refreshStats() {
    Swal.fire({
        title: 'Refreshing...',
        text: 'Memuat ulang data dashboard',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    loadDashboardStats();
    loadRecentBorrowings();
    loadNotifications();

    setTimeout(() => {
        Swal.close();
        Swal.fire({
            icon: 'success',
            title: 'Data Berhasil Diperbarui',
            timer: 1500,
            showConfirmButton: false
        });
    }, 1000);
}
</script>
@endpush
