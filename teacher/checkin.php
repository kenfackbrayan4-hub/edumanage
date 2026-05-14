<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'My Attendance';
$currentPage = '/edumanage/teacher/checkin.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Attendance — EduManage</title>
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
      <div class="page-header"><h1>My Attendance Record</h1><p>Your check-in/check-out history</p></div>

      <!-- Today's status banner -->
      <div id="today-banner" class="card" style="margin-bottom:24px;border-left:4px solid var(--warning);background:var(--warning-light);">
        <div class="card-body" style="padding:16px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
          <div>
            <div style="font-weight:700;color:#92400e;font-size:15px;"><i class="fas fa-clock"></i> Today's Status</div>
            <div id="banner-detail" style="font-size:13px;color:#b45309;margin-top:2px;">Checking…</div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:24px;font-weight:800;color:#92400e;" id="today-hours">—</div>
            <div style="font-size:11px;color:#b45309;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Hours today</div>
          </div>
        </div>
      </div>

      <div class="alert alert-info" style="margin-bottom:20px;">
        <i class="fas fa-info-circle"></i>
        <strong>How to check in:</strong> Go to the administration office and enter your email + password on the admin terminal to validate your presence.
      </div>

      <!-- Month filter -->
      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <div style="display:flex;align-items:center;gap:8px;">
              <label style="font-size:13px;font-weight:600;color:var(--text-secondary);">Month</label>
              <input type="month" id="f-month" class="form-control" style="width:180px;" onchange="loadRecords()">
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-list"></i> Attendance Records</h3>
          <div style="display:flex;gap:12px;align-items:center;">
            <span style="font-size:13px;color:var(--text-muted)">Total hours: <strong id="total-hours">—</strong></span>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Check-In</th><th>Check-Out</th><th>Hours</th><th>Status</th></tr></thead>
            <tbody id="records-body">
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
const now = new Date();
document.getElementById('f-month').value = now.toISOString().substring(0,7);

async function loadToday() {
  const today = now.toISOString().split('T')[0];
  const data  = await apiFetch(`/teacher-attendance.php?date=${today}`);
  const banner = document.getElementById('today-banner');
  const detail = document.getElementById('banner-detail');
  const hrs    = document.getElementById('today-hours');

  if (data.success && data.data.length) {
    const rec = data.data[0];
    banner.style.borderLeftColor = rec.check_out ? 'var(--success)' : 'var(--primary)';
    banner.style.background = rec.check_out ? 'var(--success-light)' : 'var(--primary-light)';
    detail.style.color = rec.check_out ? '#065f46' : 'var(--primary-dark)';
    detail.innerHTML = `Checked in at <strong>${rec.check_in}</strong>` + (rec.check_out ? ` · Checked out at <strong>${rec.check_out}</strong>` : ' · Still present');
    hrs.textContent = rec.hours_done > 0 ? rec.hours_done + 'h' : '—';
    hrs.style.color = rec.check_out ? '#065f46' : 'var(--primary-dark)';
  } else {
    detail.textContent = 'Not checked in today — go to admin office to validate your presence';
  }
}

async function loadRecords() {
  const month = document.getElementById('f-month').value;
  const [year, mon] = month.split('-');
  const from = `${year}-${mon}-01`;
  const lastDay = new Date(year, mon, 0).getDate();
  const to = `${year}-${mon}-${lastDay}`;

  const tbody = document.getElementById('records-body');
  tbody.innerHTML = '<tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  // Get all days in month range
  const days = [];
  let cur = new Date(from);
  while (cur <= new Date(to)) {
    days.push(cur.toISOString().split('T')[0]);
    cur.setDate(cur.getDate()+1);
  }

  // Fetch for a date range (just use from+to on API)
  const data = await apiFetch(`/teacher-attendance.php?date=${from}`);
  // For simplicity load all records by fetching each — better: use a range endpoint
  const results = [];
  for (const day of days.slice(0,31)) {
    const d = await apiFetch(`/teacher-attendance.php?date=${day}`);
    if (d.success && d.data.length) results.push(...d.data);
  }

  const totalHours = results.reduce((sum, r) => sum + parseFloat(r.hours_done||0), 0);
  document.getElementById('total-hours').textContent = totalHours.toFixed(1) + 'h';

  if (!results.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-calendar"></i><h4>No records this month</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = results.map(r => `
    <tr>
      <td>${formatDate(r.date)}</td>
      <td>${r.check_in ? `<span class="badge badge-success">${r.check_in}</span>` : '—'}</td>
      <td>${r.check_out ? `<span class="badge badge-info">${r.check_out}</span>` : r.check_in ? '<span class="badge badge-warning">Still in</span>' : '—'}</td>
      <td><strong>${r.hours_done > 0 ? r.hours_done+'h' : '—'}</strong></td>
      <td>${r.check_out ? '<span class="badge badge-success">Complete</span>' : r.check_in ? '<span class="badge badge-warning">Present</span>' : '<span class="badge badge-danger">Absent</span>'}</td>
    </tr>`).join('');
}

loadToday();
loadRecords();
</script>
</body>
</html>
