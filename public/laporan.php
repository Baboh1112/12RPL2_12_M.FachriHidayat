<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");
$user_id = $_SESSION['user_id'];
$result = mysqli_query($conn, "SELECT * FROM proyek WHERE user_id='$user_id'");
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);"><?= ucfirst($user['role']) ?> Panel</span>
                <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">📈</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Laporan Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Laporan</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Lihat laporan proyek Anda</p>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-bottom:12px;">
            <a href="laporan_pdf.php" class="btn btn-primary">Export PDF</a>
        </div>

        <div class="data-table table-wrapper table-sticky">
            <table style="width: 100%; min-width: 900px;">
                <thead>
                    <tr>
                        <th>Nama Proyek</th>
                        <th>Lokasi</th>
                        <th class="table-nowrap">Estimasi Biaya</th>
                        <th>Status</th>
                        <th class="table-nowrap">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama_proyek']) ?></td>
                        <td><?= htmlspecialchars($row['lokasi']) ?></td>
                        <td>Rp <?= number_format($row['estimasi_biaya'], 0, ',', '.') ?></td>
                        <td>
                            <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; 
                                background: <?= $row['status'] == 'approved' ? 'rgba(16, 185, 129, 0.1)' : ($row['status'] == 'rejected' ? 'rgba(239, 68, 68, 0.1)' : 'rgba(249, 115, 22, 0.1)'); ?>; 
                                color: <?= $row['status'] == 'approved' ? 'var(--success-color)' : ($row['status'] == 'rejected' ? 'var(--danger-color)' : 'var(--warning-color)'); ?>;">
                                <?= ucfirst(htmlspecialchars($row['status'])) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y', strtotime($row['waktu_pelaksanaan'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>