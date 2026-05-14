<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = 'Teacher Check-In Terminal';
$currentPage = '/edumanage/admin/teacher-attendance.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Check-In Terminal — EduManage</title>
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
        <h1>Teacher Check-In Terminal</h1>
        <p>Teachers validate their presence by entering their credentials on this screen</p>
      </div>

      <!-- LOCKED BANNER -->
      <div id="locked-banner" class="alert alert-danger" style="display:none;margin-bottom:20px;">
        <i class="fas fa-lock" style="font-size:20px;"></i>
        <div>
          <strong>Terminal Closed — School hours ended (16:00)</strong><br>
          The check-in terminal is locked after 4 PM. It will reopen tomorrow morning.
          All attendance for today has been recorded.
        </div>
      </div>

      <!-- Server time + timezone -->
      <div class="alert alert-info" style="margin-bottom:20px;">
        <i class="fas fa-satellite-dish"></i>
        <span><strong>Server time:</strong> <span id="server-time-lbl">—</span> &nbsp;|&nbsp;
        Timezone: <strong>Africa/Douala (UTC+1)</strong> &nbsp;|&nbsp;
        Grace period: <strong>15 minutes</strong> after expected time before marking late.</span>
      </div>

      <div style="display:grid;grid-template-columns:400px 1fr;gap:24px;align-items:start;">

        <!-- ── TERMINAL CARD ──────────────────────────────────── -->
        <div>
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header">
              <h3><i class="fas fa-terminal"></i> Check-In / Check-Out</h3>
              <div id="browser-clock" style="font-size:20px;font-weight:800;color:var(--primary);font-variant-numeric:tabular-nums;"></div>
            </div>
            <div class="card-body">
              <div style="text-align:center;margin-bottom:16px;">
                <div id="today-date-lbl" style="font-size:14px;font-weight:600;"></div>
              </div>
              <div class="form-group">
                <label class="form-label"><i class="fas fa-envelope"></i> Teacher Email</label>
                <input type="email" id="t-email" class="form-control" placeholder="teacher@ime.cm" autocomplete="off">
              </div>
              <div class="form-group">
                <label class="form-label"><i class="fas fa-lock"></i> Password</label>
                <input type="password" id="t-pwd" class="form-control" placeholder="••••••••" autocomplete="new-password">
                <div class="form-hint">Teacher enters their own password to validate presence</div>
              </div>
              <div id="feedback" style="display:none;margin-bottom:12px;"></div>
              <div style="display:grid;gap:8px;" id="terminal-buttons">
                <button class="btn btn-primary btn-lg" id="btn-checkin" onclick="doAction('checkin')">
                  <i class="fas fa-sign-in-alt"></i> Validate Check-In
                </button>
                <button class="btn btn-outline btn-lg" id="btn-checkout" onclick="doAction('checkout')">
                  <i class="fas fa-sign-out-alt"></i> Validate Check-Out
                </button>
              </div>
            </div>
          </div>

          <!-- Date filter for log -->
          <div class="card">
            <div class="card-header">
              <h3><i class="fas fa-calendar"></i> View Date</h3>
              <input type="date" id="date-filter" class="form-control" style="width:160px;" onchange="loadLog()">
            </div>
          </div>
        </div>

        <!-- ── RIGHT PANEL: Today's schedule + log ───────────────── -->
        <div style="display:flex;flex-direction:column;gap:16px;">

          <!-- Scheduled teachers today -->
          <div class="card">
            <div class="card-header">
              <h3><i class="fas fa-calendar-check"></i> Scheduled Today — Who Should Be Here</h3>
              <span class="badge badge-primary" id="sched-count"></span>
            </div>
            <div id="sched-list" style="max-height:340px;overflow-y:auto;">
              <div class="loading-state"><div class="spinner"></div></div>
            </div>
          </div>

          <!-- Today's attendance log -->
          <div class="card">
            <div class="card-header">
              <h3><i class="fas fa-list-check"></i> Attendance Log</h3>
              <button class="btn btn-sm btn-outline" onclick="loadLog()"><i class="fas fa-sync"></i></button>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr><th>Teacher</th><th>Expected</th><th>Check-In</th><th>Check-Out</th><th>Hours</th><th>Status</th></tr>
                </thead>
                <tbody id="log-tbody">
                  <tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>
                </tbody>
              </table>
            </div>

            <!-- Not checked in -->
            <div style="padding:14px 16px;border-top:1px solid var(--border);">
              <div style="font-size:13px;font-weight:700;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-user-clock" style="color:var(--danger)"></i> Not Yet Checked In
              </div>
              <div id="absent-list" style="display:flex;flex-wrap:wrap;gap:6px;">
                <div class="spinner spinner-sm"></div>
              </div>
            </div>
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
const todayStr = new Date().toISOString().split('T')[0];
document.getElementById('date-filter').value = todayStr;
document.getElementById('today-date-lbl').textContent =
  new Date().toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

// Browser clock
function tick() {
  const t = new Date();
  document.getElementById('browser-clock').textContent =
    t.toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit',second:'2-digit'});

  const h = t.getHours();
  // Lock terminal before 08:00 or after 16:00
  const tooEarly = h < 8;
  const tooLate  = h >= 16;
  const locked   = tooEarly || tooLate;

  const banner = document.getElementById('locked-banner');
  if (tooEarly) {
    banner.style.display = '';
    banner.innerHTML = '<i class="fas fa-hourglass-start"></i> <div><strong>Terminal not open yet.</strong> The check-in terminal opens at <strong>08:00</strong>. Please come back then.</div>';
  } else if (tooLate) {
    banner.style.display = '';
    banner.innerHTML = '<i class="fas fa-lock"></i> <div><strong>Terminal Closed — School hours ended (16:00).</strong> The terminal reopens tomorrow at 08:00.</div>';
  } else {
    banner.style.display = 'none';
  }
  document.getElementById('terminal-buttons').style.opacity       = locked ? '.35' : '1';
  document.getElementById('terminal-buttons').style.pointerEvents = locked ? 'none' : '';
}
setInterval(tick, 1000); tick();

// Server time
async function loadServerTime() {
  try {
    const r = await fetch('/edumanage/api/v1/server-time.php');
    const d = await r.json();
    document.getElementById('server-time-lbl').textContent = d.time;
  } catch(e) {}
}
loadServerTime();

function showFeedback(msg, type) {
  const d = document.getElementById('feedback');
  const icons = {success:'check-circle', warning:'exclamation-triangle', error:'times-circle'};
  const alertClass = type==='success' ? 'alert-success' : type==='warning' ? 'alert-warning' : 'alert-danger';
  d.innerHTML = `<div class="alert ${alertClass}"><i class="fas fa-${icons[type]||'info-circle'}"></i> ${msg}</div>`;
  d.style.display = '';
  setTimeout(()=> d.style.display='none', 6000);
}

async function doAction(action) {
  const email = document.getElementById('t-email').value.trim();
  const pwd   = document.getElementById('t-pwd').value;
  if (!email || !pwd) { showFeedback('Please enter email and password', 'warning'); return; }

  const btn = document.getElementById(`btn-${action}`);
  btn.disabled = true;
  btn.innerHTML = '<div class="spinner spinner-sm" style="border-color:rgba(255,255,255,.3);border-top-color:white;margin:0 auto;"></div>';

  const data = await apiPost('/teacher-attendance.php', { action, email, password: pwd });

  btn.disabled = false;
  btn.innerHTML = action === 'checkin'
    ? '<i class="fas fa-sign-in-alt"></i> Validate Check-In'
    : '<i class="fas fa-sign-out-alt"></i> Validate Check-Out';

  if (data.success) {
    const d = data.data;
    if (action === 'checkin') {
      const lateNote = d.status === 'late'
        ? ` <strong style="color:var(--warning)">⏰ ${d.minutes_late} minutes late!</strong> (expected ${d.expected_time ? d.expected_time.substring(0,5) : '—'})`
        : ` ✅ On time!`;
      showFeedback(`${d.name} checked in at ${d.check_in.substring(0,5)}.${lateNote}`, d.status==='late' ? 'warning' : 'success');
    } else {
      showFeedback(`${d.name} checked out at ${d.check_out.substring(0,5)}. Hours logged: <strong>${d.hours_done}h</strong>`, 'success');
    }
    document.getElementById('t-email').value = '';
    document.getElementById('t-pwd').value   = '';
    loadLog(); loadSchedule();
  } else {
    showFeedback(data.message || 'Error', 'error');
  }
}

async function loadSchedule() {
  const date    = document.getElementById('date-filter').value;
  const dayName = new Date(date + 'T12:00:00').toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();

  const [ttData, attData] = await Promise.all([
    apiFetch(`/timetable.php?day=${dayName}`),
    apiFetch(`/teacher-attendance.php?date=${date}`)
  ]);

  const div = document.getElementById('sched-list');
  if (!ttData.success || !ttData.data.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No teachers scheduled this day</h4></div>';
    document.getElementById('sched-count').textContent = '0';
    return;
  }

  const checkinMap = {};
  (attData.data || []).forEach(r => checkinMap[r.teacher_id] = r);

  // Group ALL timetable slots by teacher — covers every specialty on this day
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

  const teachers = Object.values(teacherMap).sort((a,b) => {
    const aMin = a.slots.reduce((m,s)=> s.start_time<m?s.start_time:m, '99:99');
    const bMin = b.slots.reduce((m,s)=> s.start_time<m?s.start_time:m, '99:99');
    return aMin.localeCompare(bMin);
  });

  document.getElementById('sched-count').textContent = teachers.length;
  const now = new Date().toTimeString().substring(0,8);

  if (!teachers.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No teachers scheduled this day</h4></div>';
    return;
  }

  div.innerHTML = teachers.map(t => {
    const rec     = checkinMap[t.teacher_id];
    const earliest = t.slots.reduce((a,b)=>a.start_time<b.start_time?a:b);
    const exp     = earliest.start_time;
    const isPast  = (date === todayStr) && (now > exp);

    let badge, rowStyle = '';
    if (rec?.check_in) {
      if (rec.status === 'late') {
        badge     = `<span class="badge badge-warning"><i class="fas fa-clock"></i> Late +${rec.minutes_late}min</span>`;
        rowStyle  = 'background:var(--warning-light);';
      } else {
        badge     = `<span class="badge badge-success"><i class="fas fa-check"></i> ${rec.check_in.substring(0,5)}</span>`;
      }
    } else if (isPast) {
      badge     = `<span class="badge badge-danger"><i class="fas fa-exclamation-circle"></i> Absent</span>`;
      rowStyle  = 'background:var(--danger-light);';
    } else {
      badge     = `<span class="badge badge-gray"><i class="fas fa-hourglass-half"></i> ${exp.substring(0,5)}</span>`;
    }

    const slotLines = t.slots.map(s =>
      `<span style="font-size:10.5px;background:var(--primary-light);color:var(--primary);padding:2px 6px;border-radius:4px;font-weight:600;">${s.start_time.substring(0,5)} ${s.subject} · ${s.classroom_name} (${s.specialty})</span>`
    ).join(' ');

    return `
      <div style="padding:10px 14px;border-bottom:1px solid var(--border-light);display:flex;align-items:flex-start;gap:10px;${rowStyle}">
        <div style="width:34px;height:34px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;flex-shrink:0;">${t.teacher_name.charAt(0).toUpperCase()}</div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:700;font-size:13px;">${t.teacher_name}
            <span style="font-size:11px;color:var(--text-muted);font-weight:400;">${t.faculty ? '· '+t.faculty : ''}</span>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:4px;">${slotLines}</div>
        </div>
        <div style="flex-shrink:0;margin-top:2px;">${badge}</div>
      </div>`;
  }).join('');
}

async function loadLog() {
  const date  = document.getElementById('date-filter').value;
  const tbody = document.getElementById('log-tbody');
  tbody.innerHTML = '<tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  const data = await apiFetch(`/teacher-attendance.php?date=${date}`);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-clock"></i><h4>No check-ins recorded</h4></div></td></tr>';
  } else {
    tbody.innerHTML = data.data.map(r => `
      <tr>
        <td><strong>${r.teacher_name}</strong></td>
        <td>${r.expected_time ? r.expected_time.substring(0,5) : '—'}</td>
        <td>${r.check_in  ? `<span class="badge badge-success">${r.check_in.substring(0,5)}</span>`  : '—'}</td>
        <td>${r.check_out ? `<span class="badge badge-info">${r.check_out.substring(0,5)}</span>` : '—'}</td>
        <td>${r.hours_done > 0 ? `<strong>${r.hours_done}h</strong>` : '—'}</td>
        <td>${r.status==='on_time' ? '<span class="badge badge-success">On Time</span>'
               : r.status==='late' ? `<span class="badge badge-warning">Late +${r.minutes_late}min</span>`
               : r.check_in ? '<span class="badge badge-success">Present</span>'
               : '<span class="badge badge-danger">Absent</span>'}</td>
      </tr>`).join('');
  }

  // Absent list
  const absentData = await apiFetch(`/teacher-attendance.php?date=${date}&absent=1`);
  const absentDiv  = document.getElementById('absent-list');
  if (absentData.success && absentData.data.length) {
    absentDiv.innerHTML = absentData.data.map(t =>
      `<div style="display:flex;align-items:center;gap:6px;background:var(--danger-light);padding:6px 10px;border-radius:8px;font-size:12px;">
        <i class="fas fa-user-times" style="color:var(--danger)"></i>
        <div>
          <div style="font-weight:700;">${t.teacher_name}</div>
          <div style="font-size:10px;color:var(--text-muted);">${t.start_time ? 'Expected '+t.start_time.substring(0,5) : ''} · ${t.subject||''}</div>
        </div>
      </div>`).join('');
  } else {
    absentDiv.innerHTML = '<span class="badge badge-success"><i class="fas fa-check"></i> All scheduled teachers have checked in!</span>';
  }
}

document.addEventListener('keydown', e => {
  if (e.key === 'Enter' && document.activeElement.id !== 'date-filter') doAction('checkin');
});

loadLog();
loadSchedule();
setInterval(()=>{ loadLog(); loadSchedule(); }, 60000);
</script>
</body>
</html>
