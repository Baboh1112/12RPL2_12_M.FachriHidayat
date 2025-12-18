<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has staff role
requireRole('staf');

$error_message = '';
$success_message = '';

// Show success after PRG from form_revisi_proyek
if (isset($_GET['revised']) && $_GET['revised'] === '1') {
    $success_message = 'Revisi proyek berhasil dikirim! Menunggu persetujuan admin.';
}

// Get projects that need revision (dual schema)
$conn = getDatabaseConnection();
// Try legacy schema first
$query_legacy = "SELECT p.*, u.username, u.full_name, NULL as client_name 
                 FROM proyek p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE p.status = 'revisi' AND p.user_id = ? 
                 ORDER BY p.id DESC";
$result = executeQuery($conn, $query_legacy, [$_SESSION['user_id']]);
$use_new_schema = false;
if ($result === false || mysqli_num_rows($result) === 0) {
    // Fallback to new schema
    $query_new = "SELECT p.*, u.username, u.full_name, c.client_name 
                  FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  LEFT JOIN clients c ON p.client_id = c.id 
                  WHERE p.status = 'needs_revision' AND p.user_id = ? 
                  ORDER BY p.updated_at DESC";
    $result_new = executeQuery($conn, $query_new, [$_SESSION['user_id']]);
    if ($result_new !== false) {
        $result = $result_new;
        $use_new_schema = true;
    }
}
closeDatabaseConnection($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisi Proyek - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <style>
        .revision-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-left: 4px solid var(--warning-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }
        
        .revision-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }
        
        .revision-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        
        .project-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 8px 0;
        }
        
        .revision-badge {
            background: var(--warning-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .admin-comments {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
        }
        
        .admin-comments h4 {
            color: var(--danger-color);
            margin: 0 0 8px 0;
            font-size: 14px;
            font-weight: 600;
        }
        
        .admin-comments p {
            color: var(--text-secondary);
            margin: 0;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .project-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        
        .meta-label {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        
        .meta-value {
            font-size: 14px;
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .revision-btn {
            background: var(--warning-color);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            width: 100%;
        }
        
        .revision-btn:hover {
            background: #d97706;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        @media (min-width: 768px) {
            .project-meta {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .revision-btn {
                width: auto;
                min-width: 120px;
            }
        }
    </style>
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
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--warning-color), #f59e0b); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">🔄</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Revisi Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Proyek yang Perlu Direvisi</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Proyek yang memerlukan perbaikan berdasarkan komentar admin</p>
        </div>

        <?php if ($success_message): ?>
            <div class="status-message success-msg" style="margin-bottom: 24px;">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div style="margin-bottom: 24px;">
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <?php 
                        $display_name = $use_new_schema ? ($row['project_name'] ?? '-') : ($row['nama_proyek'] ?? '-');
                        $display_location = $use_new_schema ? ($row['location'] ?? '-') : ($row['lokasi'] ?? '-');
                        $display_budget = $use_new_schema ? ($row['estimated_budget'] ?? null) : ($row['estimasi_biaya'] ?? null);
                        $display_start = $use_new_schema ? ($row['start_date'] ?? null) : ($row['waktu_pelaksanaan'] ?? null);
                        $display_notes = $use_new_schema ? ($row['notes'] ?? '') : ($row['catatan'] ?? '');
                        $created = $use_new_schema ? ($row['created_at'] ?? null) : ($row['created_at'] ?? null);
                        $updated = $use_new_schema ? ($row['updated_at'] ?? null) : ($row['updated_at'] ?? null);
                    ?>
                    <div class="revision-card">
                        <div class="revision-header">
                            <div>
                                <h3 class="project-title"><?= htmlspecialchars($display_name) ?></h3>
                                <p style="color: var(--text-muted); font-size: 12px; margin: 0;">
                                    <?php if (!empty($created)): ?>
                                        Diajukan pada <?= date('d/m/Y H:i', strtotime($created)) ?>
                                    <?php else: ?>
                                        Diajukan pada -
                                    <?php endif; ?>
                                    •
                                    <?php if (!empty($updated)): ?>
                                        Terakhir diperbarui <?= date('d/m/Y H:i', strtotime($updated)) ?>
                                    <?php else: ?>
                                        Terakhir diperbarui -
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="revision-badge">Perlu Revisi</span>
                        </div>
                        
                        <?php if (!empty($display_notes)): ?>
                            <div class="admin-comments">
                                <h4>📝 Komentar Admin:</h4>
                                <p><?= htmlspecialchars($display_notes) ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="project-meta">
                            <div class="meta-item">
                                <span class="meta-label">Klien</span>
                                <span class="meta-value"><?= htmlspecialchars(($row['client_name'] ?? '-') ?: '-') ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Lokasi</span>
                                <span class="meta-value"><?= htmlspecialchars($display_location ?: '-') ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Estimasi Biaya</span>
                                <span class="meta-value">
                                    <?php if (!empty($display_budget)): ?>
                                        Rp <?= number_format($display_budget, 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Tanggal Mulai</span>
                                <span class="meta-value">
                                    <?php if (!empty($display_start)): ?>
                                        <?= date('d/m/Y', strtotime($display_start)) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        
                        <button onclick="openRevisionForm(<?= $row['id'] ?>)" class="revision-btn">
                            🔄 Revisi Proyek
                        </button>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
                <div style="font-size: 48px; margin-bottom: 16px;">✅</div>
                <h3 style="color: var(--text-primary); margin-bottom: 8px;">Tidak Ada Revisi</h3>
                <p>Semua proyek Anda sudah sesuai dan tidak memerlukan revisi.</p>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 24px;">
            <a href="staf_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <script>
        function openRevisionForm(projectId) {
            // Redirect to revision form with project ID
            window.location.href = 'form_revisi_proyek.php?id=' + projectId;
        }
    </script>
</body>
</html>
