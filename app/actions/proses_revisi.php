<?php
session_start();
if ($_SESSION['role'] !== 'staf') {
    header("Location: login.php");
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $proyek_id = $_POST['proyek_id'];
    $nama_proyek = mysqli_real_escape_string($conn, $_POST['nama_proyek']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $estimasi_biaya = $_POST['estimasi_biaya'];
    $waktu_pelaksanaan = $_POST['waktu_pelaksanaan'];
    $catatan_tambahan = mysqli_real_escape_string($conn, $_POST['catatan_tambahan'] ?? '');
    
    // Handle file upload (optional)
    $uploaded_path = '';
    if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES['dokumen']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['pdf', 'doc', 'docx'];
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            $file_name = 'revisi_' . $proyek_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['dokumen']['tmp_name'], $file_path)) {
                $uploaded_path = mysqli_real_escape_string($conn, $file_path);
            }
        }
    }

    // Detect available document column (dokumen or dokumen_path)
    $doc_column = '';
    $columns_res = mysqli_query($conn, "SHOW COLUMNS FROM proyek LIKE 'dokumen'");
    if ($columns_res && mysqli_num_rows($columns_res) > 0) {
        $doc_column = 'dokumen';
    } else {
        $columns_res2 = mysqli_query($conn, "SHOW COLUMNS FROM proyek LIKE 'dokumen_path'");
        if ($columns_res2 && mysqli_num_rows($columns_res2) > 0) {
            $doc_column = 'dokumen_path';
        }
    }

    // Build update query parts
    $sets = [
        "nama_proyek = '$nama_proyek'",
        "lokasi = '$lokasi'",
        "estimasi_biaya = '$estimasi_biaya'",
        "waktu_pelaksanaan = '$waktu_pelaksanaan'",
        "status = 'menunggu_verifikasi'",
        "catatan = '$catatan_tambahan'",
        "updated_at = NOW()"
    ];
    if ($uploaded_path !== '' && $doc_column !== '') {
        $sets[] = "$doc_column = '$uploaded_path'";
    }
    $update_query = "UPDATE proyek SET " . implode(', ', $sets) . " WHERE id = '$proyek_id'";

    if (mysqli_query($conn, $update_query)) {
        header("Location: revisi_proyek.php?msg=revisi_berhasil");
        exit;
    } else {
        header("Location: revisi_proyek.php?msg=error");
        exit;
    }
} else {
    header("Location: revisi_proyek.php");
    exit;
}
?>
