<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'My Timetable';
$currentPage = '/edumanage/teacher/timetable.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Timetable — EduManage</title>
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
      <div class="page-header"><h1>My Teaching Timetable</h1><p>Your personalized schedule set by the administration</p></div>
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-calendar-week"></i> Weekly Schedule</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Day</th><th>Time</th><th>Subject / Course</th><th>Classroom</th><th>Specialty</th><th>Level</th><th>Hrs/Week</th></tr></thead>
            <tbody id="tt-body">
              <tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>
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
  const tbody = document.getElementById('tt-body');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-calendar-times"></i><h4>No classes assigned yet</h4><p>Contact admin to set up your timetable</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(t => `
    <tr style="${t.day_of_week===today?'background:var(--primary-light);':''}">
      <td><span class="badge ${t.day_of_week===today?'badge-primary':'badge-gray'}">${days[t.day_of_week]||t.day_of_week}${t.day_of_week===today?' ★':''}</span></td>
      <td style="font-weight:700;color:var(--primary)">${t.start_time.substring(0,5)} – ${t.end_time.substring(0,5)}</td>
      <td><strong>${t.subject}</strong></td>
      <td><span class="badge badge-primary">${t.classroom_name}</span></td>
      <td>${t.specialty}</td>
      <td>Year ${t.level}</td>
      <td>${t.hours_per_week}h <small style="color:var(--text-muted)">(${t.total_hours_semester}h sem)</small></td>
    </tr>`).join('');
}
load();
</script>
</body>
</html>
