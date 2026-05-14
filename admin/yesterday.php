<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = "Yesterday's Report";
$currentPage = '/edumanage/admin/yesterday.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Yesterday's Report — EduManage</title>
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

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
          <h1>Daily Attendance Report</h1>
          <p>Complete record of teacher and student attendance for any past date</p>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <label class="form-label" style="margin:0;white-space:nowrap;">Select Date:</label>
          <input type="date" id="report-date" class="form-control" style="width:180px;" onchange="loadReport()">
          <button class="btn btn-outline" onclick="loadReport()"><i class="fas fa-sync"></i> Load</button>
        </div>
      </div>

      <!-- Summary stats -->
      <div class="stats-grid" style="margin-bottom:24px;" id="report-stats">
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Scheduled</div><div class="stat-value" id="rs-sched">—</div></div>
          <div class="stat-icon blue"><i class="fas fa-calendar-day"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Present</div><div class="stat-value" id="rs-present">—</div></div>
          <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Late</div><div class="stat-value" id="rs-late">—</div></div>
          <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Teachers Absent</div><div class="stat-value" id="rs-absent">—</div></div>
          <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Student Absences</div><div class="stat-value" id="rs-stuabs">—</div></div>
          <div class="stat-icon purple"><i class="fas fa-user-slash"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Hours Logged</div><div class="stat-value" id="rs-hours">—</div></div>
          <div class="stat-icon cyan"><i class="fas fa-hourglass-half"></i></div>
        </div>
      </div>

      <!-- Charts row -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Teacher Presence</h3></div>
          <div class="card-body" style="display:flex;justify-content:center;">
            <canvas id="chart-teacher-pie" style="max-height:200px;max-width:200px;"></canvas>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-bar"></i> Hours Logged per Teacher</h3></div>
          <div class="card-body"><canvas id="chart-hours" height="200"></canvas></div>
        </div>
      </div>

      <!-- Teacher detail table -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
          <h3><i class="fas fa-chalkboard-teacher"></i> Teacher Attendance Detail</h3>
          <div style="display:flex;gap:6px;margin-right:8px;">
            <button class="btn btn-sm btn-outline" onclick="exportTableCSV('teacher-table','teacher_attendance_report')"><i class="fas fa-file-csv"></i> CSV</button>
            <button class="btn btn-sm btn-outline" onclick="printSection('Teacher Attendance','teacher-table')"><i class="fas fa-print"></i> Print</button>
          </div>
          <div class="search-wrap" style="width:200px;">
            <i class="fas fa-search"></i>
            <input type="text" id="t-search" class="form-control" placeholder="Filter teachers…" oninput="filterTeacherTable()">
          </div>
        </div>
        <div class="table-wrap">
          <table id="teacher-table">
            <thead>
              <tr>
                <th>Teacher</th><th>Faculty</th><th>Course(s)</th>
                <th>Expected</th><th>Check-In</th><th>Check-Out</th>
                <th>Hours</th><th>Minutes Late</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="teacher-tbody">
              <tr><td colspan="9"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Student absences for that day -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-user-slash"></i> Student Absences That Day</h3>
          <div style="display:flex;gap:6px;margin-right:8px;">
            <button class="btn btn-sm btn-outline" onclick="exportTableCSV('student-abs-table','student_absences')"><i class="fas fa-file-csv"></i> CSV</button>
            <button class="btn btn-sm btn-outline" onclick="printSection('Student Absences','student-abs-table')"><i class="fas fa-print"></i> Print</button>
          </div>
          <div class="search-wrap" style="width:200px;">
            <i class="fas fa-search"></i>
            <input type="text" id="s-search" class="form-control" placeholder="Filter students…" oninput="filterStudentTable()">
          </div>
        </div>
        <div class="table-wrap">
          <table id="student-abs-table">
            <thead><tr><th>Student</th><th>Number</th><th>Class</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody id="student-tbody">
              <tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr>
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
let teacherRows = [], studentRows = [];
let teacherChart, hoursChart;

// Default: yesterday, or date from URL param
const urlDate = new URLSearchParams(window.location.search).get('date');
const yesterday = new Date(); yesterday.setDate(yesterday.getDate()-1);
document.getElementById('report-date').value = urlDate || yesterday.toISOString().split('T')[0];

async function loadReport() {
  const date    = document.getElementById('report-date').value;
  const dayName = new Date(date + 'T12:00:00').toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();
  const dayLabel = new Date(date + 'T12:00:00').toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

  document.querySelector('.page-header h1').textContent = `Report: ${dayLabel}`;

  // Load data in parallel
  const [ttData, attData, stuData] = await Promise.all([
    apiFetch(`/timetable.php?day=${dayName}`),
    apiFetch(`/teacher-attendance.php?date=${date}`),
    apiFetch(`/student-attendance.php?date=${date}`)
  ]);

  // ── Build teacher picture ──────────────────────────────────────────────────
  const scheduledMap = {};
  (ttData.data || []).forEach(t => {
    if (!scheduledMap[t.teacher_id]) {
      scheduledMap[t.teacher_id] = { name: t.teacher_name, faculty: t.teacher_faculty||'', subjects:[], expected: t.start_time };
    }
    scheduledMap[t.teacher_id].subjects.push(t.subject);
    if (t.start_time < scheduledMap[t.teacher_id].expected)
      scheduledMap[t.teacher_id].expected = t.start_time;
  });

  const checkinMap = {};
  (attData.data || []).forEach(r => checkinMap[r.teacher_id] = r);

  let nPresent=0, nLate=0, nAbsent=0, totalHours=0;
  teacherRows = Object.entries(scheduledMap).map(([tid, info]) => {
    const rec = checkinMap[tid];
    let status='absent', minsLate=0, checkIn='—', checkOut='—', hrs='—';
    if (rec?.check_in) {
      nPresent++;
      totalHours += parseFloat(rec.hours_done||0);
      status    = rec.status || 'on_time';
      minsLate  = rec.minutes_late || 0;
      checkIn   = rec.check_in.substring(0,5);
      checkOut  = rec.check_out ? rec.check_out.substring(0,5) : '—';
      hrs       = rec.hours_done > 0 ? rec.hours_done+'h' : '—';
      if (status === 'late') nLate++;
    } else { nAbsent++; }

    return { name: info.name, faculty: info.faculty,
      subjects: [...new Set(info.subjects)].join(', '),
      expected: info.expected.substring(0,5), checkIn, checkOut, hrs,
      minsLate, status };
  });

  // Stats
  document.getElementById('rs-sched').textContent   = Object.keys(scheduledMap).length;
  document.getElementById('rs-present').textContent = nPresent;
  document.getElementById('rs-late').textContent    = nLate;
  document.getElementById('rs-absent').textContent  = nAbsent;
  document.getElementById('rs-hours').textContent   = totalHours.toFixed(1)+'h';

  // Teacher table
  renderTeacherTable(teacherRows);

  // Pie chart
  if (teacherChart) teacherChart.destroy();
  teacherChart = new Chart(document.getElementById('chart-teacher-pie'), {
    type:'doughnut',
    data:{ labels:['On Time','Late','Absent'],
      datasets:[{data:[nPresent-nLate, nLate, nAbsent],
        backgroundColor:['#059669','#d97706','#dc2626'], borderWidth:0}]},
    options:{ responsive:true, maintainAspectRatio:true,
      plugins:{legend:{position:'bottom',labels:{font:{size:11}}}} }
  });

  // Hours bar chart
  const hoursData = teacherRows.filter(r=>r.hrs!=='—').slice(0,10);
  if (hoursChart) hoursChart.destroy();
  hoursChart = new Chart(document.getElementById('chart-hours'), {
    type:'bar',
    data:{ labels: hoursData.map(r=>r.name.split(' ')[0]),
      datasets:[{label:'Hours', data:hoursData.map(r=>parseFloat(r.hrs)||0),
        backgroundColor:'#2563eb44', borderColor:'#2563eb', borderWidth:2, borderRadius:6}]},
    options:{ responsive:true, maintainAspectRatio:false,
      plugins:{legend:{display:false}},
      scales:{y:{beginAtZero:true,grid:{color:'#f1f5f9'}},x:{grid:{display:false}}} }
  });

  // ── Student absences ───────────────────────────────────────────────────────
  studentRows = [];
  let totalStuAbs = 0;
  (stuData.data||[]).forEach(session => {
    // We need per-student entries — fetch them
    totalStuAbs += parseInt(session.absent_count||0);
  });
  document.getElementById('rs-stuabs').textContent = totalStuAbs;

  // Fetch per-student entries for all sessions on this date
  const allEntries = [];
  await Promise.all((stuData.data||[]).map(async session => {
    const e = await apiFetch(`/student-attendance.php?session_id=${session.id}`);
    if (e.success) {
      e.data.filter(en=>en.status!=='present').forEach(en => {
        allEntries.push({
          student_name:   en.student_name,
          student_number: en.student_number,
          classroom_name: session.classroom_name,
          subject:        session.subject || session.timetable_subject || '—',
          status:         en.status
        });
      });
    }
  }));
  studentRows = allEntries;
  renderStudentTable(studentRows);
}

function renderTeacherTable(rows) {
  const tbody = document.getElementById('teacher-tbody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No scheduled teachers found for this day</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r => {
    const badge = r.status==='on_time' ? '<span class="badge badge-success">On Time</span>'
                : r.status==='late'    ? `<span class="badge badge-warning">Late</span>`
                : '<span class="badge badge-danger">Absent</span>';
    return `<tr>
      <td><strong>${r.name}</strong></td>
      <td style="color:var(--text-muted)">${r.faculty}</td>
      <td style="font-size:12px;">${r.subjects}</td>
      <td>${r.expected}</td>
      <td>${r.checkIn !== '—' ? `<span class="badge badge-success">${r.checkIn}</span>` : '—'}</td>
      <td>${r.checkOut !== '—' ? `<span class="badge badge-info">${r.checkOut}</span>` : '—'}</td>
      <td><strong>${r.hrs}</strong></td>
      <td>${r.minsLate > 0 ? `<span style="color:var(--warning);font-weight:700;">+${r.minsLate} min</span>` : '—'}</td>
      <td>${badge}</td>
    </tr>`;
  }).join('');
}

function renderStudentTable(rows) {
  const tbody = document.getElementById('student-tbody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-check-circle"></i><h4>No student absences recorded</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r => `
    <tr>
      <td><strong>${r.student_name}</strong></td>
      <td><code style="font-size:11px;background:var(--border-light);padding:2px 6px;border-radius:4px;">${r.student_number}</code></td>
      <td><span class="badge badge-primary">${r.classroom_name}</span></td>
      <td>${r.subject}</td>
      <td>${statusBadge(r.status)}</td>
    </tr>`).join('');
}

function filterTeacherTable() {
  const q = document.getElementById('t-search').value.toLowerCase();
  renderTeacherTable(teacherRows.filter(r =>
    r.name.toLowerCase().includes(q) || r.faculty.toLowerCase().includes(q) || r.subjects.toLowerCase().includes(q)
  ));
}

function filterStudentTable() {
  const q = document.getElementById('s-search').value.toLowerCase();
  renderStudentTable(studentRows.filter(r =>
    r.student_name.toLowerCase().includes(q) || r.student_number.toLowerCase().includes(q)
  ));
}

loadReport();
</script>
</body>
</html>
