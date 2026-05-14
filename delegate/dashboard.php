<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('delegate');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = 'Delegate Dashboard';
$currentPage = '/edumanage/delegate/dashboard.php';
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
        <h1>My Class Dashboard</h1>
        <p id="today-date"></p>
      </div>

      <!-- No classroom warning -->
      <div id="no-classroom-banner" class="alert alert-danger" style="display:none;">
        <i class="fas fa-exclamation-circle"></i>
        <strong>No classroom assigned to your account.</strong>
        Please contact the administrator to assign you to a classroom.
      </div>

      <!-- Classroom info banner -->
      <div id="classroom-banner" class="card" style="margin-bottom:20px;display:none;border-left:4px solid var(--primary);">
        <div class="card-body" style="padding:14px 20px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:44px;height:44px;border-radius:10px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--primary);">
              <i class="fas fa-school"></i>
            </div>
            <div>
              <div style="font-weight:800;font-size:16px;" id="cls-name">—</div>
              <div style="font-size:12px;color:var(--text-muted);" id="cls-info">—</div>
            </div>
          </div>
          <div style="height:36px;width:1px;background:var(--border);"></div>
          <div style="text-align:center;">
            <div style="font-size:22px;font-weight:800;color:var(--primary);" id="cls-students">—</div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Students</div>
          </div>
          <div style="margin-left:auto;">
            <a href="/edumanage/delegate/attendance.php" class="btn btn-primary"><i class="fas fa-list-check"></i> Mark Attendance</a>
          </div>
        </div>
      </div>

      <div class="stats-grid" id="stats-section" style="display:none;">
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Absences Today</div><div class="stat-value" id="stat-absences">—</div></div>
          <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Sessions Recorded Today</div><div class="stat-value" id="stat-sessions">—</div></div>
          <div class="stat-icon yellow"><i class="fas fa-clipboard-list"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Pending Requests</div><div class="stat-value" id="stat-requests">—</div></div>
          <div class="stat-icon purple"><i class="fas fa-envelope"></i></div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;" id="quick-actions" style="display:none!important;">
        <a href="/edumanage/delegate/attendance.php" class="btn btn-primary"><i class="fas fa-list-check"></i> Mark Attendance</a>
        <a href="/edumanage/delegate/logbook.php" class="btn btn-outline"><i class="fas fa-book"></i> Fill Logbook</a>
        <a href="/edumanage/delegate/requests.php" class="btn btn-outline"><i class="fas fa-envelope"></i> Submit Request</a>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" id="main-grid">
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-calendar-day"></i> Today's Schedule</h3>
            <a href="/edumanage/delegate/timetable.php" class="btn btn-sm btn-outline">Full Schedule</a>
          </div>
          <div id="today-schedule"><div class="loading-state"><div class="spinner"></div></div></div>
        </div>
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-history"></i> Recent Sessions</h3>
            <a href="/edumanage/delegate/attendance.php" class="btn btn-sm btn-outline">View All</a>
          </div>
          <div id="recent-sessions"><div class="loading-state"><div class="spinner"></div></div></div>
        </div>
      </div>

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
document.getElementById('today-date').textContent = new Date().toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
const todayDay = new Date().toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();

async function init() {
  // Load MY classroom (API now restricts by delegate_id automatically)
  const cls = await apiFetch('/classrooms.php');

  if (!cls.success || !cls.data || cls.data.length === 0) {
    document.getElementById('no-classroom-banner').style.display = '';
    document.getElementById('main-grid').style.display = 'none';
    return;
  }

  const myClass = cls.data[0]; // delegate only gets their own classroom
  document.getElementById('classroom-banner').style.display = '';
  document.getElementById('stats-section').style.display    = '';
  document.getElementById('cls-name').textContent    = myClass.name;
  document.getElementById('cls-info').textContent    = `${myClass.specialty} — Year ${myClass.level} | ${myClass.academic_year || ''}`;
  document.getElementById('cls-students').textContent= myClass.student_count || 0;

  // Load stats
  const today = new Date().toISOString().split('T')[0];
  const attData = await apiFetch(`/student-attendance.php?date=${today}`);
  if (attData.success) {
    let absences = 0, sessions = 0;
    attData.data.forEach(s => { absences += parseInt(s.absent_count||0); sessions++; });
    document.getElementById('stat-absences').textContent = absences;
    document.getElementById('stat-sessions').textContent = sessions;
  }

  const reqData = await apiFetch('/requests.php?status=pending');
  document.getElementById('stat-requests').textContent = reqData.data?.length || 0;

  loadTodaySchedule();
  loadRecentSessions(today);
}

async function loadTodaySchedule() {
  const data = await apiFetch(`/timetable.php?day=${todayDay}`);
  const div  = document.getElementById('today-schedule');
  if (!data.success || !data.data.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-check"></i><h4>No classes today</h4></div>';
    return;
  }
  div.innerHTML = data.data.map(t => `
    <div style="padding:14px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:12px;">
      <div style="text-align:center;min-width:56px;">
        <div style="font-size:13px;font-weight:700;color:var(--primary)">${t.start_time.substring(0,5)}</div>
        <div style="font-size:11px;color:var(--text-muted)">${t.end_time.substring(0,5)}</div>
      </div>
      <div style="flex:1">
        <div style="font-weight:700">${t.subject}</div>
        <div style="font-size:12px;color:var(--text-muted)">Teacher: ${t.teacher_name}</div>
      </div>
      <a href="/edumanage/delegate/attendance.php?timetable=${t.id}" class="btn btn-sm btn-primary"><i class="fas fa-check"></i> Mark</a>
    </div>`).join('');
}

async function loadRecentSessions(today) {
  const data = await apiFetch(`/student-attendance.php?date=${today}`);
  const div  = document.getElementById('recent-sessions');
  if (!data.success || !data.data.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-clipboard"></i><h4>No sessions recorded today</h4><p>Mark attendance after each class</p></div>';
    return;
  }
  div.innerHTML = data.data.map(s => `
    <div style="padding:12px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;">
      <div>
        <div style="font-weight:600;font-size:13.5px">${s.subject || 'Session'}</div>
        <div style="font-size:12px;color:var(--text-muted)">${formatDate(s.date)} · ${s.total} students</div>
      </div>
      <div style="text-align:right;display:flex;gap:6px;">
        <span class="badge badge-success">${s.present_count} present</span>
        ${parseInt(s.absent_count) > 0 ? `<span class="badge badge-danger">${s.absent_count} absent</span>` : ''}
      </div>
    </div>`).join('');
}

init();
</script>
</body>
</html>
