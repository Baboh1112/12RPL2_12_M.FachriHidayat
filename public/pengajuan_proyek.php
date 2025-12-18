<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has staff role
requireRole('staf');

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        // Sanitize and validate input
        $project_name = sanitizeInput($_POST['project_name'] ?? '');
        $location = sanitizeInput($_POST['location'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $estimated_budget = filter_var($_POST['estimated_budget'] ?? 0, FILTER_VALIDATE_FLOAT);
        $start_date = $_POST['start_date'] ?? '';
        $client_id = filter_var($_POST['client_id'] ?? 0, FILTER_VALIDATE_INT);
        $user_id = $_SESSION['user_id'];
        
        // Validate required fields
        if (empty($project_name)) {
            $error_message = 'Nama proyek harus diisi.';
        } elseif (empty($description)) {
            $error_message = 'Deskripsi proyek harus diisi.';
        } elseif ($estimated_budget === false || $estimated_budget < 0) {
            $error_message = 'Estimasi biaya harus berupa angka positif.';
        } elseif (empty($start_date)) {
            $error_message = 'Tanggal mulai proyek harus diisi.';
        } else {
            $conn = getDatabaseConnection();
            
            // Handle file upload
            $document_path = '';
            if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
                $file_validation = validateFileUpload($_FILES['document']);
                
                if (!$file_validation['success']) {
                    $error_message = $file_validation['message'];
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/projects/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $file_extension = $file_validation['extension'];
                    $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $document_path = $upload_dir . $unique_filename;
                    
                    if (!move_uploaded_file($_FILES['document']['tmp_name'], $document_path)) {
                        $error_message = 'Gagal mengupload dokumen.';
                    }
                }
            }
            
            if (empty($error_message)) {
                // Insert project using prepared statement
                $query = "INSERT INTO projects (project_name, description, location, client_id, user_id, estimated_budget, start_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_approval')";
                $params = [$project_name, $description, $location, $client_id ?: null, $user_id, $estimated_budget, $start_date];
                
                $result = executeQuery($conn, $query, $params);
                
                if ($result) {
                    $project_id = mysqli_insert_id($conn);
                    
                    // Insert document if uploaded
                    if (!empty($document_path)) {
                        $doc_query = "INSERT INTO project_documents (project_id, document_name, file_path, file_size, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)";
                        $doc_params = [
                            $project_id,
                            $_FILES['document']['name'],
                            $document_path,
                            $_FILES['document']['size'],
                            $_FILES['document']['type'],
                            $user_id
                        ];
                        executeQuery($conn, $doc_query, $doc_params);
                    }
                    
                    // Log activity
                    logActivity('project_created', 'projects', $project_id, null, [
                        'project_name' => $project_name,
                        'estimated_budget' => $estimated_budget
                    ]);
                    
                    // Create notification for admin
                    $admin_query = "SELECT id FROM users WHERE role = 'admin' AND status = 'active'";
                    $admin_result = executeQuery($conn, $admin_query);
                    while ($admin = mysqli_fetch_assoc($admin_result)) {
                        createNotification(
                            $admin['id'],
                            'Pengajuan Proyek Baru',
                            "Proyek '$project_name' telah diajukan oleh " . $_SESSION['full_name'],
                            'info',
                            'projects',
                            $project_id
                        );
                    }
                    
                    $success_message = 'Pengajuan proyek berhasil! Proyek Anda sedang menunggu persetujuan admin.';
                } else {
                    $error_message = 'Gagal menyimpan pengajuan proyek. Silakan coba lagi.';
                }
            }
            
            closeDatabaseConnection($conn);
        }
    }
}

// Get clients for dropdown
$conn = getDatabaseConnection();
$clients_query = "SELECT id, client_name FROM clients WHERE status = 'active' ORDER BY client_name";
$clients_result = executeQuery($conn, $clients_query);
closeDatabaseConnection($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Proyek - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link
      rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin=""
    />
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <div class="nav-logo">Aplikasi Jurnal</div>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Staf Panel</span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--accent-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">+</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Ajukan Proyek Baru
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Form Pengajuan</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Buat pengajuan proyek untuk ditinjau oleh admin</p>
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

        <form method="POST" enctype="multipart/form-data" class="fade-in-up">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="form-group">
                <label class="form-label" for="project_name">Nama Proyek *</label>
                <input type="text" name="project_name" id="project_name" class="form-input" placeholder="Masukkan nama proyek" required value="<?= htmlspecialchars($_POST['project_name'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="client_id">Klien</label>
                <select name="client_id" id="client_id" class="form-input">
                    <option value="">Pilih Klien (Opsional)</option>
                    <?php while ($client = mysqli_fetch_assoc($clients_result)): ?>
                        <option value="<?= $client['id'] ?>" <?= ($_POST['client_id'] ?? '') == $client['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($client['client_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="location">Lokasi</label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <input type="text" name="location" id="location" class="form-input" placeholder="Klik peta atau cari lokasi" value="<?= htmlspecialchars($_POST['location'] ?? '') ?>" style="flex:1;">
                    <button type="button" id="searchLocationBtn" class="btn btn-secondary" title="Cari di Peta">Cari</button>
                </div>
                <div id="map" style="height: 320px; margin-top: 8px; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color);"></div>
                <div id="mapSearchStatus" style="margin-top:6px; font-size:12px; color: var(--text-secondary);"></div>
                <small style="color: var(--text-muted); font-size: 12px;">Klik pada peta untuk memilih lokasi, atau ketik alamat lalu tekan Enter/tombol Cari.</small>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="description">Deskripsi Proyek *</label>
                <textarea name="description" id="description" class="form-textarea" placeholder="Jelaskan detail proyek secara lengkap" rows="4" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="estimated_budget">Estimasi Biaya (Rp)</label>
                <input type="number" name="estimated_budget" id="estimated_budget" class="form-input" placeholder="0" min="0" step="1000" value="<?= htmlspecialchars($_POST['estimated_budget'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="start_date">Tanggal Mulai Proyek *</label>
                <input type="date" name="start_date" id="start_date" class="form-input" required value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="document">Upload Proposal</label>
                <input type="file" name="document" id="document" class="form-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif">
                <small style="color: var(--text-muted); font-size: 12px;">Format yang diperbolehkan: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF (Max: 10MB)</small>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">





            
                <span>Ajukan Proyek</span>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 24px;">
            <a href="staf_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
<script
  src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
  integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
  crossorigin=""
></script>
<script>
  (function() {
    const mapEl = document.getElementById('map');
    if (!mapEl) return;

    // Default center: Indonesia
    const defaultCenter = [-2.5489, 118.0149];
    const map = L.map('map').setView(defaultCenter, 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;
    const input = document.getElementById('location');
    const statusEl = document.getElementById('mapSearchStatus');
    const setStatus = (msg)=>{ if(statusEl) statusEl.textContent = msg || ''; };

    function setMarker(latlng) {
      if (marker) { marker.setLatLng(latlng); }
      else { marker = L.marker(latlng, {draggable:true}).addTo(map); marker.on('dragend', onMarkerDrag); }
    }

    async function reverseGeocode(lat, lng) {
      try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&accept-language=id&email=admin@example.com`;
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('net');
        const data = await res.json();
        return data?.display_name || '';
      } catch (e) {
        return '';
      }
    }

    async function updateInput(lat, lng) {
      const addr = await reverseGeocode(lat, lng);
      input.value = addr || `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    }

    function onMarkerDrag(e) {
      const { lat, lng } = e.target.getLatLng();
      updateInput(lat, lng);
      setStatus('');
    }

    map.on('click', async function(e) {
      const { lat, lng } = e.latlng;
      setMarker(e.latlng);
      updateInput(lat, lng);
      setStatus('');
    });

    // If user already typed coordinates, position map
    const preset = (input.value || '').trim();
    const match = preset.match(/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/);
    if (match) {
      const lat = parseFloat(match[1]);
      const lng = parseFloat(match[2]);
      map.setView([lat, lng], 14);
      setMarker([lat, lng]);
    }

    // Forward geocoding when typing address in input
    async function forwardGeocode(query) {
      if (!query || query.length < 3) return null;
      // helper
      async function _search(url){
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return null;
        const arr = await res.json();
        if (!Array.isArray(arr) || arr.length === 0) return null;
        const item = arr[0];
        return { lat: parseFloat(item.lat), lng: parseFloat(item.lon), display: item.display_name };
      }
      try {
        // 1) Try bounded by current map view to bias results
        const b = map.getBounds();
        const viewbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;
        let url = `https://nominatim.openstreetmap.org/search?format=jsonv2&q=${encodeURIComponent(query)}&limit=1&viewbox=${encodeURIComponent(viewbox)}&bounded=1&accept-language=id&email=admin@example.com`;
        let out = await _search(url);
        if (out) return out;
        // 2) Fallback global
        url = `https://nominatim.openstreetmap.org/search?format=jsonv2&q=${encodeURIComponent(query)}&limit=1&accept-language=id&email=admin@example.com`;
        out = await _search(url);
        return out;
      } catch(err) {
        return null;
      }
    }

    function debounce(fn, ms) {
      let t; return function(...args) { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), ms); };
    }

    async function performSearchFromInput() {
      const q = (input.value || '').trim();
      if (!q) return;
      setStatus('Mencari...');
      const coord = q.match(/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/);
      if (coord) {
        const lat = parseFloat(coord[1]);
        const lng = parseFloat(coord[2]);
        map.setView([lat, lng], 15);
        setMarker([lat, lng]);
        setStatus('');
        return true;
      }
      const res = await forwardGeocode(q);
      if (res) {
        map.setView([res.lat, res.lng], 15);
        setMarker([res.lat, res.lng]);
        // Overwrite input with canonical address for full sync
        input.value = res.display;
        setStatus('');
        return true;
      }
      setStatus('Lokasi tidak ditemukan');
      return false;
    }

    const onInputChange = debounce(performSearchFromInput, 600);
    input.addEventListener('input', onInputChange);

    // Enter key triggers search without submitting the form
    input.addEventListener('keydown', function(e){
      if (e.key === 'Enter') { e.preventDefault(); performSearchFromInput(); }
    });
    // Change/blur also trigger search
    input.addEventListener('change', performSearchFromInput);
    input.addEventListener('blur', function(){ if ((input.value||'').trim()) performSearchFromInput(); });

    // Search button
    const btn = document.getElementById('searchLocationBtn');
    if (btn) btn.addEventListener('click', async function(){
      btn.disabled = true; try { await performSearchFromInput(); } finally { btn.disabled = false; }
    });
  })();
</script>
</html>