<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent(); $s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Messages — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--page-bg);">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div style="padding:24px;">
  <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;">
    <div><h1>Messages & Notifications</h1><p>Messages from administration and teachers</p></div>
  </div>
  <div class="card" style="max-width:720px;">
    <div id="notif-list"><div class="loading-state"><div class="spinner"></div></div></div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function load() {
  const d = await fetch('/edumanage/api/v1/student-portal/notifications.php').then(r=>r.json());
  const div = document.getElementById('notif-list');
  if (!d.success||!d.data?.length) {
    div.innerHTML='<div class="empty-state" style="padding:48px;"><i class="fas fa-bell"></i><h4>No messages yet</h4></div>';
    return;
  }
  div.innerHTML = d.data.map(n=>`
    <div class="notif-item ${n.is_read?'':'unread'}" onclick="markRead(${n.id},this)" style="cursor:pointer;">
      <div class="notif-icon ${n.type||'info'}"><i class="fas fa-bell"></i></div>
      <div style="flex:1;">
        <div style="font-size:14px;font-weight:500;">${n.message}</div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">${new Date(n.sent_at).toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})}</div>
      </div>
      ${!n.is_read?'<div style="width:8px;height:8px;background:var(--primary);border-radius:50%;flex-shrink:0;margin-top:6px;"></div>':''}
    </div>`).join('');
}
async function markRead(id, el) {
  el.classList.remove('unread');
  el.querySelector('div[style*="background:var(--primary)"]')?.remove();
  await fetch('/edumanage/api/v1/student-portal/notifications.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
}
load();
</script>
</body>
</html>
