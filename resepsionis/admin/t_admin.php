<?php
session_start();
include '../koneksi.php';

// Ambil ID admin yang sedang login dari sesi
$admin_id = $_SESSION['admin_id'];

// Batas data per halaman
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Cek koneksi database
if (!$conn) {
  die("Koneksi gagal: " . mysqli_connect_error());
}

// Ambil data admin, kecuali yang sedang login
$result = mysqli_query($conn, "SELECT * FROM admin WHERE id != $admin_id LIMIT $start, $limit");
if (!$result) {
  die("Gagal ambil data admin: " . mysqli_error($conn));
}

// Hitung total data (tanpa admin login)
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM admin WHERE id != $admin_id");
if (!$total_result) {
  die("Gagal hitung data: " . mysqli_error($conn));
}
$total_row = mysqli_fetch_assoc($total_result);
$total_data = $total_row['total'];
$total_page = ceil($total_data / $limit);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body {
    background: linear-gradient(to right, #e0eafc, #cfdef3); /* gradasi biru lembut */
    padding: 30px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  }

  .table-container {
    background: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
  }

  h4 {
    color: #2c3e50;
    font-weight: bold;
  }

  table thead {
    background: #3498db; /* biru cerah */
    color: white;
  }

  .table tbody tr:hover {
    background-color: #f2f9ff;
  }

  .btn {
    border-radius: 8px;
  }

  .btn-success {
    background-color: #2ecc71;
    border-color: #2ecc71;
  }

  .btn-success:hover {
    background-color: #2ecc71;
    border-color: #2ecc71;
  }

  .btn-danger {
    background-color: #b9afaecc;
    border-color: #b9afaecc;
  }

  .btn-danger:hover {
    background-color: #c0392b;
    border-color: #c0392b;
  }

  .btn-outline-success {
    border-color: #2ecc71;
    color: #2ecc71;
  }

  .btn-outline-success:hover {
    background-color: #2ecc71;
    color: white;
  }

  .btn-outline-secondary {
    border-color: #95a5a6;
    color: #95a5a6;
  }

  .btn-outline-secondary:hover {
    background-color: #95a5a6;
    color: white;
  }

  .pagination .page-item .page-link {
    color: #3498db;
  }

  .pagination .page-item.active .page-link {
    background-color: #3498db;
    border-color: #3498db;
    color: white;
  }

  .pagination .page-item .page-link:hover {
    background-color: #ecf0f1;
  }
</style>

</head>
<body>

<div class="container table-container">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Data Admin</h4>
    <div>
      <a href="create_admin.php" class="btn btn-success me-2">+ Tambah Admin</a>
     <a href="dashboard.php" class="btn btn-secondary">Kembali</a>

    </div>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>Username</th>
        <th>Email</th>
        <th>Level</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $no = $start + 1;
      while ($row = mysqli_fetch_assoc($result)) :
      ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['level']) ?></td>
          <td>
            <?php if ($row['level'] == 'on'): ?>
              <a href='tooggle.php?id=<?= $row['id'] ?>&level=off' class='btn btn-sm btn-outline-secondary'>Nonaktifkan</a>
            <?php else: ?>
              <a href='tooggle.php?id=<?= $row['id'] ?>&level=on' class='btn btn-sm btn-outline-success'>Aktifkan</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Pagination -->
  <nav>
    <ul class="pagination justify-content-center">
      <?php if ($page > 1): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page - 1 ?>">&laquo;</a>
        </li>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $total_page; $i++): ?>
        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>

      <?php if ($page < $total_page): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page + 1 ?>">&raquo;</a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</div>

<script>
// Hapus admin otomatis yang level-nya kosong (optional & demo only)
setTimeout(() => {
  fetch('delete.php')
    .then(response => response.text())
    .then(data => {
      console.log("Respon dari delete.php:", data);
      if (data.includes("berhasil")) {
        location.reload();
      }
    })
    .catch(error => console.error("Gagal auto-delete:", error));
}, 10000); // 10 detik
</script>

</body>
</html>