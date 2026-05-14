<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Teacher Statistics';
$currentPage = '/edumanage/director/teachers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Statistics — EduManage</title>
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
      <div class="page-header"><h1>Teacher Statistics</h1><p>Overview of teacher hours and attendance</p></div>
      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;">From</label>
              <input type="date" id="f-from" class="form-control" style="width:170px;">
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;">To</label>
              <input type="date" id="f-to" class="form-control" style="width:170px;">
            </div>
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-search"></i> Show</button>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-chalkboard-teacher"></i> Teacher Hours Summary</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Teacher</th><th>Faculty</th><th>Days Present</th><th>Total Hours</th><th>Progress</th></tr></thead>
            <tbody id="tbody"><tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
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
const today = new Date(); const weekAgo = new Date(today); weekAgo.setDate(today.getDate()-30);
document.getElementById('f-from').value = weekAgo.toISOString().split('T')[0];
document.getElementById('f-to').value   = today.toISOString().split('T')[0];
async function load() {
  const from = document.getElementById('f-from').value;
  const to   = document.getElementById('f-to').value;
  const data = await apiFetch(`/reports/teachers.php?from=${from}&to=${to}`);
  const tbody = document.getElementById('tbody');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-users"></i><h4>No data</h4></div></td></tr>';
    return;
  }
  const max = Math.max(...data.data.map(t => parseFloat(t.total_hours)||0));
  tbody.innerHTML = data.data.map(t => {
    const hrs = parseFloat(t.total_hours)||0;
    const pct = max > 0 ? Math.round(hrs/max*100) : 0;
    const color = pct >= 75 ? 'green' : pct >= 40 ? 'yellow' : 'red';
    return `<tr>
      <td><strong>${t.name}</strong></td>
      <td>${t.faculty||'—'}</td>
      <td>${t.days_present||0} days</td>
      <td><strong>${hrs}h</strong></td>
      <td style="min-width:120px"><div class="progress"><div class="progress-bar ${color}" style="width:${pct}%"></div></div><small style="color:var(--text-muted)">${pct}%</small></td>
    </tr>`;
  }).join('');
}
load();
</script>
</body>
</html>
