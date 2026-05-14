<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Director Dashboard';
$currentPage = '/edumanage/director/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Director Dashboard — EduManage</title>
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

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div>
          <h1>School Overview</h1>
          <p id="today-date"></p>
        </div>
        <div>
          <button class="btn btn-outline" onclick="refreshAll()"><i class="fas fa-sync"></i> Refresh</button>
        </div>
      </div>

      <!-- Key Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Present Today</div><div class="stat-value" id="s-t-present">—</div></div>
          <div class="stat-icon green"><i class="fas fa-chalkboard-teacher"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Absent Today</div><div class="stat-value" id="s-t-absent">—</div></div>
          <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Student Absences Today</div><div class="stat-value" id="s-s-absent">—</div></div>
          <div class="stat-icon yellow"><i class="fas fa-user-slash"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Students</div><div class="stat-value" id="s-total-s">—</div></div>
          <div class="stat-icon blue"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Teachers</div><div class="stat-value" id="s-total-t">—</div></div>
          <div class="stat-icon cyan"><i class="fas fa-user-tie"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Classrooms</div><div class="stat-value" id="s-total-c">—</div></div>
          <div class="stat-icon purple"><i class="fas fa-school"></i></div>
        </div>
      </div>

      <!-- Charts -->
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px;">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-line"></i> Teacher Presence — Last 7 Days</h3></div>
          <div class="card-body"><canvas id="chart-week" height="180"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Today's Student Status</h3></div>
          <div class="card-body" style="display:flex;align-items:center;justify-content:center;">
            <canvas id="chart-pie" style="max-height:180px;max-width:180px;"></canvas>
          </div>
        </div>
      </div>

      <!-- Absence Table & Absent Teachers -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <!-- Today's Absent Teachers -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-user-times" style="color:var(--danger)"></i> Absent Teachers Today</h3>
            <a href="/edumanage/director/teachers.php" class="btn btn-sm btn-outline">Full Report</a>
          </div>
          <div id="absent-teachers-list">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>

        <!-- Student Absences by Class -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-list-check" style="color:var(--warning)"></i> Absences by Class Today</h3>
            <a href="/edumanage/director/attendance.php" class="btn btn-sm btn-outline">Full Report</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Class</th><th>Specialty</th><th>Absent</th><th>Present</th></tr></thead>
              <tbody id="class-absence-table">
                <tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
document.getElementById('today-date').textContent = new Date().toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

let pieChart;

async function loadSummary() {
  const data = await apiFetch('/dashboard/summary.php');
  if (!data.success) return;
  const d = data.data;
  document.getElementById('s-t-present').textContent = d.teachers_present ?? 0;
  document.getElementById('s-t-absent').textContent  = d.teachers_absent  ?? 0;
  // Show scheduled count in tooltip
  const schedEl = document.getElementById('s-t-present');
  if (schedEl && d.scheduled_today) {
    schedEl.title = `${d.teachers_present} of ${d.scheduled_today} scheduled`;
  }
  document.getElementById('s-s-absent').textContent  = d.student_absences ?? 0;
  document.getElementById('s-total-s').textContent   = d.total_students   ?? 0;
  document.getElementById('s-total-t').textContent   = d.total_teachers   ?? 0;
  document.getElementById('s-total-c').textContent   = d.total_classrooms ?? 0;

  if (pieChart) pieChart.destroy();
  pieChart = new Chart(document.getElementById('chart-pie'), {
    type: 'doughnut',
    data: {
      labels: ['Present','Absent','Late'],
      datasets:[{ data:[d.students_present||0, d.student_absences||0, d.students_late||0],
        backgroundColor:['#059669','#dc2626','#d97706'], borderWidth:0 }]
    },
    options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom',labels:{font:{size:11}}}} }
  });
}

async function loadWeeklyChart() {
  const days = [];
  const labels = [];
  for (let i=6; i>=0; i--) {
    const d = new Date(); d.setDate(d.getDate()-i);
    days.push(d.toISOString().split('T')[0]);
    labels.push(d.toLocaleDateString('en-GB',{day:'2-digit',month:'short'}));
  }
  const counts = await Promise.all(days.map(async date => {
    const d = await apiFetch(`/teacher-attendance.php?date=${date}`);
    return d.success ? d.data.filter(r => r.check_in).length : 0;
  }));
  new Chart(document.getElementById('chart-week'), {
    type: 'bar',
    data: { labels, datasets:[{ label:'Teachers Present', data:counts,
      backgroundColor:'#2563eb55', borderColor:'#2563eb', borderWidth:2, borderRadius:8 }] },
    options:{ responsive:true, maintainAspectRatio:false,
      plugins:{legend:{display:false}},
      scales:{y:{beginAtZero:true,grid:{color:'#f1f5f9'}},x:{grid:{display:false}}} }
  });
}

async function loadAbsentTeachers() {
  const today = new Date().toISOString().split('T')[0];
  const data  = await apiFetch(`/teacher-attendance.php?date=${today}&absent=1`);
  const div   = document.getElementById('absent-teachers-list');
  if (!data.success || !data.data.length) {
    div.innerHTML = '<div class="empty-state" style="padding:24px;"><i class="fas fa-check-circle" style="color:var(--success);font-size:28px;"></i><h4 style="margin-top:8px;">All scheduled teachers have checked in!</h4></div>';
    return;
  }
  // Group by teacher to show all their courses
  const teacherMap = {};
  data.data.forEach(t => {
    const key = t.teacher_id;
    if (!teacherMap[key]) teacherMap[key] = { ...t, courses: [] };
    if (t.subject) teacherMap[key].courses.push(t.subject + ' (' + (t.classroom_name||'') + ')');
  });
  div.innerHTML = Object.values(teacherMap).map(t => `
    <div style="padding:12px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:12px;">
      <div style="width:38px;height:38px;border-radius:50%;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0;">${t.teacher_name.charAt(0).toUpperCase()}</div>
      <div style="flex:1;">
        <div style="font-weight:700;font-size:13.5px;">${t.teacher_name}</div>
        <div style="font-size:11.5px;color:var(--text-muted);">${t.faculty || ''}${t.courses.length ? ' · ' + t.courses.join(', ') : ''}</div>
        ${t.start_time ? `<div style="font-size:11px;color:var(--danger);">Expected: ${t.start_time.substring(0,5)}</div>` : ''}
      </div>
      <span class="badge badge-danger">Absent</span>
    </div>`).join('');
}

async function loadClassAbsences() {
  const today = new Date().toISOString().split('T')[0];
  const data  = await apiFetch(`/student-attendance.php?date=${today}`);
  const tbody = document.getElementById('class-absence-table');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state" style="padding:20px;"><i class="fas fa-check-circle" style="color:var(--success)"></i><p style="margin-top:6px;">No attendance sessions recorded today</p></div></td></tr>';
    return;
  }
  // Group by classroom, accumulate across all sessions today
  const map = {};
  data.data.forEach(s => {
    const key = s.classroom_name + '|' + s.specialty + '|' + s.level;
    if (!map[key]) map[key] = {
      name:     s.classroom_name,
      specialty:s.specialty,
      level:    s.level,
      absent:   0,
      present:  0,
      late:     0
    };
    map[key].absent  += parseInt(s.absent_count   || 0);
    map[key].present += parseInt(s.present_count  || 0);
    map[key].late    += parseInt(s.late_count      || 0);
  });
  const rows = Object.values(map).sort((a,b) => b.absent - a.absent);
  tbody.innerHTML = rows.map(r => `
    <tr>
      <td><span class="badge badge-primary">${r.name}</span></td>
      <td style="font-size:12px;">${r.specialty} <span class="badge badge-gray" style="font-size:10px;">Y${r.level}</span></td>
      <td>${r.absent > 0 ? `<span class="badge badge-danger">${r.absent}</span>` : '<span class="badge badge-success">0</span>'}</td>
      <td><span class="badge badge-success">${r.present}</span></td>
    </tr>`).join('');
}

async function refreshAll() {
  showToast('Refreshing data…', 'info');
  await Promise.all([loadSummary(), loadAbsentTeachers(), loadClassAbsences()]);
  showToast('Data updated', 'success');
}

loadSummary();
loadWeeklyChart();
loadAbsentTeachers();
loadClassAbsences();
</script>
</body>
</html>
