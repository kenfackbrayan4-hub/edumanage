<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Requests';
$currentPage = '/edumanage/admin/requests.php';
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
      <div class="page-header">
        <h1>Requests & Reports</h1>
        <p>Handle requests from delegates and teachers</p>
      </div>

      <div class="tabs">
        <div class="tab active" onclick="filterStatus('all',this)">All</div>
        <div class="tab" onclick="filterStatus('pending',this)"><i class="fas fa-clock"></i> Pending</div>
        <div class="tab" onclick="filterStatus('resolved',this)"><i class="fas fa-check"></i> Resolved</div>
        <div class="tab" onclick="filterStatus('rejected',this)"><i class="fas fa-times"></i> Rejected</div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-envelope-open-text"></i> Requests</h3>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>From</th><th>Type</th><th>Description</th><th>Date</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody id="requests-table">
              <tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- HANDLE REQUEST MODAL -->
<div class="modal-overlay" id="modal-handle">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-reply"></i> Handle Request</h3>
      <button class="modal-close" data-close-modal="modal-handle">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="h-id">
      <div style="background:var(--page-bg);padding:16px;border-radius:var(--radius);margin-bottom:16px;">
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Request from</div>
        <div style="font-weight:700" id="h-from"></div>
        <div style="margin-top:8px;font-size:13.5px;" id="h-description"></div>
        <div style="margin-top:8px;" id="h-type-badge"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Your Response</label>
        <textarea id="h-response" class="form-control" rows="4" placeholder="Write your response…"></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Action</label>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-success" id="btn-resolve" onclick="handleRequest('resolved')"><i class="fas fa-check"></i> Mark Resolved</button>
          <button class="btn btn-danger" id="btn-reject" onclick="handleRequest('rejected')"><i class="fas fa-times"></i> Reject</button>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let currentFilter = 'all';
const typeLabels = {no_show_teacher:'No-Show Teacher',complaint:'Complaint',event_permission:'Event Permission',marks_issue:'Marks Issue',other:'Other'};

async function loadRequests(status = 'all') {
  const url = status !== 'all' ? `/requests.php?status=${status}` : '/requests.php';
  const tbody = document.getElementById('requests-table');
  tbody.innerHTML = '<tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
  const data = await apiFetch(url);
  if (!data.success || !data.data?.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-envelope-open"></i><h4>No requests found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(r => `
    <tr>
      <td><strong>${r.sender_name}</strong><br><small style="color:var(--text-muted)">${r.sender_role}</small></td>
      <td><span class="badge badge-gray">${typeLabels[r.type]||r.type}</span></td>
      <td style="max-width:220px;"><div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${r.description}">${r.description}</div></td>
      <td style="font-size:12px;color:var(--text-muted)">${formatDate(r.submitted_at)}</td>
      <td>${statusBadge(r.status)}</td>
      <td>
        ${r.status === 'pending'
          ? `<button class="btn btn-sm btn-primary" onclick='openHandle(${JSON.stringify(r).replace(/'/g,"&#39;")})'>Handle</button>`
          : `<button class="btn btn-sm btn-outline" onclick='openHandle(${JSON.stringify(r).replace(/'/g,"&#39;")})'>View</button>`}
      </td>
    </tr>`).join('');
}

function filterStatus(s, el) {
  currentFilter = s;
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  loadRequests(s);
}

function openHandle(r) {
  document.getElementById('h-id').value = r.id;
  document.getElementById('h-from').textContent = `${r.sender_name} (${r.sender_role})`;
  document.getElementById('h-description').textContent = r.description;
  document.getElementById('h-type-badge').innerHTML = `<span class="badge badge-gray">${typeLabels[r.type]||r.type}</span>`;
  document.getElementById('h-response').value = r.admin_response || '';
  document.getElementById('btn-resolve').disabled = r.status !== 'pending';
  document.getElementById('btn-reject').disabled  = r.status !== 'pending';
  openModal('modal-handle');
}

async function handleRequest(action) {
  const id       = document.getElementById('h-id').value;
  const response = document.getElementById('h-response').value.trim();
  const data = await apiFetch('/requests.php', {
    method: 'PUT',
    body: JSON.stringify({ id, status: action, admin_response: response })
  });
  if (data.success) {
    showToast(action === 'resolved' ? 'Request resolved!' : 'Request rejected', 'success');
    closeModal('modal-handle');
    loadRequests(currentFilter);
  } else showToast(data.message || 'Failed', 'error');
}

loadRequests();
</script>
</body>
</html>
