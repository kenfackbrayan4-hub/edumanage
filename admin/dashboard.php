<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = 'Dashboard';
$currentPage = '/edumanage/admin/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — EduManage</title>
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

      <!-- Header -->
      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
          <h1>Welcome back, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> 👋</h1>
          <p id="today-display"></p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="/edumanage/admin/teacher-attendance.php" class="btn btn-primary">
            <i class="fas fa-user-check"></i> Teacher Check-In Terminal
          </a>
          <button class="btn btn-outline" onclick="loadAll()">
            <i class="fas fa-sync"></i> Refresh
          </button>
        </div>
      </div>

      <!-- Terminal Lock Banner (after 4pm) -->
      <div id="terminal-locked-banner" class="alert alert-warning" style="display:none;margin-bottom:16px;">
        <i class="fas fa-lock"></i>
        <strong>Check-in terminal is now closed.</strong> School closing time (16:00) has passed. The terminal reopens tomorrow morning.
      </div>

      <!-- TODAY Stats -->
      <div class="stats-grid" id="today-stats">
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Scheduled Today</div>
            <div class="stat-value" id="s-scheduled">—</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:2px;" id="s-day-name"></div>
          </div>
          <div class="stat-icon blue"><i class="fas fa-calendar-day"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Teachers Present</div>
            <div class="stat-value" id="s-present">—</div>
            <div style="font-size:11px;margin-top:2px;" id="s-late-badge"></div>
          </div>
          <div class="stat-icon green"><i class="fas fa-chalkboard-teacher"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Teachers Absent Today</div>
            <div class="stat-value" id="s-absent">—</div>
          </div>
          <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Student Absences Today</div>
            <div class="stat-value" id="s-student-abs">—</div>
          </div>
          <div class="stat-icon yellow"><i class="fas fa-user-slash"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value" id="s-requests">—</div>
          </div>
          <div class="stat-icon purple"><i class="fas fa-envelope-open-text"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info">
            <div class="stat-label">Total Students</div>
            <div class="stat-value" id="s-students">—</div>
          </div>
          <div class="stat-icon cyan"><i class="fas fa-users"></i></div>
        </div>
      </div>

      <!-- TODAY'S TEACHER SCHEDULE + CHECK-IN STATUS -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

        <!-- Scheduled teachers today with check-in status -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-calendar-check"></i> Today's Teacher Schedule</h3>
            <span class="badge badge-primary" id="schedule-count"></span>
          </div>
          <div id="schedule-list" style="max-height:380px;overflow-y:auto;">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>

        <!-- Pie chart + quick actions -->
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Student Presence Today</h3></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:16px;align-items:center;">
            <div style="max-width:200px;max-height:200px;">
              <canvas id="pie-chart"></canvas>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;width:100%;">
              <a href="/edumanage/admin/teacher-attendance.php" class="btn btn-primary btn-sm" style="text-align:center;"><i class="fas fa-terminal"></i> Check-In Terminal</a>
              <a href="/edumanage/admin/student-attendance.php" class="btn btn-outline btn-sm" style="text-align:center;"><i class="fas fa-list-check"></i> Student Absences</a>
              <a href="/edumanage/admin/requests.php" class="btn btn-outline btn-sm" style="text-align:center;"><i class="fas fa-envelope"></i> Requests</a>
              <a href="/edumanage/admin/reports.php" class="btn btn-outline btn-sm" style="text-align:center;"><i class="fas fa-chart-bar"></i> Reports</a>
              <a href="/edumanage/admin/fees.php" class="btn btn-outline btn-sm" style="text-align:center;"><i class="fas fa-money-bill-wave"></i> Fee Management</a>
              <a href="/edumanage/admin/calendar.php" class="btn btn-outline btn-sm" style="text-align:center;"><i class="fas fa-calendar-alt"></i> Calendar</a>
            </div>
          </div>
        </div>
      </div>

      <!-- YESTERDAY'S SUMMARY -->
      <div class="card" style="margin-bottom:24px;border-left:4px solid var(--secondary);">
        <div class="card-header" style="cursor:pointer;" onclick="toggleYesterday()">
          <h3><i class="fas fa-history" style="color:var(--secondary)"></i> Yesterday's Recording <span id="yesterday-date-label" style="font-size:13px;color:var(--text-muted);font-weight:500;"></span></h3>
          <button class="btn btn-sm btn-outline" id="yesterday-toggle-btn"><i class="fas fa-chevron-down"></i> Show</button>
        </div>
        <div id="yesterday-panel" style="display:none;">
          <!-- Yesterday stats bar -->
          <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;gap:24px;flex-wrap:wrap;">
            <div style="text-align:center;">
              <div style="font-size:22px;font-weight:800;color:var(--primary)" id="y-present">—</div>
              <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:600;">Present</div>
            </div>
            <div style="text-align:center;">
              <div style="font-size:22px;font-weight:800;color:var(--warning)" id="y-late">—</div>
              <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:600;">Late</div>
            </div>
            <div style="text-align:center;">
              <div style="font-size:22px;font-weight:800;color:var(--danger)" id="y-absent">—</div>
              <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:600;">Absent</div>
            </div>
            <div style="text-align:center;">
              <div style="font-size:22px;font-weight:800;color:var(--danger)" id="y-student-abs">—</div>
              <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:600;">Student Absences</div>
            </div>
            <div style="margin-left:auto;">
              <a id="y-full-link" href="#" class="btn btn-sm btn-outline"><i class="fas fa-external-link-alt"></i> Full Report</a>
            </div>
          </div>
          <!-- Yesterday teacher detail table -->
          <div class="table-wrap">
            <table>
              <thead><tr><th>Teacher</th><th>Subject(s)</th><th>Expected</th><th>Check-In</th><th>Check-Out</th><th>Hours</th><th>Status</th></tr></thead>
              <tbody id="yesterday-table">
                <tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ABSENCE SEARCH TOOL -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
          <h3><i class="fas fa-search"></i> Search Absence History</h3>
        </div>
        <div class="card-body">
          <div style="display:grid;grid-template-columns:auto 1fr auto auto auto;gap:10px;align-items:end;flex-wrap:wrap;" class="filters-bar">
            <div>
              <label class="form-label">Search type</label>
              <select id="abs-type" class="form-control" style="width:140px;">
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
              </select>
            </div>
            <div>
              <label class="form-label">Name or number</label>
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="abs-query" class="form-control" placeholder="Search by name…" onkeydown="if(event.key==='Enter') searchAbsences()">
              </div>
            </div>
            <div>
              <label class="form-label">From</label>
              <input type="date" id="abs-from" class="form-control">
            </div>
            <div>
              <label class="form-label">To</label>
              <input type="date" id="abs-to" class="form-control">
            </div>
            <div>
              <label class="form-label">&nbsp;</label>
              <button class="btn btn-primary" onclick="searchAbsences()"><i class="fas fa-search"></i> Search</button>
            </div>
          </div>
        </div>
        <div id="abs-results" style="display:none;">
          <!-- Results rendered here -->
        </div>
      </div>

      <!-- Recent Requests -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-envelope-open-text"></i> Recent Requests</h3>
          <a href="/edumanage/admin/requests.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>From</th><th>Type</th><th>Description</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody id="requests-table">
              <tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
const today    = new Date();
const todayStr = today.toISOString().split('T')[0];
const dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

document.getElementById('today-display').textContent =
  today.toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

// ── Terminal lock check ────────────────────────────────────────────────────────
function checkTerminalLock() {
  const h = today.getHours();
  const banner = document.getElementById('terminal-locked-banner');
  if (h < 8) {
    banner.style.display = '';
    banner.innerHTML = '<i class="fas fa-hourglass-start"></i> <strong>School not open yet.</strong> Check-in terminal opens at 08:00.';
  } else if (h >= 16) {
    banner.style.display = '';
    banner.innerHTML = '<i class="fas fa-lock"></i> <strong>Terminal closed.</strong> School day ended at 16:00. Terminal reopens tomorrow at 08:00.';
  } else {
    banner.style.display = 'none';
  }
}
checkTerminalLock();

// ── Load summary ──────────────────────────────────────────────────────────────
let pieChart;
async function loadSummary() {
  const data = await apiFetch('/dashboard/summary.php');
  if (!data.success) return;
  const d = data.data;

  document.getElementById('s-scheduled').textContent  = d.scheduled_today ?? 0;
  document.getElementById('s-present').textContent    = d.teachers_present ?? 0;
  document.getElementById('s-absent').textContent     = d.teachers_absent  ?? 0;
  document.getElementById('s-student-abs').textContent= d.student_absences ?? 0;
  document.getElementById('s-requests').textContent   = d.pending_requests ?? 0;
  document.getElementById('s-students').textContent   = d.total_students   ?? 0;
  document.getElementById('s-day-name').textContent   = 'Teachers on timetable for ' + (d.today_day || '');

  if (d.teachers_late > 0) {
    document.getElementById('s-late-badge').innerHTML =
      `<span class="badge badge-warning">${d.teachers_late} late</span>`;
  }

  // Yesterday summary
  const yDate = new Date(d.yesterday);
  document.getElementById('yesterday-date-label').textContent = `— ${yDate.toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long'})}`;
  document.getElementById('y-present').textContent     = d.y_present ?? 0;
  document.getElementById('y-late').textContent        = d.y_late    ?? 0;
  document.getElementById('y-absent').textContent      = d.y_absent  ?? 0;
  document.getElementById('y-student-abs').textContent = d.y_student_absences ?? 0;
  document.getElementById('y-full-link').href = `/edumanage/admin/reports.php?date=${d.yesterday}`;

  // Pie chart
  const present = parseInt(d.students_present)  || 0;
  const absent  = parseInt(d.student_absences)  || 0;
  const late    = parseInt(d.students_late)      || 0;
  if (pieChart) pieChart.destroy();
  pieChart = new Chart(document.getElementById('pie-chart'), {
    type: 'doughnut',
    data: {
      labels: ['Present','Absent','Late'],
      datasets:[{ data:[present,absent,late],
        backgroundColor:['#059669','#dc2626','#d97706'], borderWidth:0, hoverOffset:4 }]
    },
    options:{ responsive:true, maintainAspectRatio:true,
      plugins:{legend:{position:'bottom',labels:{font:{size:11}}}} }
  });
}

// ── Load today's teacher schedule with live check-in status ───────────────────
async function loadSchedule() {
  const todayDay = dayNames[today.getDay()].toLowerCase();
  // Get scheduled teachers
  const [ttData, attData] = await Promise.all([
    apiFetch(`/timetable.php?day=${todayDay}`),
    apiFetch(`/teacher-attendance.php?date=${todayStr}`)
  ]);

  const div = document.getElementById('schedule-list');
  if (!ttData.success || !ttData.data.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No classes scheduled today</h4></div>';
    document.getElementById('schedule-count').textContent = '0 teachers';
    return;
  }

  // Build check-in map: teacher_id -> record
  const checkinMap = {};
  (attData.data || []).forEach(r => checkinMap[r.teacher_id] = r);

  // Group ALL slots by teacher — every specialty included
  const teacherMap = {};
  (ttData.data || []).forEach(t => {
    if (!teacherMap[t.teacher_id]) {
      teacherMap[t.teacher_id] = {
        teacher_id:   t.teacher_id,
        teacher_name: t.teacher_name,
        faculty:      t.faculty || '',
        slots:        []
      };
    }
    teacherMap[t.teacher_id].slots.push(t);
  });

  const teachers = Object.values(teacherMap)
    .sort((a,b) => {
      // Sort by earliest slot time
      const aMin = a.slots.reduce((m,s)=> s.start_time<m?s.start_time:m, '99:99');
      const bMin = b.slots.reduce((m,s)=> s.start_time<m?s.start_time:m, '99:99');
      return aMin.localeCompare(bMin);
    });

  const now = today.toTimeString().substring(0,8);
  document.getElementById('schedule-count').textContent = teachers.length + ' teacher(s) today';

  if (!teachers.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No classes scheduled today</h4></div>';
    return;
  }

  div.innerHTML = teachers.map(t => {
    const rec      = checkinMap[t.teacher_id];
    const earliest = t.slots.reduce((a,b) => a.start_time < b.start_time ? a : b);
    const expected = earliest.start_time;
    const isPast   = now > expected;

    let badge, rowStyle = '';
    if (rec && rec.check_in) {
      if (rec.status === 'late') {
        badge    = `<span class="badge badge-warning"><i class="fas fa-clock"></i> Late +${rec.minutes_late} min</span>`;
        rowStyle = 'background:var(--warning-light);';
      } else {
        badge    = `<span class="badge badge-success"><i class="fas fa-check"></i> ${rec.check_in.substring(0,5)}</span>`;
      }
    } else if (isPast) {
      badge    = `<span class="badge badge-danger"><i class="fas fa-exclamation-circle"></i> Not checked in</span>`;
      rowStyle = 'background:var(--danger-light);';
    } else {
      badge    = `<span class="badge badge-gray"><i class="fas fa-hourglass-half"></i> Expected ${expected.substring(0,5)}</span>`;
    }

    // All their classes today
    const courseLines = t.slots.map(s =>
      `<div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">
        <span style="font-weight:600;color:var(--text-secondary);">${s.start_time.substring(0,5)}</span>
        · ${s.subject}
        <span class="badge badge-primary" style="font-size:10px;padding:2px 6px;">${s.classroom_name}</span>
        <span style="font-size:10px;color:var(--text-muted);">${s.specialty} Y${s.level}</span>
      </div>`
    ).join('');

    return `
      <div style="padding:12px 16px;border-bottom:1px solid var(--border-light);display:flex;align-items:flex-start;gap:12px;${rowStyle}">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0;">
          ${t.teacher_name.charAt(0).toUpperCase()}
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:700;font-size:13.5px;">${t.teacher_name}
            ${t.faculty ? `<span style="font-size:11px;color:var(--text-muted);font-weight:400;"> · ${t.faculty}</span>` : ''}
          </div>
          ${courseLines}
        </div>
        <div style="flex-shrink:0;margin-top:2px;">${badge}</div>
      </div>`;
  }).join('');
}

// ── Yesterday detail table ────────────────────────────────────────────────────
let yesterdayLoaded = false;
function toggleYesterday() {
  const panel = document.getElementById('yesterday-panel');
  const btn   = document.getElementById('yesterday-toggle-btn');
  const open  = panel.style.display !== 'none';
  panel.style.display = open ? 'none' : '';
  btn.innerHTML = open ? '<i class="fas fa-chevron-down"></i> Show' : '<i class="fas fa-chevron-up"></i> Hide';
  if (!open && !yesterdayLoaded) loadYesterdayDetail();
}

async function loadYesterdayDetail() {
  yesterdayLoaded = true;
  const yesterday = new Date(); yesterday.setDate(yesterday.getDate()-1);
  const yStr   = yesterday.toISOString().split('T')[0];
  const yDay   = dayNames[yesterday.getDay()].toLowerCase();
  const tbody  = document.getElementById('yesterday-table');

  const [ttData, attData] = await Promise.all([
    apiFetch(`/timetable.php?day=${yDay}`),
    apiFetch(`/teacher-attendance.php?date=${yStr}`)
  ]);

  const checkinMap = {};
  if (attData.success) attData.data.forEach(r => checkinMap[r.teacher_id] = r);

  if (!ttData.success || !ttData.data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No classes were scheduled yesterday</h4></div></td></tr>';
    return;
  }

  // Group by teacher
  const teacherMap = {};
  ttData.data.forEach(t => {
    if (!teacherMap[t.teacher_id]) teacherMap[t.teacher_id] = { ...t, subjects: [] };
    teacherMap[t.teacher_id].subjects.push(t.subject);
  });

  tbody.innerHTML = Object.values(teacherMap).map(t => {
    const rec  = checkinMap[t.teacher_id];
    const stat = rec?.status ?? 'absent';
    const badge = stat==='on_time' ? '<span class="badge badge-success">On Time</span>'
                : stat==='late'    ? `<span class="badge badge-warning">Late +${rec.minutes_late}min</span>`
                : '<span class="badge badge-danger">Absent</span>';
    return `<tr>
      <td><strong>${t.teacher_name}</strong><br><small style="color:var(--text-muted)">${t.faculty||''}</small></td>
      <td style="font-size:12px;">${[...new Set(t.subjects)].join(', ')}</td>
      <td>${rec?.expected_time ? rec.expected_time.substring(0,5) : '—'}</td>
      <td>${rec?.check_in  ? `<span class="badge badge-success">${rec.check_in.substring(0,5)}</span>`  : '—'}</td>
      <td>${rec?.check_out ? `<span class="badge badge-info">${rec.check_out.substring(0,5)}</span>` : '—'}</td>
      <td>${rec?.hours_done > 0 ? `<strong>${rec.hours_done}h</strong>` : '—'}</td>
      <td>${badge}</td>
    </tr>`;
  }).join('');
}

// ── Absence search ────────────────────────────────────────────────────────────
function initAbsenceSearch() {
  // Restrict to current academic year: Sep 1 -> Jul 31
  const now   = new Date();
  const month = now.getMonth() + 1; // 1-based
  const year  = now.getFullYear();
  const acadStart = month >= 9 ? `${year}-09-01` : `${year-1}-09-01`;
  const acadEnd   = month >= 9 ? `${year+1}-07-31` : `${year}-07-31`;
  document.getElementById('abs-from').value = acadStart;
  document.getElementById('abs-to').value   = acadEnd;
  // Show academic year label
  const label = document.getElementById('abs-year-label');
  if (label) label.textContent = `Academic year: ${acadStart.substring(0,4)}–${acadEnd.substring(0,4)}`;
}

async function searchAbsences() {
  const type  = document.getElementById('abs-type').value;
  const query = document.getElementById('abs-query').value.trim();
  const from  = document.getElementById('abs-from').value;
  const to    = document.getElementById('abs-to').value;

  const resultsDiv = document.getElementById('abs-results');
  resultsDiv.style.display = '';
  resultsDiv.innerHTML = '<div class="loading-state" style="padding:32px;"><div class="spinner"></div><span>Searching…</span></div>';

  const data = await apiFetch(`/search/absences.php?type=${type}&q=${encodeURIComponent(query)}&from=${from}&to=${to}`);

  if (!data.success || !data.data.length) {
    resultsDiv.innerHTML = `<div class="empty-state" style="padding:32px;"><i class="fas fa-search"></i><h4>No ${type} absences found</h4><p>${query ? 'Try a different name or expand the date range.' : 'No absences recorded in this period.'}</p></div>`;
    return;
  }

  if (type === 'student') {
    resultsDiv.innerHTML = `
      <div style="padding:12px 20px;font-size:13px;color:var(--text-muted);border-bottom:1px solid var(--border);">
        Found <strong>${data.data.length}</strong> student(s) with absences
      </div>
      ${data.data.map(s => `
        <div style="padding:16px 20px;border-bottom:1px solid var(--border-light);">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div>
              <div style="font-weight:700;font-size:14px;">${s.student_name} <code style="font-size:11px;background:var(--border-light);padding:2px 6px;border-radius:4px;">${s.student_number}</code></div>
              <div style="font-size:12px;color:var(--text-muted);">${s.classroom_name} — ${s.specialty} Year ${s.level}</div>
            </div>
            <div style="display:flex;gap:6px;">
              <span class="badge badge-danger">${s.total_absent} absent</span>
              ${s.total_late > 0 ? `<span class="badge badge-warning">${s.total_late} late</span>` : ''}
              ${s.total_justified > 0 ? `<span class="badge badge-info">${s.total_justified} justified</span>` : ''}
            </div>
          </div>
          <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:6px;">
            ${s.absences.map(a => `
              <span title="${a.subject||'Session'}" class="badge ${a.status==='absent'?'badge-danger':a.status==='late'?'badge-warning':'badge-info'}" style="font-size:11px;">
                ${formatDate(a.date)} · ${a.subject||'Session'}
              </span>`).join('')}
          </div>
        </div>`).join('')}`;
  } else {
    resultsDiv.innerHTML = `
      <div style="padding:12px 20px;font-size:13px;color:var(--text-muted);border-bottom:1px solid var(--border);">
        Found <strong>${data.data.length}</strong> teacher(s)
      </div>
      ${data.data.map(t => `
        <div style="padding:16px 20px;border-bottom:1px solid var(--border-light);">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
            <div>
              <div style="font-weight:700;font-size:14px;">${t.teacher_name}</div>
              <div style="font-size:12px;color:var(--text-muted);">${t.faculty||'—'}</div>
            </div>
            <div style="display:flex;gap:6px;">
              <span class="badge badge-success">${t.total_present} present</span>
              ${t.total_late > 0 ? `<span class="badge badge-warning">${t.total_late} late</span>` : ''}
              ${t.total_absent > 0 ? `<span class="badge badge-danger">${t.total_absent} absent</span>` : ''}
              <span class="badge badge-info">${parseFloat(t.total_hours).toFixed(1)}h total</span>
            </div>
          </div>
          <div class="table-wrap" style="border:1px solid var(--border);border-radius:8px;overflow:hidden;">
            <table style="font-size:12px;">
              <thead><tr><th>Date</th><th>Course(s)</th><th>Expected</th><th>Check-In</th><th>Check-Out</th><th>Hours</th><th>Status</th></tr></thead>
              <tbody>
                ${(t.records||[]).map(r => `
                  <tr>
                    <td>${formatDate(r.date)}</td>
                    <td>${r.subjects||'—'}</td>
                    <td>${r.expected_time ? r.expected_time.substring(0,5) : '—'}</td>
                    <td>${r.check_in  ? r.check_in.substring(0,5)  : '—'}</td>
                    <td>${r.check_out ? r.check_out.substring(0,5) : '—'}</td>
                    <td>${r.hours_done > 0 ? r.hours_done+'h' : '—'}</td>
                    <td>${r.status==='on_time'?'<span class="badge badge-success">On Time</span>':r.status==='late'?`<span class="badge badge-warning">Late +${r.minutes_late}min</span>`:'<span class="badge badge-danger">Absent</span>'}</td>
                  </tr>`).join('')}
              </tbody>
            </table>
          </div>
        </div>`).join('')}`;
  }
}

// ── Requests table ────────────────────────────────────────────────────────────
async function loadRequests() {
  const data = await apiFetch('/requests.php?limit=5');
  const tbody = document.getElementById('requests-table');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-envelope-open"></i><h4>No requests yet</h4></div></td></tr>';
    return;
  }
  const typeLabels = {no_show_teacher:'No-Show Teacher',complaint:'Complaint',event_permission:'Event Permission',marks_issue:'Marks Issue',other:'Other'};
  tbody.innerHTML = data.data.map(r => `
    <tr>
      <td><strong>${r.sender_name}</strong><br><small style="color:var(--text-muted)">${r.sender_role}</small></td>
      <td><span class="badge badge-gray">${typeLabels[r.type]||r.type}</span></td>
      <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${r.description}">${r.description}</td>
      <td style="color:var(--text-muted);font-size:12px;">${formatDate(r.submitted_at)}</td>
      <td>${statusBadge(r.status)}</td>
      <td><a href="/edumanage/admin/requests.php?id=${r.id}" class="btn btn-sm btn-primary">Handle</a></td>
    </tr>`).join('');
}

async function loadAll() {
  await Promise.all([loadSummary(), loadSchedule(), loadRequests()]);
}

initAbsenceSearch();
loadAll();
setInterval(loadSchedule, 60000); // refresh schedule every minute
</script>
</body>
</html>
