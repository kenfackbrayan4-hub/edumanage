<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('delegate');
require_once __DIR__ . '/../includes/layout.php';
$user        = currentUser();
$pageTitle   = 'Logbook';
$currentPage = '/edumanage/delegate/logbook.php';

// Determine current semester based on date
$month = (int)date('n');
$currentSemester = ($month >= 9 || $month == 1) ? '1' : '2';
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

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div>
          <h1>Class Logbook</h1>
          <p>Record what was taught in each session</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('modal-add-entry')">
          <i class="fas fa-plus"></i> New Logbook Entry
        </button>
      </div>

      <!-- Semester filter tabs -->
      <div class="tabs" style="margin-bottom:0;">
        <div class="tab <?= $currentSemester=='1'?'active':'' ?>" onclick="filterSemester('1',this)">
          <i class="fas fa-calendar-alt"></i> Semester 1
          <span style="font-size:11px;color:var(--text-muted);margin-left:4px;">(Sep – Jan)</span>
        </div>
        <div class="tab <?= $currentSemester=='2'?'active':'' ?>" onclick="filterSemester('2',this)">
          <i class="fas fa-calendar-alt"></i> Semester 2
          <span style="font-size:11px;color:var(--text-muted);margin-left:4px;">(Feb – Jul)</span>
        </div>
        <div class="tab" onclick="filterSemester('all',this)">
          <i class="fas fa-list"></i> All Entries
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-book"></i> Logbook Entries <span id="entry-count" class="badge badge-primary" style="margin-left:4px;"></span></h3>
          <div class="search-wrap" style="width:220px;">
            <i class="fas fa-search"></i>
            <input type="text" id="search" class="form-control" placeholder="Search entries…">
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Semester</th>
                <th>Subject</th>
                <th>Topic Covered</th>
                <th>Chapter</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody id="logbook-table">
              <tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- ADD ENTRY MODAL -->
<div class="modal-overlay" id="modal-add-entry">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-book-open"></i> New Logbook Entry</h3>
      <button class="modal-close" data-close-modal="modal-add-entry">&times;</button>
    </div>
    <div class="modal-body">

      <!-- Semester picker -->
      <div class="form-group">
        <label class="form-label">Semester *</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <label style="display:flex;align-items:center;gap:10px;padding:12px 16px;border:2px solid var(--border);border-radius:10px;cursor:pointer;transition:all .15s;" id="sem1-card">
            <input type="radio" name="semester" value="1" id="sem1" <?= $currentSemester=='1'?'checked':'' ?> onchange="updateSemCard()">
            <div>
              <div style="font-weight:700;">Semester 1</div>
              <div style="font-size:12px;color:var(--text-muted);">September → January</div>
            </div>
          </label>
          <label style="display:flex;align-items:center;gap:10px;padding:12px 16px;border:2px solid var(--border);border-radius:10px;cursor:pointer;transition:all .15s;" id="sem2-card">
            <input type="radio" name="semester" value="2" id="sem2" <?= $currentSemester=='2'?'checked':'' ?> onchange="updateSemCard()">
            <div>
              <div style="font-weight:700;">Semester 2</div>
              <div style="font-size:12px;color:var(--text-muted);">February → July</div>
            </div>
          </label>
        </div>
      </div>

      <!-- Session from attendance -->
      <div class="form-group">
        <label class="form-label">Class Session (from Attendance) *</label>
        <select id="l-session" class="form-control">
          <option value="">— Loading sessions… —</option>
        </select>
        <div class="form-hint">Sessions are your attendance records. Select the session this logbook entry is for.</div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Topic Covered *</label>
          <input type="text" id="l-topic" class="form-control" placeholder="e.g. Introduction to Process Scheduling">
        </div>
        <div class="form-group">
          <label class="form-label">Chapter</label>
          <input type="text" id="l-chapter" class="form-control" placeholder="e.g. Chapter 3 — CPU Scheduling">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Date *</label>
        <input type="date" id="l-date" class="form-control">
      </div>

      <div class="form-group">
        <label class="form-label">Additional Notes</label>
        <textarea id="l-notes" class="form-control" rows="3"
          placeholder="e.g. Students struggled with Gantt charts. Will review next session."></textarea>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-add-entry">Cancel</button>
      <button class="btn btn-primary" onclick="addEntry()"><i class="fas fa-save"></i> Save Entry</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script src="/edumanage/assets/js/export.js"></script>
<script>
document.getElementById('l-date').value = new Date().toISOString().split('T')[0];
let allEntries   = [];
let activeSemester = '<?= $currentSemester ?>';

// Highlight active semester card
function updateSemCard() {
  const s1 = document.getElementById('sem1').checked;
  document.getElementById('sem1-card').style.borderColor = s1 ? 'var(--primary)' : 'var(--border)';
  document.getElementById('sem1-card').style.background  = s1 ? 'var(--primary-light)' : '';
  document.getElementById('sem2-card').style.borderColor = !s1 ? 'var(--primary)' : 'var(--border)';
  document.getElementById('sem2-card').style.background  = !s1 ? 'var(--primary-light)' : '';
}
updateSemCard();

// Load sessions for dropdown
async function loadSessions() {
  const data = await apiFetch('/student-attendance.php');
  const sel  = document.getElementById('l-session');
  if (data.success && data.data.length) {
    sel.innerHTML = '<option value="">— Select session —</option>' +
      data.data.map(s =>
        `<option value="${s.id}">${s.subject||'Session'} — ${formatDate(s.date)} (${s.present_count} present)</option>`
      ).join('');
    // Pre-select from URL
    const urlSess = new URLSearchParams(window.location.search).get('session');
    if (urlSess) { sel.value = urlSess; openModal('modal-add-entry'); }
  } else {
    sel.innerHTML = '<option value="">— No sessions found. Mark attendance first. —</option>';
  }
}

// Load logbook entries
async function loadEntries() {
  const data   = await apiFetch('/logbook.php');
  allEntries   = data.data || [];
  applyFilter();
}

function filterSemester(sem, el) {
  activeSemester = sem;
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  applyFilter();
}

function applyFilter() {
  let filtered = allEntries;
  if (activeSemester !== 'all') {
    // Semester 1 = Sep–Jan, Semester 2 = Feb–Jul
    filtered = allEntries.filter(e => {
      const m = new Date(e.date).getMonth() + 1; // 1-based
      if (activeSemester === '1') return m >= 9 || m === 1;
      if (activeSemester === '2') return m >= 2 && m <= 7;
      return true;
    });
  }
  renderTable(filtered);
}

function renderTable(entries) {
  const tbody = document.getElementById('logbook-table');
  document.getElementById('entry-count').textContent = entries.length;
  if (!entries.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-book"></i><h4>No logbook entries yet</h4><p>Add an entry after each class session</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = entries.map(e => `
    <tr>
      <td style="white-space:nowrap;font-size:12px;">${formatDate(e.date)}</td>
      <td>${getSemesterBadge(e.date)}</td>
      <td><span class="badge badge-primary">${e.subject||'—'}</span></td>
      <td><strong>${e.topic_covered}</strong></td>
      <td>${e.chapter||'—'}</td>
      <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted);font-size:12px;"
          title="${e.notes||''}">${e.notes||'—'}</td>
    </tr>`).join('');
}

function getSemesterBadge(dateStr) {
  const m = new Date(dateStr).getMonth() + 1;
  if (m >= 9 || m === 1) return '<span class="badge badge-secondary">Sem 1</span>';
  if (m >= 2 && m <= 7)  return '<span class="badge badge-info">Sem 2</span>';
  return '<span class="badge badge-gray">—</span>';
}

async function addEntry() {
  const semesterVal = document.querySelector('input[name="semester"]:checked')?.value || '1';
  const payload = {
    session_id:    document.getElementById('l-session').value,
    topic_covered: document.getElementById('l-topic').value.trim(),
    chapter:       document.getElementById('l-chapter').value.trim(),
    notes:         document.getElementById('l-notes').value.trim(),
    date:          document.getElementById('l-date').value,
    semester:      semesterVal,
  };
  if (!payload.session_id || !payload.topic_covered) {
    showToast('Session and topic are required', 'warning'); return;
  }
  const data = await apiPost('/logbook.php', payload);
  if (data.success) {
    showToast('Logbook entry saved!', 'success');
    closeModal('modal-add-entry');
    document.getElementById('l-topic').value   = '';
    document.getElementById('l-chapter').value = '';
    document.getElementById('l-notes').value   = '';
    loadEntries();
  } else showToast(data.message || 'Failed', 'error');
}

document.getElementById('search').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  const filtered = allEntries.filter(en =>
    en.topic_covered.toLowerCase().includes(q) ||
    (en.subject||'').toLowerCase().includes(q) ||
    (en.chapter||'').toLowerCase().includes(q)
  );
  renderTable(filtered);
});

loadSessions();
loadEntries();
</script>
</body>
</html>
