<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Notifications';
$currentPage = '/edumanage/director/notifications.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>
    // Anti-flash: apply saved theme before CSS renders
    (function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">
      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div><h1>Notifications</h1></div>
        <button class="btn btn-outline" onclick="markAll()"><i class="fas fa-check-double"></i> Mark All Read</button>
      </div>
      <div class="card">
        <div id="notif-list"><div class="loading-state"><div class="spinner"></div></div></div>
      </div>
    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function load() {
  const data = await apiFetch('/notifications/mine.php?limit=50');
  const div = document.getElementById('notif-list');
  if (!data.success || !data.data.length) {
    div.innerHTML = '<div class="empty-state" style="padding:48px;"><i class="fas fa-bell"></i><h4>No notifications</h4></div>';
    return;
  }
  div.innerHTML = data.data.map(n => `
    <div class="notif-item ${n.is_read?'':'unread'}" onclick="read(${n.id},this)">
      <div class="notif-icon ${n.type||'info'}"><i class="fas fa-bell"></i></div>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:500;">${n.message}</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:3px;">${formatDate(n.sent_at)}</div>
      </div>
      ${!n.is_read?'<div style="width:8px;height:8px;background:var(--primary);border-radius:50%;flex-shrink:0;margin-top:6px;"></div>':''}
    </div>`).join('');
}
async function read(id, el) {
  el.classList.remove('unread');
  await apiFetch('/notifications/read.php',{method:'POST',body:JSON.stringify({id})});
  updateNotifBadge();
}
async function markAll() {
  await apiFetch('/notifications/read-all.php',{method:'POST'});
  document.querySelectorAll('.notif-item.unread').forEach(el=>el.classList.remove('unread'));
  updateNotifBadge();
  showToast('All notifications marked as read','success');
}
load();
</script>
</body>
</html>
