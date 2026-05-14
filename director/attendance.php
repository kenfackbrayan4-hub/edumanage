<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Daily Attendance';
$currentPage = '/edumanage/director/attendance.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daily Attendance — EduManage</title>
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
      <div class="page-header"><h1>Student Attendance — All Classes</h1></div>
      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;color:var(--text-secondary);">Date</label>
              <input type="date" id="f-date" class="form-control" style="width:180px;" onchange="load()">
            </div>
            <select id="f-classroom" class="form-control" style="max-width:260px;" onchange="load()">
              <option value="">All Classrooms</option>
            </select>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-list-check"></i> Attendance Records</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Class</th><th>Specialty</th><th>Subject</th><th>Date</th><th>Present</th><th>Absent</th><th>Late</th><th>Total</th></tr></thead>
            <tbody id="tbody"><tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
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
  const date = document.getElementById('f-date').value;
  const clsId = document.getElementById('f-classroom').value;
  let url = `/student-attendance.php?date=${date}`;
  if (clsId) url += `&classroom_id=${clsId}`;
  const tbody = document.getElementById('tbody');
  tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
  const data = await apiFetch(url);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-list-check"></i><h4>No attendance records for this date</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(s => `
    <tr>
      <td><span class="badge badge-primary">${s.classroom_name}</span></td>
      <td>${s.specialty} Y${s.level}</td>
      <td>${s.subject || '—'}</td>
      <td style="font-size:12px;color:var(--text-muted)">${formatDate(s.date)}</td>
      <td><span class="badge badge-success">${s.present_count}</span></td>
      <td>${parseInt(s.absent_count)>0?`<span class="badge badge-danger">${s.absent_count}</span>`:`<span class="badge badge-success">0</span>`}</td>
      <td><span class="badge badge-warning">${s.total-s.present_count-s.absent_count}</span></td>
      <td><strong>${s.total}</strong></td>
    </tr>`).join('');
}
init();
</script>
</body>
</html>
