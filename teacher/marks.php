<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Marks & Grades';
$currentPage = '/edumanage/teacher/marks.php';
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
        <div><h1>Marks &amp; Grades</h1><p>Add and manage student marks per course</p></div>
        <button class="btn btn-primary" onclick="openModal('modal-add-mark')">
          <i class="fas fa-plus"></i> Add Mark
        </button>
      </div>

      <!-- Filters -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <select id="f-classroom" class="form-control" style="flex:1;max-width:240px;" onchange="loadMarks()">
              <option value="">All My Classrooms</option>
            </select>
            <select id="f-subject" class="form-control" style="flex:1;max-width:200px;" onchange="loadMarks()">
              <option value="">All Subjects</option>
            </select>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3><i class="fas fa-star"></i> Marks</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Student</th><th>Class</th><th>Subject</th><th>Type</th><th>Score</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="marks-table">
              <tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- ADD MARK MODAL -->
<div class="modal-overlay" id="modal-add-mark">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-star"></i> Add Mark</h3>
      <button class="modal-close" data-close-modal="modal-add-mark">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Classroom *</label>
          <select id="m-classroom" class="form-control" onchange="loadStudentsForMark()">
            <option value="">— Select Classroom —</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Student *</label>
          <select id="m-student" class="form-control">
            <option value="">— Select Student —</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Subject *</label>
          <select id="m-subject" class="form-control">
            <option value="">— Select Subject —</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Mark Type</label>
          <select id="m-type" class="form-control">
            <option value="exam">Exam</option>
            <option value="quiz">Quiz / CC</option>
            <option value="homework">Homework / TP</option>
            <option value="project">Project</option>
            <option value="oral">Oral</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Score *</label>
          <input type="number" id="m-score" class="form-control" min="0" step="0.5" placeholder="0">
        </div>
        <div class="form-group">
          <label class="form-label">Max Score</label>
          <input type="number" id="m-max" class="form-control" value="20" min="1" step="1">
        </div>
        <div class="form-group">
          <label class="form-label">Date</label>
          <input type="date" id="m-date" class="form-control">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Comment (optional)</label>
        <textarea id="m-comment" class="form-control" rows="2" placeholder="Optional comment…"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-add-mark">Cancel</button>
      <button class="btn btn-primary" onclick="addMark()"><i class="fas fa-save"></i> Save Mark</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script src="/edumanage/assets/js/export.js"></script>
<script>
document.getElementById('m-date').value = new Date().toISOString().split('T')[0];
let myClasses = [];

async function loadFilters() {
  const data = await apiFetch('/timetable.php');
  if (!data.success) return;

  const classMap = {};
  const subjectMap = {};
  data.data.forEach(t => {
    classMap[t.classroom_id] = `${t.classroom_name} — ${t.specialty} Y${t.level}`;
    subjectMap[t.subject] = true;
  });
  myClasses = data.data;

  const fCls  = document.getElementById('f-classroom');
  const mCls  = document.getElementById('m-classroom');
  const mSubj = document.getElementById('m-subject');
  const fSubj = document.getElementById('f-subject');

  Object.entries(classMap).forEach(([id, name]) => {
    fCls.innerHTML  += `<option value="${id}">${name}</option>`;
    mCls.innerHTML  += `<option value="${id}">${name}</option>`;
  });
  Object.keys(subjectMap).forEach(s => {
    fSubj.innerHTML += `<option value="${s}">${s}</option>`;
    mSubj.innerHTML += `<option value="${s}">${s}</option>`;
  });
}

async function loadStudentsForMark() {
  const classroomId = document.getElementById('m-classroom').value;
  const sel = document.getElementById('m-student');
  sel.innerHTML = '<option value="">Loading…</option>';
  if (!classroomId) { sel.innerHTML = '<option value="">— Select Classroom first —</option>'; return; }

  const data = await apiFetch(`/students.php?classroom_id=${classroomId}`);
  sel.innerHTML = '<option value="">— Select Student —</option>';
  if (data.success) {
    data.data.forEach(s => {
      sel.innerHTML += `<option value="${s.id}">${s.name} (${s.student_number})</option>`;
    });
  }

  // Also update subjects for this classroom
  const subjects = myClasses.filter(t => t.classroom_id == classroomId).map(t => t.subject);
  const mSubj = document.getElementById('m-subject');
  mSubj.innerHTML = '<option value="">— Select Subject —</option>' +
    subjects.map(s => `<option value="${s}">${s}</option>`).join('');
}

async function loadMarks() {
  const classroomId = document.getElementById('f-classroom').value;
  const subject     = document.getElementById('f-subject').value;
  const tbody = document.getElementById('marks-table');
  tbody.innerHTML = '<tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  let url = '/marks.php?';
  if (classroomId) url += `classroom_id=${classroomId}&`;
  if (subject)     url += `subject=${encodeURIComponent(subject)}&`;

  const data = await apiFetch(url);
  if (!data.success || !data.data?.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-star"></i><h4>No marks yet</h4></div></td></tr>';
    return;
  }

  tbody.innerHTML = data.data.map(m => {
    const pct  = Math.round(m.score / m.max_score * 100);
    const color = pct >= 75 ? 'badge-success' : pct >= 50 ? 'badge-warning' : 'badge-danger';
    return `<tr>
      <td><strong>${m.student_name}</strong><br><small style="color:var(--text-muted)">${m.student_number}</small></td>
      <td><span class="badge badge-primary">${m.classroom_name}</span></td>
      <td>${m.subject}</td>
      <td><span class="badge badge-gray">${m.mark_type}</span></td>
      <td>
        <span class="badge ${color}">${m.score}/${m.max_score}</span>
        <div class="progress" style="width:60px;margin-top:4px;"><div class="progress-bar ${pct>=75?'green':pct>=50?'yellow':'red'}" style="width:${pct}%"></div></div>
      </td>
      <td style="font-size:12px;color:var(--text-muted)">${formatDate(m.date)}</td>
      <td>
        <button class="btn btn-sm btn-danger" onclick="deleteMark(${m.id})"><i class="fas fa-trash"></i></button>
      </td>
    </tr>`;
  }).join('');
}

async function addMark() {
  const payload = {
    student_id:   document.getElementById('m-student').value,
    classroom_id: document.getElementById('m-classroom').value,
    subject:      document.getElementById('m-subject').value,
    mark_type:    document.getElementById('m-type').value,
    score:        document.getElementById('m-score').value,
    max_score:    document.getElementById('m-max').value,
    comment:      document.getElementById('m-comment').value,
    date:         document.getElementById('m-date').value,
  };
  if (!payload.student_id || !payload.classroom_id || !payload.subject || payload.score === '') {
    showToast('Fill all required fields', 'warning'); return;
  }
  const data = await apiPost('/marks.php', payload);
  if (data.success) {
    showToast('Mark added!', 'success');
    closeModal('modal-add-mark');
    loadMarks();
  } else showToast(data.message || 'Failed', 'error');
}

async function deleteMark(id) {
  confirmAction('Delete this mark?', async () => {
    const data = await apiDelete('/marks.php', { id });
    if (data.success) { showToast('Deleted', 'success'); loadMarks(); }
    else showToast('Failed', 'error');
  });
}

loadFilters();
loadMarks();
</script>
</body>
</html>
