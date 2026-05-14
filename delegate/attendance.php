<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('delegate');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = 'Mark Attendance';
$currentPage = '/edumanage/delegate/attendance.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?> — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>
    (function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    /* ── Per-student attendance row ── */
    .att-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 20px;
      border-bottom: 1px solid var(--border-light);
      transition: background .15s;
    }
    .att-row:last-child { border-bottom: none; }
    .att-row.status-present   { background: rgba(5,150,105,.07); }
    .att-row.status-absent    { background: rgba(220,38,38,.07); }
    .att-row.status-late      { background: rgba(217,119,6,.07); }
    .att-row.status-justified { background: rgba(8,145,178,.07); }

    .att-num {
      width: 26px; height: 26px;
      border-radius: 50%;
      background: var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: 11px; font-weight: 700;
      color: var(--text-muted);
      flex-shrink: 0;
    }
    .att-info { flex: 1; min-width: 0; }
    .att-name { font-weight: 600; font-size: 13.5px; color: var(--text-primary); }
    .att-num-label { font-size: 11px; color: var(--text-muted); }

    /* Status button group */
    .status-btns {
      display: flex;
      gap: 4px;
      flex-shrink: 0;
      flex-wrap: wrap;
    }
    .sbtn {
      padding: 5px 11px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      border: 1.5px solid transparent;
      cursor: pointer;
      background: transparent;
      font-family: inherit;
      transition: all .15s;
      line-height: 1;
    }
    /* Default (not selected) */
    .sbtn-present   { border-color: var(--success); color: var(--success); }
    .sbtn-absent    { border-color: var(--danger);  color: var(--danger); }
    .sbtn-late      { border-color: var(--warning); color: var(--warning); }
    .sbtn-justified { border-color: var(--info);    color: var(--info); }
    /* Selected (filled) */
    .sbtn-present.sel   { background: var(--success); color: #fff; }
    .sbtn-absent.sel    { background: var(--danger);  color: #fff; }
    .sbtn-late.sel      { background: var(--warning); color: #fff; }
    .sbtn-justified.sel { background: var(--info);    color: #fff; }

    /* Hover on unselected */
    .sbtn-present:not(.sel):hover   { background: var(--success-light); }
    .sbtn-absent:not(.sel):hover    { background: var(--danger-light); }
    .sbtn-late:not(.sel):hover      { background: var(--warning-light); }
    .sbtn-justified:not(.sel):hover { background: var(--info-light); }
  </style>
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">

      <div class="page-header">
        <h1>Mark Attendance</h1>
        <p>Record student presence for each class session</p>
      </div>

      <div id="no-class-warning" style="display:none;" class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        No classroom assigned to your account. Please contact the administrator.
      </div>

      <div id="main-content" style="display:none;">
        <div style="display:grid;grid-template-columns:340px 1fr;gap:24px;align-items:start;">

          <!-- ── Session setup panel ── -->
          <div>
            <div class="card" style="margin-bottom:12px;">
              <div class="card-header">
                <h3><i class="fas fa-cog"></i> Session</h3>
                <span id="cls-badge" class="badge badge-primary"></span>
              </div>
              <div class="card-body">
                <div class="form-group">
                  <label class="form-label">Date *</label>
                  <input type="date" id="session-date" class="form-control">
                </div>
                <div class="form-group">
                  <label class="form-label">Course from timetable</label>
                  <select id="session-timetable" class="form-control" onchange="onTimetableChange()">
                    <option value="">— Select course —</option>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Or type subject manually</label>
                  <input type="text" id="session-manual" class="form-control" placeholder="e.g. Operating Systems">
                </div>
                <button class="btn btn-primary" style="width:100%;" onclick="loadStudentList()">
                  <i class="fas fa-users"></i> Load Student List
                </button>
              </div>
            </div>

            <!-- Summary card — shown after loading -->
            <div class="card" id="summary-card" style="display:none;">
              <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Summary</h3></div>
              <div class="card-body" style="padding:14px 16px;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">
                  <div style="text-align:center;padding:10px;border-radius:8px;background:var(--success-light);">
                    <div style="font-size:22px;font-weight:800;color:var(--success);" id="cnt-present">0</div>
                    <div style="font-size:11px;color:var(--success);font-weight:600;">PRESENT</div>
                  </div>
                  <div style="text-align:center;padding:10px;border-radius:8px;background:var(--danger-light);">
                    <div style="font-size:22px;font-weight:800;color:var(--danger);" id="cnt-absent">0</div>
                    <div style="font-size:11px;color:var(--danger);font-weight:600;">ABSENT</div>
                  </div>
                  <div style="text-align:center;padding:10px;border-radius:8px;background:var(--warning-light);">
                    <div style="font-size:22px;font-weight:800;color:var(--warning);" id="cnt-late">0</div>
                    <div style="font-size:11px;color:var(--warning);font-weight:600;">LATE</div>
                  </div>
                  <div style="text-align:center;padding:10px;border-radius:8px;background:var(--info-light);">
                    <div style="font-size:22px;font-weight:800;color:var(--info);" id="cnt-justified">0</div>
                    <div style="font-size:11px;color:var(--info);font-weight:600;">JUSTIFIED</div>
                  </div>
                </div>
                <!-- Presence bar -->
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">
                  Presence rate: <strong id="pct-label">0%</strong>
                </div>
                <div class="progress">
                  <div class="progress-bar green" id="pct-bar" style="width:0%;transition:width .4s ease;"></div>
                </div>
              </div>
              <div style="padding:0 16px 16px;">
                <button class="btn btn-success" style="width:100%;" id="submit-btn" onclick="submitAttendance()">
                  <i class="fas fa-save"></i> Submit Attendance
                </button>
              </div>
            </div>
          </div>

          <!-- ── Student list panel ── -->
          <div class="card">
            <div class="card-header">
              <h3>
                <i class="fas fa-users"></i> Students
                <span id="student-count" class="badge badge-primary" style="margin-left:6px;"></span>
              </h3>
              <!-- Bulk action buttons -->
              <div style="display:flex;gap:6px;">
                <button class="btn btn-sm" style="border:1.5px solid var(--success);color:var(--success);background:transparent;font-weight:600;" onclick="markAll('present')">
                  <i class="fas fa-check"></i> All Present
                </button>
                <button class="btn btn-sm" style="border:1.5px solid var(--danger);color:var(--danger);background:transparent;font-weight:600;" onclick="markAll('absent')">
                  <i class="fas fa-times"></i> All Absent
                </button>
                <button class="btn btn-sm" style="border:1.5px solid var(--warning);color:var(--warning);background:transparent;font-weight:600;" onclick="markAll('late')">
                  <i class="fas fa-clock"></i> All Late
                </button>
                <button class="btn btn-sm" style="border:1.5px solid var(--info);color:var(--info);background:transparent;font-weight:600;" onclick="markAll('justified')">
                  <i class="fas fa-check-double"></i> All Justified
                </button>
              </div>
            </div>

            <!-- Search within list -->
            <div style="padding:10px 16px;border-bottom:1px solid var(--border);">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="student-search" class="form-control" placeholder="Search student name or number…" oninput="filterStudentList()">
              </div>
            </div>

            <div id="student-list" style="max-height:520px;overflow-y:auto;">
              <div class="empty-state" style="padding:48px 20px;">
                <i class="fas fa-list-check"></i>
                <h4>No students loaded yet</h4>
                <p>Select a session and click "Load Student List"</p>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Previous Sessions ── -->
        <div class="card" style="margin-top:24px;">
          <div class="card-header">
            <h3><i class="fas fa-history"></i> Previous Sessions</h3>
            <input type="date" id="history-date" class="form-control" style="width:160px;" onchange="loadHistory()">
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Subject</th><th>Date</th><th>Present</th><th>Absent</th><th>Late</th><th>Justified</th><th>Total</th></tr>
              </thead>
              <tbody id="history-tbody">
                <tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div><!-- /main-content -->

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
// ── State ────────────────────────────────────────────────────────────────────
let students      = [];   // full list {id, name, student_number, _status}
let myClassroomId = null;

// ── Init ─────────────────────────────────────────────────────────────────────
document.getElementById('session-date').value  = new Date().toISOString().split('T')[0];
document.getElementById('history-date').value  = new Date().toISOString().split('T')[0];

async function init() {
  const cls = await apiFetch('/classrooms.php');
  if (!cls.success || !cls.data || cls.data.length === 0) {
    document.getElementById('no-class-warning').style.display = '';
    return;
  }
  const myClass    = cls.data[0];
  myClassroomId    = myClass.id;
  document.getElementById('main-content').style.display = '';
  document.getElementById('cls-badge').textContent =
    `${myClass.name} — ${myClass.specialty} Y${myClass.level}`;

  // Load timetable dropdown
  const tt = await apiFetch('/timetable.php');
  if (tt.success && tt.data.length) {
    const sel = document.getElementById('session-timetable');
    tt.data.forEach(t => {
      const opt = document.createElement('option');
      opt.value            = t.id;
      opt.dataset.subject  = t.subject;
      opt.textContent      = `${t.subject}  (${t.day_of_week}  ${t.start_time.substring(0,5)}–${t.end_time.substring(0,5)})`;
      sel.appendChild(opt);
    });
  }

  // Pre-select from URL ?timetable=xx
  const urlTT = new URLSearchParams(window.location.search).get('timetable');
  if (urlTT) {
    document.getElementById('session-timetable').value = urlTT;
    onTimetableChange();
  }

  loadHistory();
}

function onTimetableChange() {
  const sel = document.getElementById('session-timetable');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.subject)
    document.getElementById('session-manual').value = opt.dataset.subject;
}

// ── Load student list ─────────────────────────────────────────────────────────
async function loadStudentList() {
  if (!myClassroomId) { showToast('No classroom assigned', 'error'); return; }
  const data = await apiFetch(`/students.php?classroom_id=${myClassroomId}`);
  if (!data.success || !data.data.length) {
    document.getElementById('student-list').innerHTML =
      '<div class="empty-state"><i class="fas fa-user-slash"></i><h4>No students in your class</h4><p>Ask admin to add students first</p></div>';
    return;
  }
  students = data.data.map(s => ({ ...s, _status: 'present' })); // default all present
  document.getElementById('student-count').textContent = students.length;
  document.getElementById('summary-card').style.display = '';
  renderStudentList(students);
  recalc();
}

// ── Render the student list ───────────────────────────────────────────────────
function renderStudentList(list) {
  const div = document.getElementById('student-list');
  if (!list.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-search"></i><h4>No matches</h4></div>';
    return;
  }

  // Find position in the FULL students array (so numbers stay consistent)
  div.innerHTML = list.map(s => {
    const idx = students.findIndex(x => parseInt(x.id) === parseInt(s.id));
    return `
    <div class="att-row status-${s._status}" id="row-${s.id}">
      <div class="att-num">${idx + 1}</div>
      <div class="att-info">
        <div class="att-name">${s.name}</div>
        <div class="att-num-label">${s.student_number}</div>
      </div>
      <div class="status-btns">
        <button class="sbtn sbtn-present   ${s._status==='present'   ? 'sel':''}" onclick="setStatus(${s.id},'present',this)">  <i class="fas fa-check"></i> Present</button>
        <button class="sbtn sbtn-absent    ${s._status==='absent'    ? 'sel':''}" onclick="setStatus(${s.id},'absent',this)">   <i class="fas fa-times"></i> Absent</button>
        <button class="sbtn sbtn-late      ${s._status==='late'      ? 'sel':''}" onclick="setStatus(${s.id},'late',this)">     <i class="fas fa-clock"></i> Late</button>
        <button class="sbtn sbtn-justified ${s._status==='justified' ? 'sel':''}" onclick="setStatus(${s.id},'justified',this)"><i class="fas fa-check-double"></i> Justified</button>
      </div>
    </div>`;
  }).join('');
}

// ── Set one student's status ──────────────────────────────────────────────────
function setStatus(studentId, status, clickedBtn) {
  // Update data model
  const student = students.find(s => parseInt(s.id) === parseInt(studentId));
  if (student) student._status = status;

  // Update the row's buttons — deselect all, select clicked
  const row = document.getElementById(`row-${studentId}`);
  if (!row) return;
  row.querySelectorAll('.sbtn').forEach(b => b.classList.remove('sel'));
  clickedBtn.classList.add('sel');

  // Update row background colour
  row.className = `att-row status-${status}`;

  recalc();
}

// ── Bulk mark all visible/filtered students ───────────────────────────────────
function markAll(status) {
  // Only mark students currently shown (respects search filter)
  const visibleIds = getVisibleStudentIds();
  students.forEach(s => {
    if (visibleIds.includes(parseInt(s.id))) s._status = status;
  });
  // Re-render only the visible students to keep filter active
  const q = document.getElementById('student-search').value.toLowerCase();
  const filtered = q
    ? students.filter(s => s.name.toLowerCase().includes(q) || s.student_number.toLowerCase().includes(q))
    : students;
  renderStudentList(filtered);
  recalc();
}

function getVisibleStudentIds() {
  return [...document.querySelectorAll('[id^="row-"]')]
    .map(el => parseInt(el.id.replace('row-', '')));
}

// ── Search / filter ───────────────────────────────────────────────────────────
function filterStudentList() {
  const q = document.getElementById('student-search').value.toLowerCase().trim();
  const filtered = q
    ? students.filter(s => s.name.toLowerCase().includes(q) || s.student_number.toLowerCase().includes(q))
    : students;
  renderStudentList(filtered);
}

// ── Recalculate summary counts ────────────────────────────────────────────────
function recalc() {
  const counts = { present:0, absent:0, late:0, justified:0 };
  students.forEach(s => counts[s._status]++);
  document.getElementById('cnt-present').textContent   = counts.present;
  document.getElementById('cnt-absent').textContent    = counts.absent;
  document.getElementById('cnt-late').textContent      = counts.late;
  document.getElementById('cnt-justified').textContent = counts.justified;
  const total = students.length || 1;
  const pct   = Math.round((counts.present + counts.late + counts.justified) / total * 100);
  document.getElementById('pct-label').textContent     = pct + '%';
  const bar = document.getElementById('pct-bar');
  bar.style.width = pct + '%';
  bar.className   = 'progress-bar ' + (pct >= 80 ? 'green' : pct >= 60 ? 'yellow' : 'red');
}

// ── Submit attendance ─────────────────────────────────────────────────────────
async function submitAttendance() {
  if (!students.length) { showToast('Load students first', 'warning'); return; }
  const date        = document.getElementById('session-date').value;
  const timetableId = document.getElementById('session-timetable').value || null;
  const subject     = document.getElementById('session-manual').value.trim() || 'Session';

  const btn = document.getElementById('submit-btn');
  btn.disabled = true;
  btn.innerHTML = '<div class="spinner spinner-sm" style="margin:0 auto;border-color:rgba(255,255,255,.3);border-top-color:white;"></div>';

  const payload = {
    timetable_id: timetableId,
    subject,
    date,
    entries: students.map(s => ({ student_id: s.id, status: s._status }))
  };

  const data = await apiPost('/student-attendance.php', payload);
  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save"></i> Submit Attendance';

  if (data.success) {
    const absent = data.data.absent || 0;
    showToast(`Attendance saved! ${absent} student(s) absent.`, 'success');
    loadHistory();
    if (absent > 0 && confirm(`Attendance saved!\n${absent} student(s) absent.\n\nWould you like to fill the logbook for this session?`)) {
      window.location.href = `/edumanage/delegate/logbook.php?session=${data.data.session_id}`;
    }
  } else {
    showToast(data.message || 'Failed to submit', 'error');
  }
}

// ── History table ─────────────────────────────────────────────────────────────
async function loadHistory() {
  const date  = document.getElementById('history-date').value;
  const tbody = document.getElementById('history-tbody');
  tbody.innerHTML = '<tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
  const data  = await apiFetch(`/student-attendance.php?date=${date}`);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:24px;"><i class="fas fa-clipboard"></i><h4>No sessions on this date</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(s => `
    <tr>
      <td><strong>${s.subject || 'Session'}</strong></td>
      <td style="font-size:12px;color:var(--text-muted);">${formatDate(s.date)}</td>
      <td><span class="badge badge-success">${s.present_count  || 0}</span></td>
      <td><span class="badge badge-danger"> ${s.absent_count   || 0}</span></td>
      <td><span class="badge badge-warning">${s.late_count     || 0}</span></td>
      <td><span class="badge badge-info">   ${s.justified_count|| 0}</span></td>
      <td><strong>${s.total || 0}</strong></td>
    </tr>`).join('');
}

init();
</script>
</body>
</html>
