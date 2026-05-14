<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Reports';
$currentPage = '/edumanage/director/reports.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>
    // Anti-flash: apply saved theme before CSS renders
    (function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">
      <div class="page-header"><h1>School Reports</h1><p>Comprehensive statistics and analytics</p></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-bar"></i> Top Absent Students</h3></div>
          <div class="card-body"><canvas id="chart-abs" height="220"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-line"></i> Teacher Hours (Month)</h3></div>
          <div class="card-body"><canvas id="chart-hrs" height="220"></canvas></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-user-slash"></i> Most Absent Students</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Student</th><th>Class</th><th>Absences</th><th>Rate</th></tr></thead>
            <tbody id="abs-table"><tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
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
async function load() {
  const from = new Date(); from.setDate(1);
  const f = from.toISOString().split('T')[0];
  const to = new Date().toISOString().split('T')[0];
  const [sd, td] = await Promise.all([apiFetch(`/reports/students.php?from=${f}&to=${to}`), apiFetch(`/reports/teachers.php?from=${f}&to=${to}`)]);
  if (sd.success && sd.data.length) {
    const top = sd.data.slice(0,8);
    new Chart(document.getElementById('chart-abs'), {
      type:'bar', data:{ labels:top.map(s=>s.student_name), datasets:[{ label:'Absences', data:top.map(s=>s.absence_count), backgroundColor:'#dc262644', borderColor:'#dc2626', borderWidth:2, borderRadius:6 }] },
      options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true},x:{ticks:{maxRotation:45}}} }
    });
    document.getElementById('abs-table').innerHTML = sd.data.slice(0,15).map(s => `
      <tr>
        <td><strong>${s.student_name}</strong></td>
        <td><span class="badge badge-primary">${s.classroom_name}</span></td>
        <td><span class="badge badge-danger">${s.absence_count}</span></td>
        <td>${s.absence_rate}%</td>
      </tr>`).join('');
  } else {
    document.getElementById('abs-table').innerHTML = '<tr><td colspan="4"><div class="empty-state"><i class="fas fa-check"></i><h4>No absences this month</h4></div></td></tr>';
  }
  if (td.success && td.data.length) {
    new Chart(document.getElementById('chart-hrs'), {
      type:'bar', data:{ labels:td.data.slice(0,8).map(t=>t.name.split(' ')[0]), datasets:[{ label:'Hours', data:td.data.slice(0,8).map(t=>parseFloat(t.total_hours)||0), backgroundColor:'#2563eb44', borderColor:'#2563eb', borderWidth:2, borderRadius:6 }] },
      options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true},x:{grid:{display:false}}} }
    });
  }
}
load();
</script>
</body>
</html>
