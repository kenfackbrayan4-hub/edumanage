<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Users & Accounts';
$currentPage = '/edumanage/admin/users.php';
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
        <div><h1>Users & Accounts</h1><p>Create teacher, delegate, and director accounts with proper validation</p></div>
        <button class="btn btn-primary" onclick="openCreateModal()"><i class="fas fa-user-plus"></i> Create Account</button>
      </div>

      <div class="tabs" id="role-tabs">
        <div class="tab active" onclick="filterRole('all',this)"><i class="fas fa-users"></i> All Users</div>
        <div class="tab" onclick="filterRole('teacher',this)"><i class="fas fa-chalkboard-teacher"></i> Teachers</div>
        <div class="tab" onclick="filterRole('delegate',this)"><i class="fas fa-user-graduate"></i> Delegates</div>
        <div class="tab" onclick="filterRole('director',this)"><i class="fas fa-user-tie"></i> Directors</div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-list"></i> <span id="table-title">All Accounts</span></h3>
          <div class="search-wrap" style="width:260px;">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="search-input" placeholder="Search users...">
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Faculty</th><th>Created</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="users-table">
              <tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- CREATE USER MODAL -->
<div class="modal-overlay" id="modal-create-user">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-user-plus"></i> Create New Account</h3>
      <button class="modal-close" data-close-modal="modal-create-user">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" id="c-name" class="form-control" placeholder="e.g. Mr. Bryan Ngassa">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" id="c-email" class="form-control" placeholder="teacher@ime.cm">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password *</label>
          <input type="password" id="c-password" class="form-control" placeholder="Min. 6 characters">
        </div>
        <div class="form-group">
          <label class="form-label">Role *</label>
          <select id="c-role" class="form-control" onchange="onRoleChange()">
            <option value="">— Select Role —</option>
            <option value="teacher">Teacher</option>
            <option value="delegate">Delegate</option>
            <option value="director">Director</option>
          </select>
        </div>
      </div>

      <!-- Teacher-specific fields -->
      <div id="teacher-fields" style="display:none;">
        <div class="alert alert-info" style="margin-bottom:12px;">
          <i class="fas fa-info-circle"></i> The teacher's faculty <strong>must match an existing classroom faculty</strong>. Create classrooms with the right faculty first.
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Faculty *</label>
            <select id="c-faculty-sel" class="form-control">
              <option value="">— Select Faculty —</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone (optional)</label>
            <input type="text" id="c-phone" class="form-control" placeholder="+237 6XX XXX XXX">
          </div>
        </div>
      </div>

      <!-- Delegate-specific fields -->
      <div id="delegate-fields" style="display:none;">
        <div class="alert alert-warning" style="margin-bottom:12px;">
          <i class="fas fa-shield-alt"></i> <strong>Security:</strong> A delegate must be an existing student. Select the classroom first, then pick the student who will represent that class.
        </div>
        <div class="form-group">
          <label class="form-label">Classroom *</label>
          <select id="c-classroom" class="form-control" onchange="loadStudentsForDelegate()">
            <option value="">— Select Classroom —</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Select Student (from this classroom) *</label>
          <select id="c-student" class="form-control" onchange="fillDelegateNameFromStudent()">
            <option value="">— Select student first (choose classroom above) —</option>
          </select>
          <div class="form-hint">The student's name will be used for the account. They become the delegate of this classroom.</div>
        </div>
      </div>

      <!-- Director fields -->
      <div id="director-fields" style="display:none;">
        <div class="form-group">
          <label class="form-label">Phone (optional)</label>
          <input type="text" id="c-phone-dir" class="form-control" placeholder="+237 6XX XXX XXX">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-create-user">Cancel</button>
      <button class="btn btn-primary" onclick="createUser()"><i class="fas fa-user-plus"></i> Create Account</button>
    </div>
  </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal-overlay" id="modal-edit-user">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-edit"></i> Edit Account</h3>
      <button class="modal-close" data-close-modal="modal-edit-user">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="e-id">
      <div class="form-group"><label class="form-label">Full Name</label><input type="text" id="e-name" class="form-control"></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" id="e-email" class="form-control"></div>
      <div class="form-group"><label class="form-label">Faculty / Department</label><input type="text" id="e-faculty" class="form-control"></div>
      <div class="form-group"><label class="form-label">New Password <small style="color:var(--text-muted)">(leave blank to keep current)</small></label><input type="password" id="e-password" class="form-control" placeholder="New password…"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-edit-user">Cancel</button>
      <button class="btn btn-primary" onclick="saveEdit()"><i class="fas fa-save"></i> Save Changes</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let currentRole = 'all';
let allUsers = [];

async function openCreateModal() {
  // Reset form
  ['c-name','c-email','c-password','c-phone','c-phone-dir'].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
  document.getElementById('c-role').value = '';
  ['teacher-fields','delegate-fields','director-fields'].forEach(id => document.getElementById(id).style.display='none');
  openModal('modal-create-user');
}

async function onRoleChange() {
  const role = document.getElementById('c-role').value;
  document.getElementById('teacher-fields').style.display  = role === 'teacher'  ? '' : 'none';
  document.getElementById('delegate-fields').style.display = role === 'delegate' ? '' : 'none';
  document.getElementById('director-fields').style.display = role === 'director' ? '' : 'none';

  if (role === 'teacher') await loadFacultiesForTeacher();
  if (role === 'delegate') await loadClassroomsForDelegate();
}

async function loadFacultiesForTeacher() {
  // Load distinct faculties from classrooms
  const data = await apiFetch('/classrooms.php');
  const sel = document.getElementById('c-faculty-sel');
  sel.innerHTML = '<option value="">— Select Faculty —</option>';
  if (data.success) {
    const faculties = [...new Set(data.data.map(c => c.faculty || 'General'))].sort();
    faculties.forEach(s => sel.innerHTML += `<option value="${s}">${s}</option>`);
  }
}

async function loadClassroomsForDelegate() {
  const data = await apiFetch('/classrooms.php');
  const sel = document.getElementById('c-classroom');
  sel.innerHTML = '<option value="">— Select Classroom —</option>';
  if (data.success) {
    data.data.forEach(c => sel.innerHTML += `<option value="${c.id}">${c.name} — ${c.specialty} Y${c.level}</option>`);
  }
}

async function loadStudentsForDelegate() {
  const classroomId = document.getElementById('c-classroom').value;
  const sel = document.getElementById('c-student');
  sel.innerHTML = '<option value="">Loading students…</option>';
  if (!classroomId) { sel.innerHTML = '<option value="">— Select classroom first —</option>'; return; }

  const data = await apiFetch(`/students.php?classroom_id=${classroomId}`);
  sel.innerHTML = '<option value="">— Select a student —</option>';
  if (data.success && data.data.length) {
    data.data.forEach(s => sel.innerHTML += `<option value="${s.id}" data-name="${s.name}" data-num="${s.student_number}">${s.name} (${s.student_number})</option>`);
  } else {
    sel.innerHTML = '<option value="">— No students in this classroom yet. Add students first. —</option>';
  }
}

function fillDelegateNameFromStudent() {
  const sel = document.getElementById('c-student');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.name) {
    document.getElementById('c-name').value = opt.dataset.name;
  }
}

async function loadUsers(role = 'all') {
  const tbody = document.getElementById('users-table');
  tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
  const url = role !== 'all' ? `/users.php?role=${role}` : '/users.php';
  const data = await apiFetch(url);
  allUsers = data.data || [];
  renderUsers(allUsers);
}

function renderUsers(users) {
  const tbody = document.getElementById('users-table');
  if (!users.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-users"></i><h4>No users found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = users.map((u,i) => `
    <tr>
      <td style="color:var(--text-muted)">${i+1}</td>
      <td>
        <div style="display:flex;align-items:center;gap:10px;">
          <div style="width:34px;height:34px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0;">${u.name.charAt(0).toUpperCase()}</div>
          <div><div style="font-weight:600">${u.name}</div>${u.phone?`<div style="font-size:11px;color:var(--text-muted)">${u.phone}</div>`:''}</div>
        </div>
      </td>
      <td style="color:var(--text-secondary)">${u.email}</td>
      <td>${roleBadge(u.role)}</td>
      <td>${u.faculty||'<span style="color:var(--text-muted)">—</span>'}</td>
      <td style="color:var(--text-muted);font-size:12px;">${formatDate(u.created_at)}</td>
      <td><span class="badge ${u.is_active?'badge-success':'badge-danger'}">${u.is_active?'Active':'Inactive'}</span></td>
      <td>
        <div style="display:flex;gap:4px;">
          <button class="btn btn-sm btn-outline" onclick='editUser(${JSON.stringify(u).replace(/'/g,"&#39;")})' title="Edit"><i class="fas fa-edit"></i></button>
          <button class="btn btn-sm btn-danger" onclick="deleteUser(${u.id},'${u.name.replace(/'/g,"&#39;")}')" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
      </td>
    </tr>`).join('');
}

function filterRole(role, el) {
  currentRole = role;
  document.querySelectorAll('#role-tabs .tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  const labels = {all:'All Accounts',teacher:'Teacher Accounts',delegate:'Delegate Accounts',director:'Director Accounts'};
  document.getElementById('table-title').textContent = labels[role];
  loadUsers(role);
}

async function createUser() {
  const role = document.getElementById('c-role').value;
  const name = document.getElementById('c-name').value.trim();
  const email = document.getElementById('c-email').value.trim();
  const password = document.getElementById('c-password').value;

  if (!name || !email || !password || !role) { showToast('Fill all required fields', 'warning'); return; }
  if (password.length < 6) { showToast('Password minimum 6 characters', 'warning'); return; }

  const payload = { name, email, password, role };

  if (role === 'teacher') {
    payload.faculty = document.getElementById('c-faculty-sel').value;
    payload.phone   = document.getElementById('c-phone').value.trim();
    if (!payload.faculty) { showToast('Select a faculty for the teacher', 'warning'); return; }
  }
  if (role === 'delegate') {
    payload.classroom_id = document.getElementById('c-classroom').value;
    payload.student_id   = document.getElementById('c-student').value;
    if (!payload.classroom_id) { showToast('Select a classroom for the delegate', 'warning'); return; }
    if (!payload.student_id)   { showToast('Select which student is the delegate', 'warning'); return; }
  }
  if (role === 'director') {
    payload.phone = document.getElementById('c-phone-dir').value.trim();
  }

  const data = await apiPost('/users.php', payload);
  if (data.success) {
    showToast('Account created successfully!', 'success');
    closeModal('modal-create-user');
    loadUsers(currentRole);
  } else showToast(data.message || 'Failed', 'error');
}

function editUser(u) {
  document.getElementById('e-id').value      = u.id;
  document.getElementById('e-name').value    = u.name;
  document.getElementById('e-email').value   = u.email;
  document.getElementById('e-faculty').value = u.faculty || '';
  document.getElementById('e-password').value= '';
  openModal('modal-edit-user');
}

async function saveEdit() {
  const payload = {
    id:       document.getElementById('e-id').value,
    name:     document.getElementById('e-name').value.trim(),
    email:    document.getElementById('e-email').value.trim(),
    faculty:  document.getElementById('e-faculty').value.trim(),
    password: document.getElementById('e-password').value,
  };
  const data = await apiFetch('/users.php', {method:'PUT', body:JSON.stringify(payload)});
  if (data.success) { showToast('Account updated!','success'); closeModal('modal-edit-user'); loadUsers(currentRole); }
  else showToast(data.message||'Update failed','error');
}

async function deleteUser(id, name) {
  confirmAction(`Delete account for "${name}"? This cannot be undone.`, async () => {
    const data = await apiDelete('/users.php', { id });
    if (data.success) { showToast('Account deleted', 'success'); loadUsers(currentRole); }
    else showToast(data.message || 'Delete failed', 'error');
  });
}

document.getElementById('search-input').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderUsers(allUsers.filter(u => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q) || (u.faculty||'').toLowerCase().includes(q)));
});

loadUsers();
</script>
</body>
</html>
