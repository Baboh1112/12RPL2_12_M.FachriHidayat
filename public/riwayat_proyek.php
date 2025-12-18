<?php
require_once 'includes/config_simple.php';

// Keep session alive and ensure user is authenticated as staf
requireRole('staf');

$conn = getDatabaseConnection();
$user_id = $_SESSION['user_id'];

// Collect legacy projects
$rows = [];
$legacy_check = executeQuery($conn, "SHOW TABLES LIKE 'proyek'");
if ($legacy_check && mysqli_num_rows($legacy_check) > 0) {
    $res_legacy = executeQuery($conn, "SELECT id, nama_proyek, lokasi, estimasi_biaya, waktu_pelaksanaan, status, catatan FROM proyek WHERE user_id = ? ORDER BY id DESC", [$user_id]);
    while ($res_legacy && ($r = mysqli_fetch_assoc($res_legacy))) {
        $rows[] = [
            'name' => $r['nama_proyek'] ?? '-',
            'location' => $r['lokasi'] ?? '-',
            'budget' => $r['estimasi_biaya'] ?? null,
            'start' => $r['waktu_pelaksanaan'] ?? null,
            'status' => $r['status'] ?? '',
            'notes' => $r['catatan'] ?? '',
            'created_at' => null,
            'updated_at' => null,
        ];
    }
}

// Collect new schema projects
$new_check = executeQuery($conn, "SHOW TABLES LIKE 'projects'");
if ($new_check && mysqli_num_rows($new_check) > 0) {
    $res_new = executeQuery($conn, "SELECT id, project_name, location, estimated_budget, start_date, status, notes, created_at, updated_at FROM projects WHERE user_id = ? ORDER BY id DESC", [$user_id]);
    while ($res_new && ($r = mysqli_fetch_assoc($res_new))) {
        // Map new statuses to legacy-like labels for display consistency
        $status_map = [
            'approved' => 'disetujui',
            'rejected' => 'ditolak',
            'needs_revision' => 'revisi',
            'pending_approval' => 'menunggu_verifikasi'
        ];
        $rows[] = [
            'name' => $r['project_name'] ?? '-',
            'location' => $r['location'] ?? '-',
            'budget' => $r['estimated_budget'] ?? null,
            'start' => $r['start_date'] ?? null,
            'status' => $status_map[$r['status']] ?? ($r['status'] ?? ''),
            'notes' => $r['notes'] ?? '',
            'created_at' => $r['created_at'] ?? null,
            'updated_at' => $r['updated_at'] ?? null,
        ];
    }
}

closeDatabaseConnection($conn);

// Sort by created_at/updated_at desc if present
usort($rows, function($a, $b) {
    $ta = strtotime($a['updated_at'] ?: $a['created_at'] ?: '1970-01-01');
    $tb = strtotime($b['updated_at'] ?: $b['created_at'] ?: '1970-01-01');
    return $tb <=> $ta;
});
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Proyek - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="staf_dashboard.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Staf Panel</span>
                <a href="staf_dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">📋</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Riwayat Proyek Saya
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Staf</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Lihat riwayat proyek yang telah diajukan</p>
        </div>

        <div class="data-table">
            <div id="scrollArea" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table style="width: 100%; min-width: 900px;">
                    <thead>
                        <tr>
                            <th>Nama Proyek</th>
                            <th>Lokasi</th>
                            <th>Estimasi Biaya</th>
                            <th>Waktu Pelaksanaan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['location']) ?></td>
                            <td>
                                <?php if (!empty($row['budget'])): ?>
                                    Rp <?= number_format((float)$row['budget'], 0, ',', '.') ?>
                                <?php else: ?>-
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['start'])): ?>
                                    <?= date('d/m/Y', strtotime($row['start'])) ?>
                                <?php else: ?>-
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; 
                                    background: <?= ($row['status'] === 'disetujui') ? 'rgba(16, 185, 129, 0.1)' : (($row['status'] === 'ditolak') ? 'rgba(239, 68, 68, 0.1)' : 'rgba(249, 115, 22, 0.1)'); ?>; 
                                    color: <?= ($row['status'] === 'disetujui') ? 'var(--success-color)' : (($row['status'] === 'ditolak') ? 'var(--danger-color)' : 'var(--warning-color)'); ?>;">
                                    <?= ucfirst(htmlspecialchars($row['status'])) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 12px; display: flex; align-items: center; gap: 12px;">
                <span style="color: var(--text-secondary); font-size: 12px;">Geser</span>
                <input id="hScroll" type="range" min="0" max="0" value="0" style="flex:1;">
            </div>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="staf_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
    <script>
    (function(){
        var area = document.getElementById('scrollArea');
        var slider = document.getElementById('hScroll');
        if(!area || !slider) return;
        function syncMax(){
            var max = Math.max(0, area.scrollWidth - area.clientWidth);
            slider.max = String(max);
            if(parseInt(slider.value,10) > max){ slider.value = String(max); }
        }
        function fromSlider(){ area.scrollLeft = parseInt(slider.value,10) || 0; }
        function fromArea(){ slider.value = String(area.scrollLeft); }
        window.addEventListener('resize', syncMax);
        slider.addEventListener('input', fromSlider);
        area.addEventListener('scroll', fromArea);
        syncMax();
        fromArea();
    })();
    </script>
</body>
</html>