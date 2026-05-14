<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('director');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Student Status';
$currentPage = '/edumanage/director/students.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Status - EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">
      <div class="page-header"><h1>Student Status</h1><p>Fees, attendance, marks, and classroom information for every student.</p></div>

      <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Students</div><div class="stat-value" id="st-total">0</div></div><div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Unpaid</div><div class="stat-value" id="st-unpaid">0</div></div><div class="stat-icon red"><i class="fas fa-money-bill-wave"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Total Absences</div><div class="stat-value" id="st-abs">0</div></div><div class="stat-icon yellow"><i class="fas fa-user-slash"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Classrooms</div><div class="stat-value" id="st-classes">0</div></div><div class="stat-icon green"><i class="fas fa-school"></i></div></div>
      </div>

      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <input type="text" id="q" class="form-control" placeholder="Search student, faculty, class..." style="max-width:320px;">
            <select id="fee" class="form-control" style="max-width:180px;">
              <option value="">All fee statuses</option>
              <option value="paid">Paid</option><option value="partial">Partial</option><option value="unpaid">Unpaid</option>
            </select>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3><i class="fas fa-users"></i> Students</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Student</th><th>Faculty</th><th>Class</th><th>Fees</th><th>Absences</th><th>Late</th><th>Average</th><th>Contact</th></tr></thead>
            <tbody id="tbody"><tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let rows = [];
function feeBadge(s) {
  const map = {paid:'badge-success', partial:'badge-warning', unpaid:'badge-danger'};
  return `<span class="badge ${map[s] || 'badge-gray'}">${s || 'unpaid'}</span>`;
}
function render() {
  const q = document.getElementById('q').value.toLowerCase();
  const fee = document.getElementById('fee').value;
  const filtered = rows.filter(r => {
    const text = `${r.student_name} ${r.student_number} ${r.faculty} ${r.classroom_name} ${r.specialty}`.toLowerCase();
    return (!q || text.includes(q)) && (!fee || r.fee_status === fee);
  });
  document.getElementById('st-total').textContent = filtered.length;
  document.getElementById('st-unpaid').textContent = filtered.filter(r => r.fee_status !== 'paid').length;
  document.getElementById('st-abs').textContent = filtered.reduce((a,r)=>a+(parseInt(r.absences)||0),0);
  document.getElementById('st-classes').textContent = new Set(filtered.map(r=>r.classroom_id)).size;
  const tbody = document.getElementById('tbody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-user-graduate"></i><h4>No students found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = filtered.map(r => `
    <tr>
      <td><strong>${r.student_name}</strong><br><small>${r.student_number}</small></td>
      <td><span class="badge badge-info">${r.faculty || 'General'}</span></td>
      <td>${r.classroom_name}<br><small>${r.specialty} - Year ${r.level}</small></td>
      <td>${feeBadge(r.fee_status)}<br><small>${Number(r.amount_paid||0).toLocaleString()} / ${Number(r.amount_due||0).toLocaleString()}</small></td>
      <td><span class="badge ${(parseInt(r.absences)||0)>3?'badge-danger':'badge-gray'}">${r.absences || 0}</span></td>
      <td>${r.late_count || 0}</td>
      <td>${r.average_mark ? r.average_mark + '/20' : '-'}</td>
      <td><small>${r.email || '-'}<br>${r.phone || ''}</small></td>
    </tr>`).join('');
}
async function load() {
  const data = await apiFetch('/director/student-status.php');
  rows = data.data || [];
  render();
}
document.getElementById('q').addEventListener('input', render);
document.getElementById('fee').addEventListener('change', render);
load();
</script>
</body>
</html>
