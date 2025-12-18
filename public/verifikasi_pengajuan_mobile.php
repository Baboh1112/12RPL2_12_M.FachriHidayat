<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has admin role
requireLogin();
// Allow admin and manager roles
$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['admin','manajer','manager'])) {
    header("Location: login.php");
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        $project_id = filter_var($_POST['project_id'] ?? 0, FILTER_VALIDATE_INT);
        $status = sanitizeInput($_POST['status'] ?? '');
        $comments = sanitizeInput($_POST['comments'] ?? '');
        
        if ($project_id && !empty($status)) {
            $conn = getDatabaseConnection();
            
            // Map statuses for both schemas
            $legacy_status = in_array($status, ['disetujui','ditolak','revisi']) ? $status : 'menunggu_verifikasi';
            $new_status = match($status) {
                'disetujui' => 'approved',
                'ditolak' => 'rejected',
                'revisi' => 'needs_revision',
                default => 'pending_approval'
            };
            
            // Try legacy update first
            $result = executeQuery($conn, "UPDATE proyek SET status = ?, catatan = ? WHERE id = ?", [$legacy_status, $comments, $project_id]);
            $updated_schema = 'legacy';
            if ($result === false) {
                // Fallback to new schema
                $result = executeQuery($conn, "UPDATE projects SET status = ?, notes = ? WHERE id = ?", [$new_status, $comments, $project_id]);
                if ($result !== false) {
                    $updated_schema = 'new';
                }
            }
            
            if ($result) {
                // Log activity
                logActivity('project_verified', $updated_schema === 'new' ? 'projects' : 'proyek', $project_id, null, [
                    'status' => $updated_schema === 'new' ? $new_status : $legacy_status,
                    'comments' => $comments
                ]);

                // Create notification for project owner
                $project_query = $updated_schema === 'new' ? "SELECT user_id FROM projects WHERE id = ?" : "SELECT user_id FROM proyek WHERE id = ?";
                $project_result = executeQuery($conn, $project_query, [$project_id]);
                $project_data = mysqli_fetch_assoc($project_result);
                if ($project_data) {
                    if ($updated_schema === 'new') {
                        $notification_title = match($new_status) {
                            'approved' => 'Proyek Disetujui',
                            'rejected' => 'Proyek Ditolak',
                            'needs_revision' => 'Proyek Perlu Revisi',
                            default => 'Status Proyek Diperbarui'
                        };
                        $notification_message = match($new_status) {
                            'approved' => 'Proyek Anda telah disetujui oleh admin.',
                            'rejected' => 'Proyek Anda ditolak oleh admin.',
                            'needs_revision' => 'Proyek Anda perlu direvisi berdasarkan komentar admin. Silakan buka menu Revisi untuk memperbaiki pengajuan.',
                            default => 'Status proyek Anda telah diperbarui.'
                        };
                        $notif_type = $new_status === 'approved' ? 'success' : ($new_status === 'rejected' ? 'error' : 'warning');
                    } else {
                        $notification_title = match($legacy_status) {
                            'disetujui' => 'Proyek Disetujui',
                            'ditolak' => 'Proyek Ditolak',
                            'revisi' => 'Proyek Perlu Revisi',
                            default => 'Status Proyek Diperbarui'
                        };
                        $notification_message = match($legacy_status) {
                            'disetujui' => 'Proyek Anda telah disetujui oleh admin.',
                            'ditolak' => 'Proyek Anda ditolak oleh admin.',
                            'revisi' => 'Proyek Anda perlu direvisi berdasarkan komentar admin. Silakan buka menu Revisi untuk memperbaiki pengajuan.',
                            default => 'Status proyek Anda telah diperbarui.'
                        };
                        $notif_type = $legacy_status === 'disetujui' ? 'success' : ($legacy_status === 'ditolak' ? 'error' : 'warning');
                    }
                    createNotification(
                        $project_data['user_id'],
                        $notification_title,
                        $notification_message,
                        $notif_type,
                        $updated_schema === 'new' ? 'projects' : 'proyek',
                        $project_id
                    );
                }

                // Use PRG pattern to avoid resubmission and refresh list
                $_SESSION['flash_success'] = 'Status proyek berhasil diperbarui!';
                header('Location: ' . basename(__FILE__) . '?success=1');
                exit;
            } else {
                $_SESSION['flash_error'] = 'Gagal memperbarui status proyek.';
                header('Location: ' . basename(__FILE__) . '?error=1');
                exit;
            }
            
            closeDatabaseConnection($conn);
        } else {
            $error_message = 'Data yang dikirim tidak valid.';
        }
    }
}

// Get projects waiting for approval (dual schema)
$conn = getDatabaseConnection();
// Try legacy first
$query_legacy = "SELECT p.*, u.username, u.full_name, NULL as client_name 
                 FROM proyek p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE p.status = 'menunggu_verifikasi' 
                 ORDER BY p.id DESC";
$result = executeQuery($conn, $query_legacy);
if ($result === false || mysqli_num_rows($result) === 0) {
    $query_new = "SELECT p.*, u.username, u.full_name, c.client_name 
                  FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  LEFT JOIN clients c ON p.client_id = c.id 
                  WHERE p.status = 'pending_approval' 
                  ORDER BY p.created_at DESC";
    $result_new = executeQuery($conn, $query_new);
    if ($result_new !== false) {
        $result = $result_new;
    }
}
closeDatabaseConnection($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pengajuan - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <style>
        .project-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }
        
        .project-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }
        
        .project-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        
        .project-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 8px 0;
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
        
        .project-description {
            background: rgba(30, 64, 175, 0.05);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        
        .verification-btn {
            background: var(--primary-color);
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
        
        .verification-btn:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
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
            
            .verification-btn {
                width: auto;
                min-width: 120px;
            }
        }
    </style>
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="admin_dashboard.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>

    <!-- Modal Revisi -->
    <div id="revisionModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; backdrop-filter: blur(10px);">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 32px; width: min(640px, 92vw); max-height: 90vh; overflow-y: auto; box-shadow: var(--shadow-xl); box-sizing: border-box;">
            <h3 style="margin-bottom: 24px; color: var(--text-primary);">Minta Revisi Proyek</h3>
            <p id="revisionProjectName" style="margin-bottom: 16px; color: var(--text-secondary); font-weight: 600;"></p>
            <form method="POST" id="revisionForm">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="project_id" id="revisionProjectId">
                <input type="hidden" name="status" value="revisi">
                <div class="form-group">
                    <label class="form-label">Komentar/Keterangan Revisi</label>
                    <textarea name="comments" class="form-textarea" placeholder="Jelaskan apa saja yang perlu direvisi oleh pengaju" rows="4" required></textarea>
                </div>
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                    <button type="button" onclick="closeRevisionModal()" class="btn btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-warning">
                        Kirim Permintaan Revisi
                    </button>
                </div>
            </form>
        </div>
    </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Admin Panel</span>
                <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">✓</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Verifikasi Pengajuan Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Verifikasi</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Tinjau dan verifikasi pengajuan proyek baru</p>
        </div>

        <?php
            // Read flash messages for PRG
            if (isset($_GET['success']) && isset($_SESSION['flash_success'])) {
                $success_message = $_SESSION['flash_success'];
                unset($_SESSION['flash_success']);
            }
            if (isset($_GET['error']) && isset($_SESSION['flash_error'])) {
                $error_message = $_SESSION['flash_error'];
                unset($_SESSION['flash_error']);
            }
        ?>

        <?php if ($error_message): ?>
            <div class="status-message error-msg" style="margin-bottom: 24px;">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="status-message success-msg" style="margin-bottom: 24px;">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div style="margin-bottom: 24px;">
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="project-card">
                        <div class="project-header">
                            <div>
                                <h3 class="project-title"><?= htmlspecialchars($row['project_name']) ?></h3>
                                <p style="color: var(--text-muted); font-size: 12px; margin: 0;">
                                    Diajukan oleh <?= htmlspecialchars($row['full_name'] ?: $row['username']) ?> 
                                    pada <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if ($row['description']): ?>
                            <div class="project-description">
                                <?= htmlspecialchars($row['description']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="project-meta">
                            <div class="meta-item">
                                <span class="meta-label">Pengaju</span>
                                <span class="meta-value"><?= htmlspecialchars($row['full_name'] ?: $row['username']) ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Klien</span>
                                <span class="meta-value"><?= htmlspecialchars($row['client_name'] ?: '-') ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Lokasi</span>
                                <span class="meta-value"><?= htmlspecialchars($row['location'] ?: '-') ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Estimasi Biaya</span>
                                <span class="meta-value">
                                    <?php if ($row['estimated_budget']): ?>
                                        Rp <?= number_format($row['estimated_budget'], 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Tanggal Mulai</span>
                                <span class="meta-value">
                                    <?php if ($row['start_date']): ?>
                                        <?= date('d/m/Y', strtotime($row['start_date'])) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Status</span>
                                <span class="meta-value" style="color: var(--warning-color); font-weight: 600;">
                                    Menunggu Verifikasi
                                </span>
                            </div>
                        </div>
                        
                        <div style="display: grid; gap: 8px;">
                            <button onclick="showVerificationModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['project_name']) ?>')" class="verification-btn">
                                ✓ Verifikasi Proyek
                            </button>
                            <button onclick="showRevisionModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['project_name']) ?>')" class="revision-btn">
                                🔄 Minta Revisi
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
                <div style="font-size: 48px; margin-bottom: 16px;">📋</div>
                <h3 style="color: var(--text-primary); margin-bottom: 8px;">Tidak Ada Pengajuan</h3>
                <p>Tidak ada pengajuan proyek yang menunggu verifikasi saat ini.</p>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 24px;">
            <a href="admin_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Modal Verifikasi -->
    <div id="verificationModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; backdrop-filter: blur(10px);">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 32px; width: min(640px, 92vw); max-height: 90vh; overflow-y: auto; box-shadow: var(--shadow-xl); box-sizing: border-box;">
            <h3 style="margin-bottom: 24px; color: var(--text-primary);">Verifikasi Proyek</h3>
            <p id="projectName" style="margin-bottom: 24px; color: var(--text-secondary); font-weight: 600;"></p>
            
            <form method="POST" id="verificationForm">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="project_id" id="projectId">
                
                <div class="form-group">
                    <label class="form-label">Status Verifikasi</label>
                    <select name="status" class="form-input" required>
                        <option value="">Pilih Status</option>
                        <option value="disetujui">✅ Disetujui</option>
                        <option value="ditolak">❌ Ditolak</option>
                        <option value="revisi">🔄 Perlu Revisi</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Komentar/Keterangan</label>
                    <textarea name="comments" class="form-textarea" placeholder="Berikan komentar atau keterangan verifikasi..." rows="4"></textarea>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                    <button type="button" onclick="closeVerificationModal()" class="btn btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showVerificationModal(projectId, projectName) {
            document.getElementById('projectId').value = projectId;
            document.getElementById('projectName').textContent = 'Proyek: ' + projectName;
            document.getElementById('verificationModal').style.display = 'block';
            
            // Reset form
            document.getElementById('verificationForm').reset();
            document.getElementById('projectId').value = projectId;
        }
        
        function closeVerificationModal() {
            document.getElementById('verificationModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('verificationModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeVerificationModal();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeVerificationModal();
            }
        });

        function showRevisionModal(projectId, projectName) {
            document.getElementById('revisionProjectId').value = projectId;
            document.getElementById('revisionProjectName').textContent = 'Proyek: ' + projectName;
            const form = document.getElementById('revisionForm');
            form.reset();
            document.getElementById('revisionProjectId').value = projectId;
            document.getElementById('revisionModal').style.display = 'block';
        }

        function closeRevisionModal() {
            document.getElementById('revisionModal').style.display = 'none';
        }

        // Close revision modal when clicking outside
        document.getElementById('revisionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRevisionModal();
            }
        });
    </script>
</body>
</html>






