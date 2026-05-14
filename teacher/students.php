<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'My Students';
$currentPage = '/edumanage/teacher/students.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Students — EduManage</title>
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
      <div class="page-header"><h1>My Students</h1><p>Students enrolled in your classes</p></div>
      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <select id="f-classroom" class="form-control" style="max-width:280px;" onchange="loadStudents()">
              <option value="">All My Classrooms</option>
            </select>
            <div class="search-wrap" style="flex:1;max-width:280px;">
              <i class="fas fa-search"></i>
              <input type="text" id="search" class="form-control" placeholder="Search students…">
            </div>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-users"></i> Students <span id="count" class="badge badge-primary" style="margin-left:4px;"></span></h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Number</th><th>Classroom</th><th>Specialty</th></tr></thead>
            <tbody id="students-body">
              <tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let all = [];
async function initFilters() {
  const tt = await apiFetch('/timetable.php');
  if (!tt.success) return;
  const clsMap = {};
  tt.data.forEach(t => { clsMap[t.classroom_id] = `${t.classroom_name} — ${t.specialty} Y${t.level}`; });
  const sel = document.getElementById('f-classroom');
  Object.entries(clsMap).forEach(([id,name]) => sel.innerHTML += `<option value="${id}">${name}</option>`);
  const urlCls = new URLSearchParams(window.location.search).get('classroom');
  if (urlCls) { sel.value = urlCls; }
  loadStudents();
}
async function loadStudents() {
  const clsId = document.getElementById('f-classroom').value;
  const url = clsId ? `/students.php?classroom_id=${clsId}` : '/students.php';
  const data = await apiFetch(url);
  all = data.data || [];
  document.getElementById('count').textContent = all.length;
  render(all);
}
function render(students) {
  const tbody = document.getElementById('students-body');
  if (!students.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-users"></i><h4>No students found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = students.map((s,i) => `
    <tr>
      <td style="color:var(--text-muted)">${i+1}</td>
      <td><strong>${s.name}</strong></td>
      <td><code style="background:var(--border-light);padding:2px 6px;border-radius:4px;font-size:12px;">${s.student_number}</code></td>
      <td><span class="badge badge-primary">${s.classroom_name||'—'}</span></td>
      <td>${s.specialty||'—'} Y${s.level||''}</td>
    </tr>`).join('');
}
document.getElementById('search').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  render(all.filter(s => s.name.toLowerCase().includes(q) || s.student_number.toLowerCase().includes(q)));
});
initFilters();
</script>
</body>
</html>
