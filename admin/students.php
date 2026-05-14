<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Student Management';
$currentPage = '/edumanage/admin/students.php';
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
        <div><h1>Student Management</h1><p>Add, edit, and organise students per classroom. Students can be moved between specialties.</p></div>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-outline" onclick="openModal('modal-bulk')"><i class="fas fa-file-import"></i> Bulk Import</button>
          <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-user-plus"></i> Add Student</button>
        </div>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="padding:16px;">
          <div class="filters-bar">
            <select id="filter-classroom" class="form-control" style="flex:1;max-width:260px;" onchange="loadStudents()">
              <option value="">All Classrooms</option>
            </select>
            <div class="search-wrap" style="flex:1;max-width:300px;">
              <i class="fas fa-search"></i>
              <input type="text" class="form-control" id="search-input" placeholder="Search by name or number…">
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-user-graduate"></i> Students <span id="student-count" class="badge badge-primary" style="margin-left:4px;"></span></h3>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Student Number</th><th>Classroom</th><th>Specialty</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="students-table">
              <tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- ADD/EDIT STUDENT MODAL -->
<div class="modal-overlay" id="modal-student">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-student-title"><i class="fas fa-user-plus"></i> Add Student</h3>
      <button class="modal-close" data-close-modal="modal-student">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="s-id">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" id="s-name" class="form-control" placeholder="e.g. Jean-Marie Fotso">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Student Number *</label>
          <input type="text" id="s-number" class="form-control" placeholder="e.g. IME2024001">
        </div>
        <div class="form-group">
          <label class="form-label">Classroom *</label>
          <select id="s-classroom" class="form-control">
            <option value="">— Select —</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Email (optional)</label>
          <input type="email" id="s-email" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Phone (optional)</label>
          <input type="text" id="s-phone" class="form-control">
        </div>
      </div>
      <div class="alert alert-info" id="edit-note" style="display:none;">
        <i class="fas fa-info-circle"></i> Changing the classroom will move this student to the new specialty/class immediately.
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-student">Cancel</button>
      <button class="btn btn-primary" id="modal-student-save" onclick="saveStudent()"><i class="fas fa-save"></i> Save</button>
    </div>
  </div>
</div>

<!-- BULK IMPORT MODAL -->
<div class="modal-overlay" id="modal-bulk">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-file-import"></i> Bulk Import Students</h3>
      <button class="modal-close" data-close-modal="modal-bulk">&times;</button>
    </div>
    <div class="modal-body">
      <div class="alert alert-info"><i class="fas fa-info-circle"></i> One student per line: <strong>Full Name, Student Number</strong></div>
      <div class="form-group">
        <label class="form-label">Classroom *</label>
        <select id="bulk-classroom" class="form-control"></select>
      </div>
      <div class="form-group">
        <label class="form-label">Student List</label>
        <textarea id="bulk-data" class="form-control" rows="10" placeholder="Jean Fotso, IME2024001&#10;Marie Kamga, IME2024002"></textarea>
      </div>
      <div id="bulk-preview" style="display:none;margin-top:12px;"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-bulk">Cancel</button>
      <button class="btn btn-outline" onclick="previewBulk()"><i class="fas fa-eye"></i> Preview</button>
      <button class="btn btn-primary" onclick="importBulk()"><i class="fas fa-file-import"></i> Import</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let allStudents = [];
let classroomOptions = '';

async function loadClassrooms() {
  const data = await apiFetch('/classrooms.php');
  if (!data.success) return;
  const options = data.data.map(c => `<option value="${c.id}">${c.name} — ${c.specialty} Y${c.level}</option>`).join('');
  classroomOptions = options;
  document.getElementById('filter-classroom').innerHTML += options;
  document.getElementById('bulk-classroom').innerHTML = '<option value="">— Select —</option>' + options;
  // Also populate student modal select
  document.getElementById('s-classroom').innerHTML = '<option value="">— Select —</option>' + options;
}

async function loadStudents() {
  const classroomId = document.getElementById('filter-classroom').value;
  const url = classroomId ? `/students.php?classroom_id=${classroomId}` : '/students.php';
  const tbody = document.getElementById('students-table');
  tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
  const data = await apiFetch(url);
  allStudents = data.data || [];
  document.getElementById('student-count').textContent = allStudents.length;
  renderStudents(allStudents);
}

function renderStudents(students) {
  const tbody = document.getElementById('students-table');
  if (!students.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-user-graduate"></i><h4>No students found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = students.map((s, i) => `
    <tr>
      <td style="color:var(--text-muted)">${i+1}</td>
      <td><strong>${s.name}</strong></td>
      <td><code style="background:var(--border-light);padding:2px 6px;border-radius:4px;font-size:12px;">${s.student_number}</code></td>
      <td><span class="badge badge-primary">${s.classroom_name||'—'}</span></td>
      <td>${s.specialty||'—'} Y${s.level||''}</td>
      <td style="color:var(--text-muted)">${s.email||'—'}</td>
      <td><span class="badge ${s.is_active?'badge-success':'badge-danger'}">${s.is_active?'Active':'Inactive'}</span></td>
      <td>
        <div style="display:flex;gap:4px;">
          <button class="btn btn-sm btn-outline" onclick='openEditModal(${JSON.stringify(s).replace(/'/g,"&#39;")})' title="Edit">
            <i class="fas fa-edit"></i>
          </button>
          <button class="btn btn-sm btn-danger" onclick="deleteStudent(${s.id},'${s.name.replace(/'/g,"&#39;")}')" title="Remove">
            <i class="fas fa-trash"></i>
          </button>
        </div>
      </td>
    </tr>`).join('');
}

function openAddModal() {
  document.getElementById('s-id').value = '';
  document.getElementById('s-name').value = '';
  document.getElementById('s-number').value = '';
  document.getElementById('s-classroom').value = '';
  document.getElementById('s-email').value = '';
  document.getElementById('s-phone').value = '';
  document.getElementById('modal-student-title').innerHTML = '<i class="fas fa-user-plus"></i> Add Student';
  document.getElementById('edit-note').style.display = 'none';
  openModal('modal-student');
}

function openEditModal(s) {
  document.getElementById('s-id').value       = s.id;
  document.getElementById('s-name').value     = s.name;
  document.getElementById('s-number').value   = s.student_number;
  document.getElementById('s-classroom').value= s.classroom_id;
  document.getElementById('s-email').value    = s.email || '';
  document.getElementById('s-phone').value    = s.phone || '';
  document.getElementById('modal-student-title').innerHTML = '<i class="fas fa-edit"></i> Edit Student';
  document.getElementById('edit-note').style.display = '';
  openModal('modal-student');
}

async function saveStudent() {
  const id        = document.getElementById('s-id').value;
  const payload = {
    name:           document.getElementById('s-name').value.trim(),
    student_number: document.getElementById('s-number').value.trim(),
    classroom_id:   document.getElementById('s-classroom').value,
    email:          document.getElementById('s-email').value.trim(),
    phone:          document.getElementById('s-phone').value.trim(),
  };
  if (!payload.name || !payload.student_number || !payload.classroom_id) {
    showToast('Fill all required fields', 'warning'); return;
  }

  let data;
  if (id) {
    payload.id = id;
    data = await apiFetch('/students.php', { method:'PUT', body: JSON.stringify(payload) });
  } else {
    data = await apiPost('/students.php', payload);
  }

  if (data.success) {
    showToast(id ? 'Student updated!' : 'Student added!', 'success');
    closeModal('modal-student');
    loadStudents();
  } else showToast(data.message || 'Failed', 'error');
}

function previewBulk() {
  const raw = document.getElementById('bulk-data').value.trim();
  if (!raw) { showToast('Enter data first', 'warning'); return; }
  const lines = raw.split('\n').filter(l => l.trim());
  const preview = document.getElementById('bulk-preview');
  preview.style.display = '';
  preview.innerHTML = `<div class="alert alert-info"><i class="fas fa-info-circle"></i> Found <strong>${lines.length}</strong> students to import</div>
    <div style="max-height:150px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;">
      ${lines.map((l,i) => {
        const [name,num] = l.split(',').map(s=>s.trim());
        return `<div style="padding:6px 12px;border-bottom:1px solid var(--border-light);font-size:13px;">${i+1}. <strong>${name||'?'}</strong> <code>${num||'?'}</code></div>`;
      }).join('')}
    </div>`;
}

async function importBulk() {
  const raw = document.getElementById('bulk-data').value.trim();
  const classroomId = document.getElementById('bulk-classroom').value;
  if (!raw || !classroomId) { showToast('Select classroom and add data', 'warning'); return; }
  const students = raw.split('\n').filter(l=>l.trim()).map(l => {
    const [name, student_number] = l.split(',').map(s=>s.trim());
    return { name, student_number, classroom_id: classroomId };
  }).filter(s=>s.name && s.student_number);

  const data = await apiPost('/students.php', { bulk: students });
  if (data.success) {
    showToast(`${data.data?.imported || students.length} students imported!`, 'success');
    closeModal('modal-bulk');
    loadStudents();
  } else showToast(data.message || 'Import failed', 'error');
}

async function deleteStudent(id, name) {
  confirmAction(`Remove student "${name}"?`, async () => {
    const data = await apiDelete('/students.php', { id });
    if (data.success) { showToast('Student removed', 'success'); loadStudents(); }
    else showToast('Failed', 'error');
  });
}

document.getElementById('search-input').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderStudents(allStudents.filter(s =>
    s.name.toLowerCase().includes(q) || s.student_number.toLowerCase().includes(q)
  ));
});

loadClassrooms().then(() => loadStudents());
</script>
</body>
</html>
