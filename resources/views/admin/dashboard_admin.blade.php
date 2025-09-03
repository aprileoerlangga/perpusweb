<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  </head>
  <body>
    <!-- Sidebar + Content -->
    <div class="d-flex">

      <!-- Sidebar -->
      <div class="bg-dark text-white p-3" style="width: 250px; min-height: 100vh;">
        <h4 class="mb-4">MyAdmin</h4>
        <ul class="nav flex-column">
          <li class="nav-item mb-2">
            <a href="/dashboard" class="nav-link active bg-primary text-white"><i class="bi bi-speedometer2"></i> Dashboard</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/book" class="nav-link text-white"><i class="bi bi-book"></i> Kelola Buku</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/category" class="nav-link text-white"><i class="bi bi-tags"></i> Kelola Kategori</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/peminjaman" class="nav-link text-white"><i class="bi bi-people"></i> Kelola Member</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/peminjaman" class="nav-link text-white"><i class="bi bi-arrow-repeat"></i> Kelola Peminjaman</a>
          </li>
        </ul>
      </div>

      <!-- Main Content -->
      <div class="flex-grow-1 p-4">
        <h2 class="mb-4">Dashboard</h2>

        <!-- Cards -->
        <div class="row mb-4">
          <div class="col-md-3">
            <div class="card text-bg-primary">
              <div class="card-body">
                <h5 class="card-title">Total Member</h5>
                <p class="card-text fs-4">120</p>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card text-bg-success">
              <div class="card-body">
                <h5 class="card-title">Total Buku</h5>
                <p class="card-text fs-4">85</p>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card text-bg-warning">
              <div class="card-body">
                <h5 class="card-title">Sedang Dipinjam</h5>
                <p class="card-text fs-4">150</p>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card text-bg-danger">
              <div class="card-body">
                <h5 class="card-title">Terlambat</h5>
                <p class="card-text fs-4">3</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Table -->
        <div class="card">
          <div class="card-header">
            Latest Peminjaman
          </div>
          <div class="card-body">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Customer</th>
                  <th>Buku</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>1</td>
                  <td>John Doe</td>
                  <td>Fish Nila</td>
                  <td><span class="badge bg-success">Dikembalikan</span></td>
                </tr>
                <tr>
                  <td>2</td>
                  <td>Jane Smith</td>
                  <td>Fish Lele</td>
                  <td><span class="badge bg-warning">Dipinjam</span></td>
                </tr>
                <tr>
                  <td>3</td>
                  <td>Mark Lee</td>
                  <td>Fish Gurame</td>
                  <td><span class="badge bg-danger">Terlambat</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
