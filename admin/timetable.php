<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Timetable Management';
$currentPage = '/edumanage/admin/timetable.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

      <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start;">
        <div>
          <h1>Timetable Management</h1>
          <p>Assign subjects and schedules to teachers and classrooms</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('modal-add-slot')">
          <i class="fas fa-plus"></i> Add Timetable Slot
        </button>
      </div>

      <!-- Filter Bar -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="padding:16px;">
          <div class="filters-bar">
            <div class="form-group" style="margin:0; flex:1; min-width:200px;">
              <select id="filter-teacher" class="form-control" onchange="loadTimetable()">
                <option value="">All Teachers</option>
              </select>
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:200px;">
              <select id="filter-classroom" class="form-control" onchange="loadTimetable()">
                <option value="">All Classrooms</option>
              </select>
            </div>
            <button class="btn btn-outline" onclick="loadTimetable()">
              <i class="fas fa-filter"></i> Filter
            </button>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-calendar-alt"></i> Timetable Entries</h3>
          <div class="search-wrap" style="width:220px;">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="search-input" placeholder="Search…">
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Teacher</th>
                <th>Classroom</th>
                <th>Subject</th>
                <th>Day</th>
                <th>Time</th>
                <th>Hrs/Week</th>
                <th>Total Hrs</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="timetable-table">
              <tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- ADD SLOT MODAL -->
<div class="modal-overlay" id="modal-add-slot">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-calendar-plus"></i> Add Timetable Slot</h3>
      <button class="modal-close" data-close-modal="modal-add-slot">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Teacher *</label>
          <select id="s-teacher" class="form-control">
            <option value="">— Select Teacher —</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Classroom *</label>
          <select id="s-classroom" class="form-control">
            <option value="">— Select Classroom —</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Subject / Course *</label>
        <input type="text" id="s-subject" class="form-control" placeholder="e.g. Operating Systems">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Day of Week *</label>
          <select id="s-day" class="form-control">
            <option value="monday">Monday</option>
            <option value="tuesday">Tuesday</option>
            <option value="wednesday">Wednesday</option>
            <option value="thursday">Thursday</option>
            <option value="friday">Friday</option>
            <option value="saturday">Saturday</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Start Time *</label>
          <input type="time" id="s-start" class="form-control" value="08:00">
        </div>
        <div class="form-group">
          <label class="form-label">End Time *</label>
          <input type="time" id="s-end" class="form-control" value="09:30">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Hours per Week</label>
          <input type="number" id="s-hrs-week" class="form-control" value="1.5" step="0.5" min="0.5">
        </div>
        <div class="form-group">
          <label class="form-label">Total Hours / Semester</label>
          <input type="number" id="s-hrs-total" class="form-control" value="30" step="1" min="1">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-add-slot">Cancel</button>
      <button class="btn btn-primary" onclick="addSlot()">
        <i class="fas fa-plus"></i> Add Slot
      </button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
const days = {monday:'Monday',tuesday:'Tuesday',wednesday:'Wednesday',thursday:'Thursday',friday:'Friday',saturday:'Saturday'};
let allEntries = [];

async function loadFilters() {
  const [teachers, classrooms] = await Promise.all([
    apiFetch('/users.php?role=teacher'),
    apiFetch('/classrooms.php')
  ]);

  const tSel = document.getElementById('filter-teacher');
  const sSel = document.getElementById('s-teacher');
  if (teachers.success) {
    teachers.data.forEach(t => {
      const opt = `<option value="${t.id}">${t.name}</option>`;
      tSel.innerHTML += opt;
      sSel.innerHTML += opt;
    });
  }

  const cSel = document.getElementById('filter-classroom');
  const scSel = document.getElementById('s-classroom');
  if (classrooms.success) {
    classrooms.data.forEach(c => {
      const label = `${c.name} — ${c.specialty} Y${c.level}`;
      cSel.innerHTML += `<option value="${c.id}">${label}</option>`;
      scSel.innerHTML += `<option value="${c.id}">${label}</option>`;
    });
  }
}

async function loadTimetable() {
  const teacherId   = document.getElementById('filter-teacher').value;
  const classroomId = document.getElementById('filter-classroom').value;
  let url = '/timetable.php?';
  if (teacherId)   url += `teacher_id=${teacherId}&`;
  if (classroomId) url += `classroom_id=${classroomId}&`;

  const tbody = document.getElementById('timetable-table');
  tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  const data = await apiFetch(url);
  if (!data.success) { showToast('Failed to load', 'error'); return; }
  allEntries = data.data || [];
  renderTable(allEntries);
}

function renderTable(entries) {
  const tbody = document.getElementById('timetable-table');
  if (!entries.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No timetable entries yet</h4><p>Add a slot to get started</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = entries.map(e => `
    <tr>
      <td><strong>${e.teacher_name}</strong><br><small style="color:var(--text-muted)">${e.teacher_faculty || ''}</small></td>
      <td><span class="badge badge-primary">${e.classroom_name}</span><br><small style="color:var(--text-muted)">${e.specialty} Y${e.level}</small></td>
      <td><strong>${e.subject}</strong></td>
      <td><span class="badge badge-gray">${days[e.day_of_week] || e.day_of_week}</span></td>
      <td>${e.start_time} — ${e.end_time}</td>
      <td>${e.hours_per_week}h</td>
      <td>${e.total_hours_semester}h</td>
      <td>
        <button class="btn btn-sm btn-danger" onclick="deleteSlot(${e.id})">
          <i class="fas fa-trash"></i>
        </button>
      </td>
    </tr>`).join('');
}

async function addSlot() {
  const payload = {
    teacher_id:           document.getElementById('s-teacher').value,
    classroom_id:         document.getElementById('s-classroom').value,
    subject:              document.getElementById('s-subject').value.trim(),
    day_of_week:          document.getElementById('s-day').value,
    start_time:           document.getElementById('s-start').value,
    end_time:             document.getElementById('s-end').value,
    hours_per_week:       document.getElementById('s-hrs-week').value,
    total_hours_semester: document.getElementById('s-hrs-total').value,
  };

  if (!payload.teacher_id || !payload.classroom_id || !payload.subject) {
    showToast('Please fill all required fields', 'warning'); return;
  }

  const data = await apiPost('/timetable.php', payload);
  if (data.success) {
    showToast('Timetable slot added!', 'success');
    closeModal('modal-add-slot');
    loadTimetable();
  } else {
    showToast(data.message || 'Failed to add slot', 'error');
  }
}

async function deleteSlot(id) {
  confirmAction('Delete this timetable slot?', async () => {
    const data = await apiDelete('/timetable.php', { id });
    if (data.success) { showToast('Slot deleted', 'success'); loadTimetable(); }
    else showToast('Delete failed', 'error');
  });
}

document.getElementById('search-input').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderTable(allEntries.filter(entry =>
    entry.subject.toLowerCase().includes(q) ||
    entry.teacher_name.toLowerCase().includes(q) ||
    entry.classroom_name.toLowerCase().includes(q)
  ));
});

loadFilters();
loadTimetable();
</script>
</body>
</html>
