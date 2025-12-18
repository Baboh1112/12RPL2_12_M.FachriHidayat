<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Aplikasi Jurnal</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico">
</head>
<body data-theme="<?php echo isset($_SESSION['theme']) ? htmlspecialchars($_SESSION['theme']) : 'dark'; ?>">
    <button id="themeToggle" class="btn-toggle-theme" style="position: fixed; top: 12px; right: 12px; z-index: 2000;">
        🌗 Theme
    </button>
    <script>
        (function() {
            try {
                const saved = localStorage.getItem('theme');
                if (saved === 'dark' || saved === 'light') {
                    document.body.setAttribute('data-theme', saved);
                }
            } catch (e) {}
            const btn = document.getElementById('themeToggle');
            if (btn) {
                btn.addEventListener('click', function() {
                    const current = document.body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                    document.body.setAttribute('data-theme', current);
                    try { localStorage.setItem('theme', current); } catch (e) {}
                });
            }
        })();
    </script>
