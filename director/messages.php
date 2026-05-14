<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/messages_page.php';
$user = currentUser();
$pageTitle = 'Messages';
$currentPage = '/edumanage/director/messages.php';
?>
<!DOCTYPE html><html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Messages - EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head><body>
<script src="/edumanage/assets/js/main.js"></script><script>const CURRENT_ACTOR_TYPE='user';const CURRENT_ACTOR_ID=<?= intval($user['id']) ?>;</script>
<div class="layout"><?= renderSidebar($user['role'], $user['name'], $currentPage) ?><div class="main-wrap"><?= renderTopbar($pageTitle, $user['role']) ?><main class="page-content"><?php renderMessagesPage('Messages'); ?></main></div></div>
<div id="toast-container"></div>
</body></html>
