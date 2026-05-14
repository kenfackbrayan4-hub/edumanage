<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Requests';
$currentPage = '/edumanage/director/requests.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Requests — EduManage</title>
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
        <div><h1>My Requests</h1><p>Submit and track requests to administration</p></div>
        <button class="btn btn-primary" onclick="openModal('modal-new')"><i class="fas fa-plus"></i> New Request</button>
      </div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-envelope-open-text"></i> Request History</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Type</th><th>Description</th><th>Date</th><th>Status</th><th>Admin Response</th></tr></thead>
            <tbody id="req-table"><tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<div class="modal-overlay" id="modal-new">
  <div class="modal">
    <div class="modal-header"><h3><i class="fas fa-envelope"></i> Submit Request</h3><button class="modal-close" data-close-modal="modal-new">&times;</button></div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Request Type *</label>
        <select id="r-type" class="form-control">
          <option value="no_show_teacher">Teacher No-Show</option>
          <option value="complaint">Complaint</option>
          <option value="event_permission">Event Permission</option>
          <option value="marks_issue">Marks Issue</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Description *</label>
        <textarea id="r-desc" class="form-control" rows="5" placeholder="Describe your request in detail…"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-new">Cancel</button>
      <button class="btn btn-primary" onclick="submitReq()"><i class="fas fa-paper-plane"></i> Submit</button>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
const typeLabels = {no_show_teacher:'Teacher No-Show',complaint:'Complaint',event_permission:'Event Permission',marks_issue:'Marks Issue',other:'Other'};
async function loadRequests() {
  const data = await apiFetch('/requests.php');
  const tbody = document.getElementById('req-table');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-envelope"></i><h4>No requests yet</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(r => `
    <tr>
      <td><span class="badge badge-gray">${typeLabels[r.type]||r.type}</span></td>
      <td style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${r.description}">${r.description}</td>
      <td style="font-size:12px;color:var(--text-muted)">${formatDate(r.submitted_at)}</td>
      <td>${statusBadge(r.status)}</td>
      <td style="color:var(--text-muted);font-size:13px;">${r.admin_response || '—'}</td>
    </tr>`).join('');
}
async function submitReq() {
  const type = document.getElementById('r-type').value;
  const desc = document.getElementById('r-desc').value.trim();
  if (!desc) { showToast('Please describe your request', 'warning'); return; }
  const data = await apiPost('/requests.php', { type, description: desc });
  if (data.success) {
    showToast('Request submitted!', 'success');
    closeModal('modal-new');
    document.getElementById('r-desc').value = '';
    loadRequests();
  } else showToast(data.message || 'Failed', 'error');
}
loadRequests();
</script>
</body>
</html>
