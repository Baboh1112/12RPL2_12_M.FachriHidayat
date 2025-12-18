<?php
session_start();
$include_path = 'includes/config_simple.php';
if (file_exists($include_path)) { require_once $include_path; }
if (function_exists('requireLogin')) { requireLogin(); }
$role = strtolower($_SESSION['role'] ?? '');
if ($role !== 'admin' && $role !== 'manajer' && $role !== 'manager') {
    header("Location: login.php");
    exit;
}
$dashboard = match($role) {
    'admin' => 'admin_dashboard.php',
    'manajer', 'manager' => 'manajer_dashboard.php',
    default => 'staf_dashboard.php'
};
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");
$result = mysqli_query($conn, "SELECT p.*, u.username FROM proyek p JOIN users u ON p.user_id = u.id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Admin - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="<?= $dashboard ?>" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);"><?php echo ucfirst($role ?: 'user'); ?> Panel</span>
                <a href="<?= $dashboard ?>" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">📊</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Laporan Pengajuan Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Administrasi</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Lihat laporan semua pengajuan proyek</p>
        </div>

        <div class="data-table">
            <div class="table-wrapper table-sticky">
                <table style="width: 100%; min-width: 900px;">
                    <thead>
                        <tr>
                            <th>Nama Proyek</th>
                            <th>Pengaju</th>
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
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['lokasi']) ?></td>
                            <td>Rp <?= number_format($row['estimasi_biaya'], 0, ',', '.') ?></td>
                            <td>
                                <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; 
                                    background: <?= $row['status'] == 'disetujui' ? 'rgba(16, 185, 129, 0.1)' : ($row['status'] == 'ditolak' ? 'rgba(239, 68, 68, 0.1)' : 'rgba(249, 115, 22, 0.1)'); ?>; 
                                    color: <?= $row['status'] == 'disetujui' ? 'var(--success-color)' : ($row['status'] == 'ditolak' ? 'var(--danger-color)' : 'var(--warning-color)'); ?>;">
                                    <?= ucfirst(htmlspecialchars($row['status'])) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['waktu_pelaksanaan'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="<?= $dashboard ?>" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>