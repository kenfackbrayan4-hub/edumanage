<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Reports';
$currentPage = '/edumanage/admin/reports.php';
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
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">
      <div class="page-header">
        <h1>Reports &amp; Statistics</h1>
        <p>Comprehensive overview of school activity</p>
      </div>

      <!-- Date filter -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="padding:14px 20px;">
          <div class="filters-bar">
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;color:var(--text-secondary);">From</label>
              <input type="date" id="f-from" class="form-control" style="width:160px;">
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;color:var(--text-secondary);">To</label>
              <input type="date" id="f-to" class="form-control" style="width:160px;">
            </div>
            <button class="btn btn-primary" onclick="loadReports()"><i class="fas fa-search"></i> Generate</button>
          </div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-line"></i> Teacher Attendance (7 days)</h3></div>
          <div class="card-body"><canvas id="chart-teacher" height="220"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-bar"></i> Student Absences by Class</h3></div>
          <div class="card-body"><canvas id="chart-student" height="220"></canvas></div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-hourglass-half"></i> Teacher Hours Summary</h3></div>
          <div class="table-wrap">
            <table><thead><tr><th>Teacher</th><th>Faculty</th><th>Total Hours</th><th>Days Present</th></tr></thead>
            <tbody id="teacher-report-table"><tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody></table>
          </div>
        </div>
        <div class="card">
          <div class="card-header">
          <h3><i class="fas fa-user-slash"></i> Top Absent Students</h3>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-sm btn-outline" onclick="exportTableCSV('student-report-full','student_absences_report')"><i class="fas fa-file-csv"></i> CSV</button>
            <button class="btn btn-sm btn-outline" onclick="printSection('Student Absences Report','student-report-full')"><i class="fas fa-print"></i> Print</button>
          </div>
        </div>
          <div class="table-wrap">
            <table id="student-report-full"><thead><tr><th>Student</th><th>Class</th><th>Absences</th><th>Rate</th></tr></thead>
            <tbody id="student-report-table"><tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody></table>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script src="/edumanage/assets/js/export.js"></script>
<script>
let teacherChart, studentChart;

// Default date range: last 7 days
const today = new Date();
const weekAgo = new Date(today); weekAgo.setDate(today.getDate() - 7);
document.getElementById('f-from').value = weekAgo.toISOString().split('T')[0];
document.getElementById('f-to').value   = today.toISOString().split('T')[0];

async function loadReports() {
  const from = document.getElementById('f-from').value;
  const to   = document.getElementById('f-to').value;

  const [teacherData, studentData] = await Promise.all([
    apiFetch(`/reports/teachers.php?from=${from}&to=${to}`),
    apiFetch(`/reports/students.php?from=${from}&to=${to}`)
  ]);

  // Teacher chart + table
  if (teacherData.success && teacherData.data?.length) {
    const labels = teacherData.data.map(t => t.name.split(' ')[0]);
    const hours  = teacherData.data.map(t => parseFloat(t.total_hours)||0);

    if (teacherChart) teacherChart.destroy();
    teacherChart = new Chart(document.getElementById('chart-teacher'), {
      type: 'line',
      data: { labels, datasets:[{ label:'Hours', data:hours, borderColor:'#2563eb', backgroundColor:'#2563eb22', fill:true, tension:.4, pointBackgroundColor:'#2563eb' }] },
      options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,grid:{color:'#f1f5f9'}},x:{grid:{display:false}}} }
    });

    document.getElementById('teacher-report-table').innerHTML = teacherData.data.map(t => `
      <tr>
        <td><strong>${t.name}</strong></td>
        <td>${t.faculty||'—'}</td>
        <td><strong>${t.total_hours||0}h</strong></td>
        <td>${t.days_present||0}</td>
      </tr>`).join('');
  }

  // Student chart + table
  if (studentData.success && studentData.data?.length) {
    const labels = studentData.data.slice(0,8).map(s => s.student_name);
    const counts = studentData.data.slice(0,8).map(s => parseInt(s.absence_count)||0);

    if (studentChart) studentChart.destroy();
    studentChart = new Chart(document.getElementById('chart-student'), {
      type: 'bar',
      data: { labels, datasets:[{ label:'Absences', data:counts, backgroundColor:'#dc262644', borderColor:'#dc2626', borderWidth:2, borderRadius:6 }] },
      options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,grid:{color:'#f1f5f9'}},x:{grid:{display:false},ticks:{maxRotation:45}}} }
    });

    document.getElementById('student-report-table').innerHTML = studentData.data.slice(0,10).map(s => `
      <tr>
        <td><strong>${s.student_name}</strong></td>
        <td><span class="badge badge-primary">${s.classroom_name||'—'}</span></td>
        <td><span class="badge badge-danger">${s.absence_count||0}</span></td>
        <td>${s.absence_rate||0}%</td>
      </tr>`).join('');
  }
}

loadReports();
</script>
</body>
</html>
