<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent();
require_once __DIR__ . '/../includes/messages_page.php';
$s = currentStudent();
?>
<!DOCTYPE html><html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Messages - EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head><body>
<script src="/edumanage/assets/js/main.js"></script><script>const CURRENT_ACTOR_TYPE='student';const CURRENT_ACTOR_ID=<?= intval($s['id']) ?>;</script>
<div style="min-height:100vh;background:var(--page-bg);">
  <?php include __DIR__ . '/partials/topbar.php'; ?>
  <main class="page-content"><?php renderMessagesPage('Messages'); ?></main>
</div>
<div id="toast-container"></div>
</body></html>
