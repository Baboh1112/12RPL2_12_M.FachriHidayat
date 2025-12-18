<?php
// Simple theme toggle snippet; no session start here.
?>
<button id="themeToggle" class="btn-toggle-theme" style="position: fixed; top: 12px; right: 12px; z-index: 2000;">
    🌗 Theme
</button>
<script>
(function() {
  try {
    var saved = localStorage.getItem('theme');
    if (saved === 'dark' || saved === 'light') {
      document.body.setAttribute('data-theme', saved);
    }
  } catch (e) {}
  var btn = document.getElementById('themeToggle');
  if (btn) {
    btn.addEventListener('click', function() {
      var current = document.body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.body.setAttribute('data-theme', current);
      try { localStorage.setItem('theme', current); } catch (e) {}
    });
  }
})();
</script>
