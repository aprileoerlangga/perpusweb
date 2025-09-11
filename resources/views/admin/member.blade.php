@extends('layouts.app')

@section('title', 'Data Member')
@section('page-title', 'Data Member')

@section('page-actions')

@endsection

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
        <div class="col-md-12 text-end">
            <span class="text-muted">Total: <strong id="totalMembers">0</strong> member</span>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-people"></i> Daftar Member</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="membersTable" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Bergabung</th>
                        </tr>
                    </thead>
                </table>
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
let membersTable;

$(document).ready(function() {
    membersTable = $('#membersTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        searching: true,
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
        ajax: {
            url: '/api/user/datatables',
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
                        text: 'Gagal memuat data member'
                    });
                }
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', width: '50px', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'created_at', name: 'created_at' }
        ],
        order: [[3, 'desc']],
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan halaman _PAGE_ dari _PAGES_",
            infoEmpty: "Tidak ada data yang tersedia",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            searchPlaceholder: "Cari nama atau email member...",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        drawCallback: function(settings) {
            $('#totalMembers').text(settings.json.recordsTotal || 0);
        },
        initComplete: function() {
            $('.dataTables_filter input').attr('placeholder', 'Cari nama atau email member...');
        }
    });
});

function reloadTable() {
    membersTable.ajax.reload();
}

</script>
@endpush
