<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('delegate');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Class Timetable';
$currentPage = '/edumanage/delegate/timetable.php';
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
      <div class="page-header"><h1>Class Timetable</h1><p>Your class schedule set by the administration</p></div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-calendar-week"></i> Weekly Schedule</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Hours/Week</th></tr></thead>
            <tbody id="timetable-body">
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
const days = {monday:'Monday',tuesday:'Tuesday',wednesday:'Wednesday',thursday:'Thursday',friday:'Friday',saturday:'Saturday'};
const today = new Date().toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();
async function load() {
  const data = await apiFetch('/timetable.php');
  const tbody = document.getElementById('timetable-body');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No timetable set yet</h4><p>Contact admin to set up your class schedule</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(t => `
    <tr style="${t.day_of_week===today?'background:var(--primary-light);':''}">
      <td><span class="badge ${t.day_of_week===today?'badge-primary':'badge-gray'}">${days[t.day_of_week]||t.day_of_week}${t.day_of_week===today?' ⬅ Today':''}</span></td>
      <td style="font-weight:600">${t.start_time.substring(0,5)} – ${t.end_time.substring(0,5)}</td>
      <td><strong>${t.subject}</strong></td>
      <td>${t.teacher_name}</td>
      <td>${t.hours_per_week}h/week <small style="color:var(--text-muted)">(${t.total_hours_semester}h total)</small></td>
    </tr>`).join('');
}
load();
</script>
</body>
</html>
