<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Teacher Dashboard';
$currentPage = '/edumanage/teacher/dashboard.php';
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
        <h1>Welcome, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> 👋</h1>
        <p id="today-date"></p>
      </div>

      <!-- Check-In Banner -->
      <div id="checkin-banner" class="card" style="margin-bottom:24px;border-left:4px solid var(--warning);background:var(--warning-light);">
        <div class="card-body" style="padding:16px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
          <div>
            <div style="font-weight:700;color:#92400e;"><i class="fas fa-clock"></i> You haven't checked in today</div>
            <div style="font-size:13px;color:#b45309;margin-top:2px;">Go to the admin office to validate your presence</div>
          </div>
          <span class="badge badge-warning" style="font-size:13px;padding:8px 14px;" id="checkin-status">Not checked in</span>
        </div>
      </div>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">My Classes Today</div><div class="stat-value" id="stat-classes">—</div></div>
          <div class="stat-icon blue"><i class="fas fa-chalkboard"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Total Students (All Classes)</div><div class="stat-value" id="stat-students">—</div></div>
          <div class="stat-icon green"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Hours This Month</div><div class="stat-value" id="stat-hours">—</div></div>
          <div class="stat-icon yellow"><i class="fas fa-hourglass-half"></i></div>
        </div>
        <div class="stat-card">
          <div class="stat-info"><div class="stat-label">Pending Reports</div><div class="stat-value" id="stat-requests">—</div></div>
          <div class="stat-icon purple"><i class="fas fa-envelope"></i></div>
        </div>
      </div>

      <!-- Today's Classes from Timetable -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-calendar-day"></i> Today's Schedule</h3>
            <a href="/edumanage/teacher/timetable.php" class="btn btn-sm btn-outline">Full Schedule</a>
          </div>
          <div id="today-schedule" style="padding:4px 0;">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-bell"></i> Recent Notifications</h3>
          </div>
          <div id="notif-list-page">
            <div class="loading-state"><div class="spinner"></div></div>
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
const todayDay = new Date().toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();

async function loadCheckin() {
  const today = new Date().toISOString().split('T')[0];
  const data = await apiFetch(`/teacher-attendance.php?date=${today}&self=1`);
  const banner = document.getElementById('checkin-banner');
  const status = document.getElementById('checkin-status');
  if (data.success && data.data?.length) {
    const rec = data.data[0];
    banner.style.borderLeftColor = 'var(--success)';
    banner.style.background = 'var(--success-light)';
    banner.querySelector('div').querySelector('div').style.color = '#065f46';
    banner.querySelector('div').querySelector('div').innerHTML = `<i class="fas fa-check-circle"></i> Checked in at ${rec.check_in}`;
    status.className = 'badge badge-success';
    status.textContent = rec.check_out ? `Done — ${rec.hours_done}h` : 'Present';
  }
}

async function loadTodaySchedule() {
  const data = await apiFetch(`/timetable.php?day=${todayDay}`);
  const div = document.getElementById('today-schedule');
  if (!data.success || !data.data?.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-check"></i><h4>No classes today</h4><p>Enjoy your day!</p></div>';
    document.getElementById('stat-classes').textContent = 0;
    return;
  }
  document.getElementById('stat-classes').textContent = data.data.length;
  div.innerHTML = data.data.map(t => `
    <div style="padding:14px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:12px;">
      <div style="text-align:center;min-width:56px;">
        <div style="font-size:13px;font-weight:700;color:var(--primary)">${t.start_time.substring(0,5)}</div>
        <div style="font-size:11px;color:var(--text-muted)">${t.end_time.substring(0,5)}</div>
      </div>
      <div style="flex:1">
        <div style="font-weight:700;font-size:14px">${t.subject}</div>
        <div style="font-size:12px;color:var(--text-muted)">${t.classroom_name} — ${t.specialty} Year ${t.level}</div>
      </div>
      <a href="/edumanage/teacher/students.php?classroom=${t.classroom_id}" class="btn btn-sm btn-outline">
        <i class="fas fa-users"></i>
      </a>
    </div>`).join('');
}

async function loadStats() {
  // Hours this month
  const from = new Date(); from.setDate(1);
  const f = from.toISOString().split('T')[0];
  const to = new Date().toISOString().split('T')[0];
  const rep = await apiFetch(`/reports/teachers.php?from=${f}&to=${to}`);
  if (rep.success && rep.data?.length) {
    document.getElementById('stat-hours').textContent = rep.data[0].total_hours + 'h';
  }

  // Student count from timetable
  const tt = await apiFetch('/timetable.php');
  if (tt.success) {
    const classroomIds = [...new Set(tt.data.map(t => t.classroom_id))];
    document.getElementById('stat-students').textContent = classroomIds.length + ' classes';
  }

  // Pending requests
  const req = await apiFetch('/requests.php?status=pending');
  document.getElementById('stat-requests').textContent = req.data?.length || 0;
}

async function loadNotifs() {
  const data = await apiFetch('/notifications/mine.php?limit=8');
  const div = document.getElementById('notif-list-page');
  if (!data.success || !data.data?.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-bell"></i><h4>No notifications</h4></div>';
    return;
  }
  div.innerHTML = data.data.map(n => `
    <div class="notif-item ${n.is_read?'':'unread'}">
      <div class="notif-icon ${n.type||'info'}"><i class="fas fa-bell"></i></div>
      <div style="flex:1">
        <div style="font-size:13px;font-weight:500">${n.message}</div>
        <div style="font-size:11px;color:var(--text-muted)">${timeSince(n.sent_at)}</div>
      </div>
    </div>`).join('');
}

loadCheckin();
loadTodaySchedule();
loadStats();
loadNotifs();
</script>
</body>
</html>
