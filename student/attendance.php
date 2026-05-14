<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent(); $s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>My Attendance — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--page-bg);">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div style="padding:24px;">
  <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
    <div><h1>My Attendance Record</h1><p>Your full attendance history for the academic year</p></div>
    <button class="btn btn-primary" onclick="exportCSV()"><i class="fas fa-download"></i> Download CSV</button>
  </div>

  <!-- Summary cards -->
  <div class="stats-grid" style="margin-bottom:24px;" id="att-stats">
    <div class="stat-card"><div class="stat-info"><div class="stat-label">Present</div><div class="stat-value" id="cnt-p" style="color:var(--success);">—</div></div><div class="stat-icon green"><i class="fas fa-check-circle"></i></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">Absent</div><div class="stat-value" id="cnt-a" style="color:var(--danger);">—</div></div><div class="stat-icon red"><i class="fas fa-times-circle"></i></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">Late</div><div class="stat-value" id="cnt-l" style="color:var(--warning);">—</div></div><div class="stat-icon yellow"><i class="fas fa-clock"></i></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">Attendance Rate</div><div class="stat-value" id="cnt-rate">—</div></div><div class="stat-icon blue"><i class="fas fa-percent"></i></div></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-list"></i> Attendance History</h3>
      <div class="filters-bar">
        <select id="f-status" class="form-control" style="width:140px;" onchange="filterTable()">
          <option value="all">All statuses</option>
          <option value="present">Present</option>
          <option value="absent">Absent</option>
          <option value="late">Late</option>
          <option value="justified">Justified</option>
        </select>
        <div class="search-wrap" style="width:200px;">
          <i class="fas fa-search"></i>
          <input type="text" id="f-search" class="form-control" placeholder="Search subject…" oninput="filterTable()">
        </div>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Subject</th><th>Status</th><th>Recorded by</th></tr></thead>
        <tbody id="att-tbody"><tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
      </table>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let allRecords = [];
async function load() {
  const d = await fetch('/edumanage/api/v1/student-portal/attendance.php').then(r=>r.json());
  if (!d.success) return;
  const s = d.data.summary;
  document.getElementById('cnt-p').textContent  = s.present  || 0;
  document.getElementById('cnt-a').textContent  = s.absent   || 0;
  document.getElementById('cnt-l').textContent  = s.late     || 0;
  const rate = s.total > 0 ? Math.round((parseInt(s.present)+parseInt(s.late))/s.total*100) : 100;
  document.getElementById('cnt-rate').textContent = rate + '%';
  document.getElementById('cnt-rate').style.color = rate>=80?'var(--success)':rate>=60?'var(--warning)':'var(--danger)';
  allRecords = d.data.records;
  renderTable(allRecords);
}
function renderTable(rows) {
  const tbody = document.getElementById('att-tbody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state"><i class="fas fa-calendar-check"></i><h4>No records found</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r=>`
    <tr>
      <td style="white-space:nowrap;">${formatDate(r.date)}</td>
      <td><strong>${r.subject||'Session'}</strong></td>
      <td>${statusBadge(r.status)}</td>
      <td style="color:var(--text-muted);font-size:12px;">${r.delegate_name}</td>
    </tr>`).join('');
}
function filterTable() {
  const st = document.getElementById('f-status').value;
  const q  = document.getElementById('f-search').value.toLowerCase();
  renderTable(allRecords.filter(r =>
    (st==='all'||r.status===st) && (r.subject||'').toLowerCase().includes(q)
  ));
}
function exportCSV() {
  const rows = [['Date','Subject','Status','Recorded By']];
  allRecords.forEach(r => rows.push([r.date, r.subject||'Session', r.status, r.delegate_name]));
  const csv = rows.map(r=>r.join(',')).join('\n');
  const a   = document.createElement('a');
  a.href    = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download= 'my_attendance.csv';
  a.click();
}
load();
</script>
</body>
</html>
