<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Member</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  </head>
  <body>
    <div class="d-flex">

      <!-- Sidebar -->
      <div class="bg-dark text-white p-3" style="width: 250px; min-height: 100vh;">
        <h4 class="mb-4">MyAdmin</h4>
        <ul class="nav flex-column">
          <li class="nav-item mb-2">
            <a href="/dashboard" class="nav-link text-white"><i class="bi bi-speedometer2"></i> Dashboard</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/book" class="nav-link text-white"><i class="bi bi-book"></i> Kelola Buku</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/category" class="nav-link text-white"><i class="bi bi-tags"></i> Kelola Kategori</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/member" class="nav-link active bg-primary text-white active"><i class="bi bi-people"></i> Kelola Member</a>
          </li>
          <li class="nav-item mb-2">
            <a href="/peminjaman" class="nav-link text-white"><i class="bi bi-arrow-repeat"></i> Kelola Peminjaman</a>
          </li>
        </ul>
      </div>

      <!-- Main Content -->
      <div class="flex-grow-1 p-4">
        <h2 class="mb-4">Kelola Member</h2>

        <!-- Search -->
        <div class="mb-3">
          <div class="input-group" style="width: 250px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Cari member...">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
          </div>
        </div>

        <!-- Table -->
        <div class="card">
          <div class="card-header">
            Daftar Member
          </div>
          <div class="card-body">
            <table class="table table-striped" id="memberTable">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>No HP</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>1</td>
                  <td>John Doe</td>
                  <td>john@example.com</td>
                  <td>081234567890</td>
                  <td><span class="badge bg-success">Aktif</span></td>
                </tr>
                <tr>
                  <td>2</td>
                  <td>Jane Smith</td>
                  <td>jane@example.com</td>
                  <td>081298765432</td>
                  <td><span class="badge bg-danger">Nonaktif</span></td>
                </tr>
                <tr>
                  <td>3</td>
                  <td>Mark Lee</td>
                  <td>mark@example.com</td>
                  <td>081223344556</td>
                  <td><span class="badge bg-success">Aktif</span></td>

                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Search Script -->
    <script>
      document.getElementById("searchInput").addEventListener("keyup", function () {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#memberTable tbody tr");

        rows.forEach(row => {
          let text = row.textContent.toLowerCase();
          row.style.display = text.includes(filter) ? "" : "none";
        });
      });
    </script>
  </body>
</html>
