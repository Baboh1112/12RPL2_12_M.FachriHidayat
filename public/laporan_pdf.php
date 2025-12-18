<?php
require_once 'includes/config_simple.php';

// Auth: allow all logged-in roles, scope data by role
requireLogin();
$role = strtolower($_SESSION['role'] ?? '');
$user_id = $_SESSION['user_id'];

// Optional filters
$start = isset($_GET['start']) ? $_GET['start'] : '';
$end = isset($_GET['end']) ? $_GET['end'] : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$conn = getDatabaseConnection();
$rows = [];

// Helper to check date range
function within_range($dateStr, $start, $end) {
    if (!$dateStr) return false;
    $ts = strtotime($dateStr);
    if ($start && $ts < strtotime($start)) return false;
    if ($end && $ts > strtotime($end)) return false;
    return true;
}

// Legacy: proyek
$legacy_check = executeQuery($conn, "SHOW TABLES LIKE 'proyek'");
if ($legacy_check && mysqli_num_rows($legacy_check) > 0) {
    // Scope by role
    if (in_array($role, ['admin','manajer','manager'])) {
        $res_legacy = executeQuery($conn, "SELECT p.id, p.nama_proyek, p.lokasi, p.estimasi_biaya, p.status, p.waktu_pelaksanaan, u.full_name, u.username FROM proyek p JOIN users u ON p.user_id=u.id ORDER BY p.id DESC");
    } else {
        $res_legacy = executeQuery($conn, "SELECT p.id, p.nama_proyek, p.lokasi, p.estimasi_biaya, p.status, p.waktu_pelaksanaan, u.full_name, u.username FROM proyek p JOIN users u ON p.user_id=u.id WHERE p.user_id = ? ORDER BY p.id DESC", [$user_id]);
    }
    while ($res_legacy && ($r = mysqli_fetch_assoc($res_legacy))) {
        // Apply filters
        if ($status_filter && strtolower($r['status']) !== strtolower($status_filter)) continue;
        if ($start || $end) {
            if (!within_range($r['waktu_pelaksanaan'] ?? null, $start, $end)) continue;
        }
        $rows[] = [
            'name' => $r['nama_proyek'] ?? '-',
            'location' => $r['lokasi'] ?? '-',
            'budget' => $r['estimasi_biaya'] ?? null,
            'status' => $r['status'] ?? '-',
            'date' => $r['waktu_pelaksanaan'] ?? null,
            'owner' => ($r['full_name'] ?: $r['username'] ?: '-')
        ];
    }
}

// New: projects
$new_check = executeQuery($conn, "SHOW TABLES LIKE 'projects'");
if ($new_check && mysqli_num_rows($new_check) > 0) {
    if (in_array($role, ['admin','manajer','manager'])) {
        $res_new = executeQuery($conn, "SELECT p.id, p.project_name, p.location, p.estimated_budget, p.status, p.start_date, u.full_name, u.username FROM projects p JOIN users u ON p.user_id=u.id ORDER BY p.id DESC");
    } else {
        $res_new = executeQuery($conn, "SELECT p.id, p.project_name, p.location, p.estimated_budget, p.status, p.start_date, u.full_name, u.username FROM projects p JOIN users u ON p.user_id=u.id WHERE p.user_id = ? ORDER BY p.id DESC", [$user_id]);
    }
    $status_map = [
        'approved' => 'disetujui',
        'rejected' => 'ditolak',
        'needs_revision' => 'revisi',
        'pending_approval' => 'menunggu_verifikasi'
    ];
    while ($res_new && ($r = mysqli_fetch_assoc($res_new))) {
        $mapped = $status_map[$r['status']] ?? ($r['status'] ?? '-');
        if ($status_filter && strtolower($mapped) !== strtolower($status_filter)) continue;
        if ($start || $end) {
            if (!within_range($r['start_date'] ?? null, $start, $end)) continue;
        }
        $rows[] = [
            'name' => $r['project_name'] ?? '-',
            'location' => $r['location'] ?? '-',
            'budget' => $r['estimated_budget'] ?? null,
            'status' => $mapped,
            'date' => $r['start_date'] ?? null,
            'owner' => ($r['full_name'] ?: $r['username'] ?: '-')
        ];
    }
}

closeDatabaseConnection($conn);

// Sort by date desc
usort($rows, function($a,$b){
    $ta = strtotime($a['date'] ?: '1970-01-01');
    $tb = strtotime($b['date'] ?: '1970-01-01');
    return $tb <=> $ta;
});

// Build printable HTML (use browser Print to PDF)
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Laporan Proyek</title>
<style>
    body { font-family: Arial, sans-serif; color: #111827; }
    .header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; }
    .title { font-size:20px; font-weight:700; }
    .meta { font-size:12px; color:#6b7280; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border:1px solid #e5e7eb; padding:8px; font-size:12px; }
    th { background:#f97316; color:#fff; text-align:left; }
    .right { text-align:right; }
    .badge { padding:2px 8px; border-radius:9999px; font-weight:600; font-size:11px; }
    .bg-green { background:rgba(16,185,129,.1); color:#059669; }
    .bg-red { background:rgba(239,68,68,.1); color:#dc2626; }
    .bg-orange { background:rgba(249,115,22,.1); color:#d97706; }
    .bg-blue { background:rgba(37,99,235,.1); color:#2563eb; }
    /* Letterhead (kop surat) */
    .letterhead { display:flex; align-items:center; gap:12px; border-bottom:2px solid #111827; padding-bottom:8px; margin-bottom:12px; }
    .letterhead img { width:64px; height:64px; object-fit:contain; }
    .letterhead .org { display:flex; flex-direction:column; }
    .letterhead .org .org-name { font-weight:800; font-size:18px; color:#111827; }
    .letterhead .org .org-sub { font-size:12px; color:#6b7280; }
    /* Approval signature section */
    .approval { width:100%; margin-top:24px; display:flex; justify-content:flex-end; }
    .approval .sig-block { width:260px; text-align:center; }
    .approval .sig-title { font-size:12px; color:#374151; margin-bottom:56px; }
    .approval .sig-name { font-weight:700; font-size:13px; color:#111827; text-decoration:underline; }
    .approval .sig-role { font-size:12px; color:#374151; }
    @media print {
        .no-print { display:none; }
        .page { margin: 0; }
    }
</style>
</head>
<body>
<div class="letterhead">
    <img src="assets/img/WhatsApp%20Image%202025-08-20%20at%2011.24.08_c4067d84_Nero_AI_Image_Upscaler_Photo_Face.jpeg" alt="Logo">
    <div class="org">
        <div class="org-name">Aplikasi Jurnal</div>
        <div class="org-sub">Sistem Pengajuan dan Persetujuan Proyek</div>
        <div class="org-sub">Jl. Contoh Alamat No. 123, Indonesia</div>
    </div>
    
</div>
<div class="header">
    <div>
        <div class="title">Rekap Laporan Proyek</div>
        <div class="meta">
            Dibuat oleh: <?= htmlspecialchars($_SESSION['full_name'] ?? ($_SESSION['username'] ?? '')) ?><br>
            Tanggal cetak: <?= date('d/m/Y H:i') ?>
        </div>
    </div>
    <div class="meta">
        Filter:
        <?php if ($start || $end): ?>
            Periode <?= htmlspecialchars($start ?: '-') ?> s/d <?= htmlspecialchars($end ?: '-') ?><br>
        <?php endif; ?>
        Status: <?= htmlspecialchars($status_filter ?: 'Semua') ?>
    </div>
</div>
<table>
    <thead>
        <tr>
            <th>Nama Proyek</th>
            <th>Pengaju</th>
            <th>Lokasi</th>
            <th>Estimasi Biaya</th>
            <th>Status</th>
            <th>Tanggal</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($rows) === 0): ?>
        <tr><td colspan="6" style="text-align:center; color:#6b7280;">Tidak ada data untuk filter yang dipilih</td></tr>
    <?php else: ?>
        <?php foreach ($rows as $r): 
            $badgeClass = $r['status']==='disetujui'?'bg-green':($r['status']==='ditolak'?'bg-red':($r['status']==='revisi'?'bg-orange':'bg-blue'));
        ?>
        <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['owner']) ?></td>
            <td><?= htmlspecialchars($r['location']) ?></td>
            <td class="right">
                <?php if (!empty($r['budget'])): ?>
                    Rp <?= number_format((float)$r['budget'], 0, ',', '.') ?>
                <?php else: ?>-
                <?php endif; ?>
            </td>
            <td><span class="badge <?= $badgeClass ?>"><?= strtoupper(htmlspecialchars($r['status'])) ?></span></td>
            <td><?= $r['date'] ? date('d/m/Y', strtotime($r['date'])) : '-' ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<div class="approval">
    <div class="sig-block">
        <div class="sig-title">Disetujui oleh</div>
        <div class="sig-name">Kariaman Saragih</div>
        <div class="sig-role">Direktur Utama</div>
    </div>
    
</div>
<div class="no-print" style="margin-top:16px; display:flex; gap:8px;">
    <button onclick="window.print()" style="padding:8px 12px; background:#2563eb; color:white; border:none; border-radius:6px; cursor:pointer;">Cetak / Simpan PDF</button>
    <a href="<?php echo htmlspecialchars(($role==='admin'?'admin_dashboard.php':($role==='manajer'||$role==='manager'?'manajer_dashboard.php':'staf_dashboard.php'))); ?>" style="padding:8px 12px; background:#6b7280; color:white; border-radius:6px; text-decoration:none;">Kembali</a>
</div>
<script>
// Optional: auto-print when opened
// window.print();
</script>
</body>
</html>
