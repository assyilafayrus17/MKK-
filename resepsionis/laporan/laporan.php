<?php
// --- Koneksi ke database ---
$host = "localhost";
$user = "root";
$pass = "";
$db   = "resepsionis";

$koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// --- Tahun sekarang ---
$tahun_sekarang = (int) date("Y");

// --- Ambil filter tahun, validasi input supaya dalam range ---
$tahun_filter = isset($_GET['tahun']) ? (int)$_GET['tahun'] : $tahun_sekarang;
if ($tahun_filter < 2019) $tahun_filter = 2019;
if ($tahun_filter > $tahun_sekarang + 5) $tahun_filter = $tahun_sekarang + 5; // misal max 5 tahun ke depan

// --- Ambil tahun terakhir dari data tamu di database ---
$resultMaxTahun = $koneksi->query("SELECT MAX(YEAR(tanggal)) AS max_tahun FROM tamu");
$rowMaxTahun = $resultMaxTahun->fetch_assoc();
$max_tahun_db = (int) $rowMaxTahun['max_tahun'];

// Tentukan tahun terakhir untuk dropdown, paling kecil tahun sekarang atau max di db
$tahun_terakhir = max($tahun_sekarang, $max_tahun_db);

// --- Ambil data tamu terakhir sesuai tahun filter ---
$stmt = $koneksi->prepare("SELECT nama, tanggal FROM tamu WHERE YEAR(tanggal) = ? ORDER BY tanggal DESC LIMIT 1");
$stmt->bind_param("i", $tahun_filter);
$stmt->execute();
$resultTamu = $stmt->get_result();
$tamu = $resultTamu->fetch_assoc();
$stmt->close();

// --- Ambil data grafik per bulan ---
$stmt2 = $koneksi->prepare("SELECT MONTH(tanggal) AS bulan, COUNT(*) AS jumlah FROM tamu WHERE YEAR(tanggal) = ? GROUP BY bulan ORDER BY bulan");
$stmt2->bind_param("i", $tahun_filter);
$stmt2->execute();
$resultGrafik = $stmt2->get_result();

$data_grafik = [];
while ($row = $resultGrafik->fetch_assoc()) {
    $data_grafik[] = $row;
}
$stmt2->close();

// Nama bulan
$nama_bulan = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
    5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
    9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Laporan Tamu</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            background: #f4f7fb;
            color: #333;
        }
        .container {
            max-width: 950px;
            margin: 40px auto;
            padding: 20px;
        }
        h2 {
            text-align: center;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 30px;
        }
        h5 {
            color: #34495e;
        }
        .card {
            border-radius: 14px;
            box-shadow: 0px 6px 18px rgba(0,0,0,0.08);
            border: none;
        }
        .input-group-text {
            border-radius: 8px 0 0 8px;
        }
        .form-select {
            border-radius: 0 8px 8px 0;
        }
        .info-box {
            background: linear-gradient(135deg, #e8f0ff, #ffffff);
            border: 1px solid #dce6f7;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
            box-shadow: 0px 3px 10px rgba(0,0,0,0.05);
        }
        .info-box p {
            margin: 5px 0;
            font-size: 15px;
        }
        .info-box strong {
            color: #2c3e50;
        }
        .btn-custom {
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 500;
        }
        .btn-secondary {
            background: #6c757d;
            border: none;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .btn-success {
            background: #28a745;
            border: none;
        }
        .btn-success:hover {
            background: #218838;
        }
        canvas {
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="container">

    <h2>📑 Laporan Tamu</h2>

    <!-- Filter Tahun -->
    <div class="text-center mb-4">
        <form method="GET" action="" class="d-inline-block">
            <div class="input-group">
                <label class="input-group-text bg-primary text-white fw-bold" for="tahun">Tahun</label>
                <select name="tahun" id="tahun" class="form-select" onchange="this.form.submit()">
                    <?php for ($t = 2019; $t <= $tahun_terakhir; $t++): ?>
                        <option value="<?= $t ?>" <?= ($t == $tahun_filter) ? 'selected' : '' ?>>
                            <?= $t ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Tamu Terakhir -->
    <div class="info-box">
        <h5 class="fw-bold mb-3">👤 Tamu Terakhir Datang (Tahun <?= $tahun_filter ?>)</h5>
        <?php if ($tamu): ?>
            <p><strong>Nama:</strong> <?= htmlspecialchars($tamu['nama']) ?></p>
            <p><strong>Tanggal:</strong> <?= htmlspecialchars($tamu['tanggal']) ?></p>
        <?php else: ?>
            <p class="text-muted">Belum ada tamu di tahun <?= $tahun_filter ?>.</p>
        <?php endif; ?>
    </div>

    <!-- Grafik -->
    <div class="card p-4 mb-4">
        <h5 class="fw-bold text-center">📊 Grafik Tamu per Bulan Tahun <?= $tahun_filter ?></h5>
        <canvas id="grafikTamu"></canvas>
        <?php if (empty($data_grafik)): ?>
            <p class="text-center text-muted mt-3">Belum ada data tamu untuk tahun ini.</p>
        <?php endif; ?>
    </div>

    <!-- Tombol Aksi -->
    <div class="text-center">
        <a href="../admin/dashboard.php" class="btn btn-secondary btn-custom me-2">⬅️ Kembali</a>
        <button type="button" class="btn btn-success btn-custom" onclick="downloadChart()">⬇️ Download Grafik</button>
    </div>
</div>

<script>
    const dataGrafik = <?= json_encode($data_grafik) ?>;
    const namaBulan = <?= json_encode($nama_bulan) ?>;

    const labels = [];
    const dataJumlah = [];

    for (let i = 1; i <= 12; i++) {
        labels.push(namaBulan[i]);
        const found = dataGrafik.find(item => item.bulan == i);
        dataJumlah.push(found ? parseInt(found.jumlah) : 0);
    }

    const ctx = document.getElementById('grafikTamu').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Tamu',
                data: dataJumlah,
                backgroundColor: 'rgba(54,162,235,0.7)',
                borderColor: '#2980b9',
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false }},
            scales: { y: { beginAtZero: true }}
        }
    });

    // Fungsi download grafik sebagai PNG
    function downloadChart() {
        const link = document.createElement('a');
        link.href = chart.toBase64Image();
        link.download = "laporan_tamu_<?= $tahun_filter ?>.png";
        link.click();
    }
</script>
</body>
</html>
