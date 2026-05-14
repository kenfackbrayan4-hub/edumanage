<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Student Absences';
$currentPage = '/edumanage/admin/student-attendance.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Absences — EduManage</title>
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
      <div class="page-header"><h1>Student Absence Tracking</h1><p>Monitor student absences across all classrooms</p></div>

      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;">Date</label>
              <input type="date" id="f-date" class="form-control" style="width:180px;" onchange="load()">
            </div>
            <select id="f-classroom" class="form-control" style="max-width:260px;" onchange="load()">
              <option value="">All Classrooms</option>
            </select>
          </div>
        </div>
      </div>

      <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Sessions</div><div class="stat-value" id="st-sessions">—</div></div>
          <div class="stat-icon blue"><i class="fas fa-clipboard-list"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Absent</div><div class="stat-value" id="st-absent">—</div></div>
          <div class="stat-icon red"><i class="fas fa-user-slash"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Present</div><div class="stat-value" id="st-present">—</div></div>
          <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3><i class="fas fa-list-check"></i> Attendance Sessions</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Class</th><th>Specialty</th><th>Subject</th><th>Delegate</th><th>Present</th><th>Absent</th><th>Total</th><th>Rate</th></tr></thead>
            <tbody id="tbody">
              <tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script src="/edumanage/assets/js/export.js"></script>
<script>
document.getElementById('f-date').value = new Date().toISOString().split('T')[0];

async function init() {
  const data = await apiFetch('/classrooms.php');
  const sel = document.getElementById('f-classroom');
  if (data.success) data.data.forEach(c => sel.innerHTML += `<option value="${c.id}">${c.name} — ${c.specialty}</option>`);
  load();
}

async function load() {
  const date  = document.getElementById('f-date').value;
  const clsId = document.getElementById('f-classroom').value;
  let url = `/student-attendance.php?date=${date}`;
  if (clsId) url += `&classroom_id=${clsId}`;

  const tbody = document.getElementById('tbody');
  tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  const data = await apiFetch(url);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-list-check"></i><h4>No attendance records for this date</h4></div></td></tr>';
    document.getElementById('st-sessions').textContent  = 0;
    document.getElementById('st-absent').textContent    = 0;
    document.getElementById('st-present').textContent   = 0;
    return;
  }

  let totalAbsent = 0, totalPresent = 0;
  data.data.forEach(s => { totalAbsent += parseInt(s.absent_count||0); totalPresent += parseInt(s.present_count||0); });
  document.getElementById('st-sessions').textContent = data.data.length;
  document.getElementById('st-absent').textContent   = totalAbsent;
  document.getElementById('st-present').textContent  = totalPresent;

  tbody.innerHTML = data.data.map(s => {
    const total   = parseInt(s.total) || 1;
    const present = parseInt(s.present_count) || 0;
    const pct     = Math.round(present / total * 100);
    const color   = pct >= 80 ? 'badge-success' : pct >= 60 ? 'badge-warning' : 'badge-danger';
    return `<tr>
      <td><span class="badge badge-primary">${s.classroom_name}</span></td>
      <td>${s.specialty} Y${s.level}</td>
      <td>${s.subject || '—'}</td>
      <td>${s.delegate_name || '—'}</td>
      <td><span class="badge badge-success">${s.present_count}</span></td>
      <td>${parseInt(s.absent_count)>0 ? `<span class="badge badge-danger">${s.absent_count}</span>` : '<span class="badge badge-success">0</span>'}</td>
      <td>${s.total}</td>
      <td><span class="badge ${color}">${pct}% present</span></td>
    </tr>`;
  }).join('');
}

init();
</script>
</body>
</html>
