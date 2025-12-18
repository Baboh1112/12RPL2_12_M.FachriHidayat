<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $proyek_id = $_POST['proyek_id'];
    $status = $_POST['status'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');
    
    // Update status proyek
    $update_query = "UPDATE proyek SET 
        status = '$status',
        catatan = '$keterangan',
        updated_at = NOW()
        WHERE id = '$proyek_id'";
    
    if (mysqli_query($conn, $update_query)) {
        $msg = '';
        switch($status) {
            case 'approved':
                $msg = 'disetujui';
                break;
            case 'rejected':
                $msg = 'ditolak';
                break;
            case 'revisi':
                $msg = 'revisi';
                break;
            default:
                $msg = 'diperbarui';
        }
        header("Location: verifikasi_pengajuan.php?msg=$msg");
        exit;
    } else {
        header("Location: verifikasi_pengajuan.php?msg=error");
        exit;
    }
} else {
    header("Location: verifikasi_pengajuan.php");
    exit;
}
?>
