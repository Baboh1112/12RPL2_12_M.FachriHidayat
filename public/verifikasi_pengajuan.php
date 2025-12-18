<?php
require_once 'includes/config_simple.php';

// Keep session alive and ensure user is authenticated before role checks
requireLogin();

// Allow admin and manager roles
$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['admin','manajer','manager'])) {
    header("Location: login.php");
    exit;
}

$error_message = '';
$success_message = '';
$use_new_schema = false; // false = legacy 'proyek', true = new 'projects'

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
            
            // Siapkan mapping status untuk dua skema
            $legacy_status = in_array($status, ['disetujui','ditolak','revisi']) ? $status : 'menunggu_verifikasi';
            $new_status_map = match($status) {
                'disetujui' => 'approved',
                'ditolak' => 'rejected',
                'revisi' => 'needs_revision',
                default => 'pending_approval'
            };

            // Tentukan skema berdasarkan keberadaan ID terlebih dahulu
            $exists_legacy = executeQuery($conn, "SELECT id FROM proyek WHERE id = ?", [$project_id]);
            $updated_schema = null;
            if ($exists_legacy && mysqli_num_rows($exists_legacy) > 0) {
                // Update legacy; anggap sukses jika eksekusi tidak false meski affected_rows = 0 (nilai sama)
                $result = executeQuery($conn, "UPDATE proyek SET status = ?, catatan = ? WHERE id = ?", [$legacy_status, $comments, $project_id]);
                if ($result !== false) {
                    $updated_schema = 'legacy';
                }
            } else {
                // Coba skema baru
                $exists_new = executeQuery($conn, "SELECT id FROM projects WHERE id = ?", [$project_id]);
                if ($exists_new && mysqli_num_rows($exists_new) > 0) {
                    $result = executeQuery($conn, "UPDATE projects SET status = ?, notes = ? WHERE id = ?", [$new_status_map, $comments, $project_id]);
                    if ($result !== false) {
                        $updated_schema = 'new';
                    }
                } else {
                    $result = false;
                }
            }
            
            if ($result) {
                // Tentukan status final dan table_name untuk log/notifikasi
                $final_status = $updated_schema === 'new' ? $new_status_map : $legacy_status;
                $table_name = $updated_schema === 'new' ? 'projects' : 'proyek';

                // Log activity
                logActivity('project_verified', $table_name, $project_id, null, [
                    'status' => $final_status,
                    'comments' => $comments
                ]);
                
                // Create notification for project owner
                $project_query = $updated_schema === 'new' ? "SELECT user_id FROM projects WHERE id = ?" : "SELECT user_id FROM proyek WHERE id = ?";
                $project_result = executeQuery($conn, $project_query, [$project_id]);
                $project_data = mysqli_fetch_assoc($project_result);
                
                if ($project_data) {
                    if ($updated_schema === 'new') {
                        $notification_title = match($final_status) {
                            'approved' => 'Proyek Disetujui',
                            'rejected' => 'Proyek Ditolak',
                            'needs_revision' => 'Proyek Perlu Revisi',
                            default => 'Status Proyek Diperbarui'
                        };
                        $notification_message = match($final_status) {
                            'approved' => 'Proyek Anda telah disetujui oleh admin.',
                            'rejected' => 'Proyek Anda ditolak oleh admin.',
                            'needs_revision' => 'Proyek Anda perlu direvisi berdasarkan komentar admin. Silakan buka menu Revisi untuk memperbaiki pengajuan.',
                            default => 'Status proyek Anda telah diperbarui.'
                        };
                    } else {
                        $notification_title = match($final_status) {
                            'disetujui' => 'Proyek Disetujui',
                            'ditolak' => 'Proyek Ditolak',
                            'revisi' => 'Proyek Perlu Revisi',
                            default => 'Status Proyek Diperbarui'
                        };
                        $notification_message = match($final_status) {
                            'disetujui' => 'Proyek Anda telah disetujui oleh admin.',
                            'ditolak' => 'Proyek Anda ditolak oleh admin.',
                            'revisi' => 'Proyek Anda perlu direvisi berdasarkan komentar admin. Silakan buka menu Revisi untuk memperbaiki pengajuan.',
                            default => 'Status proyek Anda telah diperbarui.'
                        };
                    }
                
                    createNotification(
                        $project_data['user_id'],
                        $notification_title,
                        $notification_message,
                        ($updated_schema === 'new'
                            ? ($final_status === 'approved' ? 'success' : ($final_status === 'rejected' ? 'error' : 'warning'))
                            : ($final_status === 'disetujui' ? 'success' : ($final_status === 'ditolak' ? 'error' : 'warning'))),
                        $table_name,
                        $project_id
                    );
                }
                
                // Use PRG pattern to avoid resubmission and close modal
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

// Get projects waiting for approval with dual-schema fallback
$conn = getDatabaseConnection();
// Coba skema legacy terlebih dahulu
$query_legacy = "SELECT p.*, u.username, u.full_name, NULL as client_name 
                 FROM proyek p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE p.status = 'menunggu_verifikasi' 
                 ORDER BY p.id DESC";
$result = executeQuery($conn, $query_legacy);
$use_new_schema = false;
if ($result === false || mysqli_num_rows($result) === 0) {
    // Fallback ke skema baru
    $query_new = "SELECT p.*, u.username, u.full_name, c.client_name 
                  FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  LEFT JOIN clients c ON p.client_id = c.id 
                  WHERE p.status = 'pending_approval' 
                  ORDER BY p.created_at DESC";
    $result_new = executeQuery($conn, $query_new);
    if ($result_new !== false) {
        $result = $result_new;
        $use_new_schema = true;
    }
}
closeDatabaseConnection($conn);
?>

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

$page_title = 'Verifikasi Pengajuan'; require_once 'includes/header.php'; ?>
    <style>
        .data-table {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .data-table table {
            border-collapse: collapse;
            width: 100%;
        }
        
        .data-table th {
            background: var(--secondary-color);
            color: white;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .data-table td {
            padding: 16px 12px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
        }
        
        .data-table tr:hover {
            background: rgba(30, 64, 175, 0.05);
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .verification-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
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
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        
        .revision-btn:hover {
            background: #d97706;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        @media (max-width: 768px) {
            .data-table {
                font-size: 12px;
            }
            
            .data-table th,
            .data-table td {
                padding: 12px 8px;
            }
            
            .verification-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
        }
    </style>
    
    <?php
        // Resolve dashboard by role; fallback to staf dashboard if role is unknown
        $dashboard = match($role) {
            'admin' => 'admin_dashboard.php',
            'manajer', 'manager' => 'manajer_dashboard.php',
            'staf' => 'staf_dashboard.php',
            default => 'staf_dashboard.php'
        };
    ?>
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
                <span style="color: var(--text-secondary);"><?= ucfirst($role ?: 'user') ?> Panel</span>
                <a href="<?= $dashboard ?>" class="btn btn-secondary">Dashboard</a>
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
            <div class="data-table" style="overflow-x: auto;">
                <table style="width: 100%; min-width: 800px;">
                    <thead>
                        <tr>
                            <th style="min-width: 200px;">Nama Proyek</th>
                            <th style="min-width: 120px;">Pengaju</th>
                            <th style="min-width: 100px;">Klien</th>
                            <th style="min-width: 100px;">Lokasi</th>
                            <th style="min-width: 120px;">Estimasi Biaya</th>
                            <th style="min-width: 100px;">Tanggal Mulai</th>
                            <th style="min-width: 100px;">Diajukan</th>
                            <th style="min-width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php 
                                $display_name = $use_new_schema ? ($row['project_name'] ?? '-') : ($row['nama_proyek'] ?? '-');
                                $display_location = $use_new_schema ? ($row['location'] ?? '-') : ($row['lokasi'] ?? '-');
                                $display_budget = $use_new_schema ? ($row['estimated_budget'] ?? null) : ($row['estimasi_biaya'] ?? null);
                                $display_start = $use_new_schema ? ($row['start_date'] ?? null) : ($row['waktu_pelaksanaan'] ?? null);
                            ?>
                            <tr>
                                <td style="vertical-align: top;">
                                    <strong><?= htmlspecialchars($display_name) ?></strong>
                                </td>
                                <td style="vertical-align: top;">
                                    <?= htmlspecialchars($row['full_name'] ?: $row['username']) ?>
                                    <br><small style="color: var(--text-muted);">@<?= htmlspecialchars($row['username']) ?></small>
                                </td>
                                <td style="vertical-align: top;">&nbsp;<?= htmlspecialchars($row['client_name'] ?? '-') ?></td>
                                <td style="vertical-align: top;"><?= htmlspecialchars($display_location) ?></td>
                                <td style="vertical-align: top;">
                                    <?php if (!empty($display_budget)): ?>
                                        Rp <?= number_format($display_budget, 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td style="vertical-align: top;">
                                    <?php if (!empty($display_start)): ?>
                                        <?= date('d/m/Y', strtotime($display_start)) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td style="vertical-align: top;">
                                    <?php if (!empty($row['created_at'])): ?>
                                        <small><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></small>
                                    <?php else: ?>
                                        <small>-</small>
                                    <?php endif; ?>
                                </td>
                                <td style="vertical-align: top; display: flex; gap: 8px; flex-wrap: wrap;">
                                    <button onclick="showVerificationModal(<?= $row['id'] ?>, '<?= htmlspecialchars($display_name) ?>')" class="verification-btn">
                                        ✓ Verifikasi
                                    </button>
                                    <button onclick="showRevisionModal(<?= $row['id'] ?>, '<?= htmlspecialchars($display_name) ?>')" class="revision-btn">
                                        🔄 Revisi
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
                <div style="font-size: 48px; margin-bottom: 16px;">📋</div>
                <h3 style="color: var(--text-primary); margin-bottom: 8px;">Tidak Ada Pengajuan</h3>
                <p>Tidak ada pengajuan proyek yang menunggu verifikasi saat ini.</p>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 24px;">
            <a href="<?= $dashboard ?>" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Modal Verifikasi -->
    <div id="verificationModal" class="modal">
        <div class="modal-content">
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

    <!-- Modal Revisi -->
    <div id="revisionModal" class="modal">
        <div class="modal-content">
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

        // Close verification modal when clicking outside
        document.getElementById('verificationModal').addEventListener('click', function(e) {
            if (e.target === this) closeVerificationModal();
        });

        // Close verification modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeVerificationModal();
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
            if (e.target === this) closeRevisionModal();
        });

        // Close revision modal with Escape key as well
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeRevisionModal();
        });
    </script>