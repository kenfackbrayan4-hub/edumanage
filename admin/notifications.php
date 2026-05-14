<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Notifications';
$currentPage = '/edumanage/admin/notifications.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?> — EduManage</title>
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
        <div><h1>Notifications</h1><p>Send messages to teachers, delegates, and directors</p></div>
        <button class="btn btn-primary" onclick="openModal('modal-send')">
          <i class="fas fa-paper-plane"></i> Send Notification
        </button>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <!-- Inbox -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-inbox"></i> My Notifications</h3>
            <button class="btn btn-sm btn-outline" onclick="markAllRead()">Mark all read</button>
          </div>
          <div id="inbox-list">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>

        <!-- Sent -->
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-paper-plane"></i> Sent Notifications</h3></div>
          <div id="sent-list">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- SEND MODAL -->
<div class="modal-overlay" id="modal-send">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-paper-plane"></i> Send Notification</h3>
      <button class="modal-close" data-close-modal="modal-send">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Recipient *</label>
        <select id="n-recipient" class="form-control">
          <option value="">— Select Recipient —</option>
          <option value="all_teachers">All Teachers</option>
          <option value="all_delegates">All Delegates</option>
          <option value="director">Director</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Or select specific user</label>
        <select id="n-user" class="form-control">
          <option value="">— Specific User —</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea id="n-message" class="form-control" rows="4" placeholder="Your message…"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-send">Cancel</button>
      <button class="btn btn-primary" onclick="sendNotification()"><i class="fas fa-paper-plane"></i> Send</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function loadInbox() {
  const data = await apiFetch('/notifications/mine.php?limit=20');
  const div = document.getElementById('inbox-list');
  if (!data.success || !data.data?.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-bell"></i><h4>No notifications</h4></div>';
    return;
  }
  div.innerHTML = data.data.map(n => `
    <div class="notif-item ${n.is_read?'':'unread'}" onclick="markRead(${n.id},this)">
      <div class="notif-icon ${n.type||'info'}"><i class="fas fa-bell"></i></div>
      <div style="flex:1">
        <div style="font-size:13.5px;font-weight:500">${n.message}</div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">${formatDate(n.sent_at)}</div>
      </div>
      ${!n.is_read ? '<div style="width:8px;height:8px;background:var(--primary);border-radius:50%;flex-shrink:0;"></div>' : ''}
    </div>`).join('');
}

async function markRead(id, el) {
  el.classList.remove('unread');
  el.querySelector('div[style*="background:var(--primary)"]')?.remove();
  await apiFetch('/notifications/read.php', {method:'POST', body:JSON.stringify({id})});
  updateNotifBadge();
}

async function markAllRead() {
  await apiFetch('/notifications/read-all.php', {method:'POST'});
  document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
  updateNotifBadge();
}

async function loadUsers() {
  const data = await apiFetch('/users.php');
  const sel = document.getElementById('n-user');
  if (data.success) {
    data.data.forEach(u => {
      sel.innerHTML += `<option value="${u.id}">${u.name} (${u.role})</option>`;
    });
  }
}

async function sendNotification() {
  const recipient = document.getElementById('n-recipient').value;
  const userId    = document.getElementById('n-user').value;
  const message   = document.getElementById('n-message').value.trim();
  if ((!recipient && !userId) || !message) { showToast('Fill all fields', 'warning'); return; }

  const data = await apiPost('/notifications.php', {
    recipient_group: recipient || null,
    recipient_id:    userId    || null,
    message
  });
  if (data.success) {
    showToast('Notification sent!', 'success');
    closeModal('modal-send');
    document.getElementById('n-message').value = '';
    loadSent();
  } else showToast('Failed', 'error');
}

async function loadSent() {
  const data = await apiFetch('/notifications.php?sent=1');
  const div = document.getElementById('sent-list');
  if (!data.success || !data.data?.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-paper-plane"></i><h4>Nothing sent yet</h4></div>';
    return;
  }
  div.innerHTML = data.data.map(n => `
    <div class="notif-item">
      <div class="notif-icon info"><i class="fas fa-paper-plane"></i></div>
      <div style="flex:1">
        <div style="font-size:12px;color:var(--text-muted)">To: <strong>${n.recipient_name}</strong></div>
        <div style="font-size:13.5px;font-weight:500">${n.message}</div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">${formatDate(n.sent_at)}</div>
      </div>
    </div>`).join('');
}

loadInbox();
loadSent();
loadUsers();
</script>
</body>
</html>
