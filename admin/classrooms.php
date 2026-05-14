<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Classrooms';
$currentPage = '/edumanage/admin/classrooms.php';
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
          <h1>Classrooms</h1>
          <p>Manage specialties, levels and assign class delegates. One classroom can hold multiple specialties sharing a common course.</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('modal-add-class')">
          <i class="fas fa-plus"></i> Add Classroom
        </button>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-school"></i> All Classrooms</h3>
          <div class="search-wrap" style="width:240px;">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="search-input" placeholder="Search…">
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>#</th><th>Name</th><th>Faculty</th><th>Specialty</th><th>Level</th><th>Academic Year</th><th>Delegate</th><th>Students</th><th>Actions</th></tr>
            </thead>
            <tbody id="classrooms-table">
            <tr><td colspan="9"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- ADD CLASSROOM MODAL -->
<div class="modal-overlay" id="modal-add-class">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-school"></i> Add Classroom</h3>
      <button class="modal-close" data-close-modal="modal-add-class">&times;</button>
    </div>
    <div class="modal-body">
      <div class="alert alert-info"><i class="fas fa-info-circle"></i> <strong>Note:</strong> A classroom can host multiple specialties sharing a common course (e.g. Software Engineering + Marketing sharing a Law class). Enter the primary specialty here; teachers can be assigned to any combination via the Timetable.</div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Classroom Name *</label>
          <input type="text" id="c-name" class="form-control" placeholder="e.g. L1-INFO-A or SALLE-101">
        </div>
        <div class="form-group">
          <label class="form-label">Faculty *</label>
          <input type="text" id="c-faculty" class="form-control" placeholder="e.g. Faculty of Technology" value="General">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Primary Specialty *</label>
          <input type="text" id="c-specialty" class="form-control" placeholder="e.g. Software Engineering">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Level (Year) *</label>
          <select id="c-level" class="form-control">
            <option value="1">Year 1</option><option value="2">Year 2</option>
            <option value="3">Year 3</option><option value="4">Year 4</option><option value="5">Year 5</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Academic Year</label>
          <input type="text" id="c-year" class="form-control" placeholder="e.g. 2024-2025" value="2024-2025">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Assign Delegate <small style="color:var(--text-muted)">(optional – must be a student of this class)</small></label>
        <select id="c-delegate" class="form-control">
          <option value="">— No Delegate Yet —</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-add-class">Cancel</button>
      <button class="btn btn-primary" onclick="addClass()"><i class="fas fa-plus"></i> Add Classroom</button>
    </div>
  </div>
</div>

<!-- EDIT CLASSROOM MODAL -->
<div class="modal-overlay" id="modal-edit-class">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-edit"></i> Edit Classroom</h3>
      <button class="modal-close" data-close-modal="modal-edit-class">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="e-id">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Classroom Name *</label>
          <input type="text" id="e-name" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Faculty *</label>
          <input type="text" id="e-faculty" class="form-control">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Primary Specialty *</label>
          <input type="text" id="e-specialty" class="form-control">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Level (Year)</label>
          <select id="e-level" class="form-control">
            <option value="1">Year 1</option><option value="2">Year 2</option>
            <option value="3">Year 3</option><option value="4">Year 4</option><option value="5">Year 5</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Academic Year</label>
          <input type="text" id="e-year" class="form-control">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Assign Delegate <small style="color:var(--text-muted)">(select from students in this class)</small></label>
        <select id="e-delegate" class="form-control" onchange="loadDelegateStudents()">
          <option value="">— No Delegate —</option>
        </select>
        <div class="form-hint">Only students enrolled in this classroom appear in the list above.</div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-edit-class">Cancel</button>
      <button class="btn btn-primary" onclick="saveEdit()"><i class="fas fa-save"></i> Save Changes</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let allClassrooms = [];

async function loadDelegatesForSelect(selId) {
  const data = await apiFetch('/users.php?role=delegate');
  const sel = document.getElementById(selId);
  const current = sel.value;
  sel.innerHTML = '<option value="">— No Delegate —</option>';
  if (data.success) {
    data.data.forEach(d => {
      sel.innerHTML += `<option value="${d.id}">${d.name}</option>`;
    });
  }
  if (current) sel.value = current;
}

async function loadStudentsAsDelegate(classroomId, selId) {
  // Load students of this classroom to pick as delegate
  const data = await apiFetch(`/students.php?classroom_id=${classroomId}`);
  const sel = document.getElementById(selId);
  const current = sel.value;
  sel.innerHTML = '<option value="">— No Delegate —</option>';
  if (data.success && data.data.length) {
    // Also load existing delegate accounts
    const accounts = await apiFetch('/users.php?role=delegate');
    const accountMap = {};
    (accounts.data || []).forEach(a => { accountMap[a.name.toLowerCase()] = a.id; });

    data.data.forEach(s => {
      // Check if this student has a delegate account
      const accountId = accountMap[s.name.toLowerCase()];
      sel.innerHTML += `<option value="${accountId || ''}" data-student="${s.id}">${s.name} (${s.student_number})${accountId ? '' : ' — no account yet'}</option>`;
    });
    // Also keep all actual delegate accounts
    (accounts.data || []).forEach(a => {
      if (!data.data.find(s => s.name.toLowerCase() === a.name.toLowerCase())) {
        sel.innerHTML += `<option value="${a.id}">${a.name} (delegate)</option>`;
      }
    });
  } else {
    sel.innerHTML = '<option value="">— No students in this class yet —</option>';
  }
  if (current) sel.value = current;
}

async function loadClassrooms() {
  const data = await apiFetch('/classrooms.php');
  allClassrooms = data.data || [];
  renderTable(allClassrooms);
}

function renderTable(rows) {
  const tbody = document.getElementById('classrooms-table');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state"><i class="fas fa-school"></i><h4>No classrooms yet</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map((c, i) => `
    <tr>
      <td style="color:var(--text-muted)">${i+1}</td>
      <td><strong>${c.name}</strong></td>
      <td><span class="badge badge-info">${c.faculty || 'General'}</span></td>
      <td><span class="badge badge-primary">${c.specialty}</span></td>
      <td><span class="badge badge-gray">Year ${c.level}</span></td>
      <td>${c.academic_year || '—'}</td>
      <td>${c.delegate_name
            ? `<span class="badge role-delegate"><i class="fas fa-user"></i> ${c.delegate_name}</span>`
            : '<span class="badge badge-warning"><i class="fas fa-exclamation-circle"></i> No Delegate</span>'}</td>
      <td><span class="badge badge-info">${c.student_count || 0} students</span></td>
      <td>
        <div style="display:flex;gap:4px;">
          <button class="btn btn-sm btn-outline" onclick='openEdit(${JSON.stringify(c).replace(/'/g,"&#39;")})' title="Edit Classroom">
            <i class="fas fa-edit"></i>
          </button>
          <button class="btn btn-sm btn-danger" onclick="deleteClass(${c.id},'${c.name.replace(/'/g,"&#39;")}')" title="Delete">
            <i class="fas fa-trash"></i>
          </button>
        </div>
      </td>
    </tr>`).join('');
}

async function addClass() {
  const payload = {
    name:          document.getElementById('c-name').value.trim(),
    faculty:       document.getElementById('c-faculty').value.trim() || 'General',
    specialty:     document.getElementById('c-specialty').value.trim(),
    level:         document.getElementById('c-level').value,
    academic_year: document.getElementById('c-year').value.trim(),
    delegate_id:   document.getElementById('c-delegate').value || null,
  };
  if (!payload.name || !payload.specialty) { showToast('Name and specialty required', 'warning'); return; }
  const data = await apiPost('/classrooms.php', payload);
  if (data.success) {
    showToast('Classroom added!', 'success');
    closeModal('modal-add-class');
    loadClassrooms();
  } else showToast(data.message || 'Failed', 'error');
}

async function openEdit(c) {
  document.getElementById('e-id').value       = c.id;
  document.getElementById('e-name').value     = c.name;
  document.getElementById('e-faculty').value  = c.faculty || 'General';
  document.getElementById('e-specialty').value= c.specialty;
  document.getElementById('e-level').value    = c.level;
  document.getElementById('e-year').value     = c.academic_year || '';

  // Load students of this classroom as delegate options
  await loadStudentsAsDelegate(c.id, 'e-delegate');
  // Set current delegate
  if (c.delegate_id) {
    const sel = document.getElementById('e-delegate');
    // Try to match by value
    for (let opt of sel.options) {
      if (opt.value == c.delegate_id) { sel.value = c.delegate_id; break; }
    }
  }
  openModal('modal-edit-class');
}

async function saveEdit() {
  const payload = {
    id:            document.getElementById('e-id').value,
    name:          document.getElementById('e-name').value.trim(),
    faculty:       document.getElementById('e-faculty').value.trim() || 'General',
    specialty:     document.getElementById('e-specialty').value.trim(),
    level:         document.getElementById('e-level').value,
    academic_year: document.getElementById('e-year').value.trim(),
    delegate_id:   document.getElementById('e-delegate').value || null,
  };
  if (!payload.name || !payload.specialty) { showToast('Name and specialty required', 'warning'); return; }
  const data = await apiFetch('/classrooms.php', { method:'PUT', body: JSON.stringify(payload) });
  if (data.success) {
    showToast('Classroom updated!', 'success');
    closeModal('modal-edit-class');
    loadClassrooms();
  } else showToast(data.message || 'Failed', 'error');
}

async function deleteClass(id, name) {
  confirmAction(`Delete classroom "${name}"? All related data will be removed.`, async () => {
    const data = await apiDelete('/classrooms.php', { id });
    if (data.success) { showToast('Classroom deleted', 'success'); loadClassrooms(); }
    else showToast(data.message || 'Failed', 'error');
  });
}

document.getElementById('search-input').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderTable(allClassrooms.filter(c =>
    c.name.toLowerCase().includes(q) || (c.faculty || '').toLowerCase().includes(q) || c.specialty.toLowerCase().includes(q)
  ));
});

// Load delegates for add modal
loadDelegatesForSelect('c-delegate');
loadClassrooms();
</script>
</body>
</html>
