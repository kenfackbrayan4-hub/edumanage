<?php
// includes/layout.php — Shared layout helpers

function getNavItems($role) {
    $nav = [];
    if ($role === 'admin') {
        $nav = [
            ['group' => 'Overview'],
            ['icon' => 'fa-tachometer-alt', 'label' => 'Dashboard',           'href' => '/edumanage/admin/dashboard.php'],
            ['group' => 'Management'],
            ['icon' => 'fa-users',           'label' => 'Users & Accounts',   'href' => '/edumanage/admin/users.php'],
            ['icon' => 'fa-school',          'label' => 'Classrooms',         'href' => '/edumanage/admin/classrooms.php'],
            ['icon' => 'fa-user-graduate',   'label' => 'Students',           'href' => '/edumanage/admin/students.php'],
            ['icon' => 'fa-calendar-alt',    'label' => 'Timetables',         'href' => '/edumanage/admin/timetable.php'],
            ['group' => 'Attendance'],
            ['icon' => 'fa-user-check',      'label' => 'Teacher Check-In',   'href' => '/edumanage/admin/teacher-attendance.php'],
            ['icon' => 'fa-list-check',      'label' => 'Student Absences',   'href' => '/edumanage/admin/student-attendance.php'],
            ['group' => 'Communication'],
            ['icon' => 'fa-comments',        'label' => 'Messages',           'href' => '/edumanage/admin/messages.php'],
            ['icon' => 'fa-envelope',        'label' => 'Requests',           'href' => '/edumanage/admin/requests.php'],
            ['icon' => 'fa-bell',            'label' => 'Notifications',      'href' => '/edumanage/admin/notifications.php'],
            ['group' => 'Reports'],
            ['icon' => 'fa-chart-bar',       'label' => 'Reports',            'href' => '/edumanage/admin/reports.php'],
            ['icon' => 'fa-history',           'label' => "Yesterday's Report", 'href' => '/edumanage/admin/yesterday.php'],
            ['group' => 'Finance & Settings'],
            ['icon' => 'fa-money-bill-wave',   'label' => 'Fee Management',     'href' => '/edumanage/admin/fees.php'],
            ['icon' => 'fa-calendar-alt',      'label' => 'Academic Calendar',  'href' => '/edumanage/admin/calendar.php'],
            ['icon' => 'fa-database',          'label' => 'Database Backup',    'href' => '/edumanage/admin/backup.php'],
        ];
    } elseif ($role === 'director') {
        $nav = [
            ['group' => 'Overview'],
            ['icon' => 'fa-tachometer-alt',  'label' => 'Dashboard',          'href' => '/edumanage/director/dashboard.php'],
            ['group' => 'Statistics'],
            ['icon' => 'fa-list-check',      'label' => 'Daily Attendance',   'href' => '/edumanage/director/attendance.php'],
            ['icon' => 'fa-chalkboard-teacher','label'=>'Teacher Statistics', 'href' => '/edumanage/director/teachers.php'],
            ['icon' => 'fa-user-graduate',   'label' => 'Student Status',     'href' => '/edumanage/director/students.php'],
            ['icon' => 'fa-chart-pie',       'label' => 'Reports',            'href' => '/edumanage/director/reports.php'],
            ['group' => 'Communication'],
            ['icon' => 'fa-comments',        'label' => 'Messages',           'href' => '/edumanage/director/messages.php'],
            ['icon' => 'fa-envelope',        'label' => 'Requests',           'href' => '/edumanage/director/requests.php'],
            ['icon' => 'fa-bell',            'label' => 'Notifications',      'href' => '/edumanage/director/notifications.php'],
            ['group' => 'Tools'],
            ['icon' => 'fa-calendar-alt',      'label' => 'Academic Calendar',  'href' => '/edumanage/admin/calendar.php'],
        ];
    } elseif ($role === 'teacher') {
        $nav = [
            ['group' => 'Overview'],
            ['icon' => 'fa-tachometer-alt',  'label' => 'Dashboard',          'href' => '/edumanage/teacher/dashboard.php'],
            ['group' => 'My Classes'],
            ['icon' => 'fa-calendar-alt',    'label' => 'My Timetable',       'href' => '/edumanage/teacher/timetable.php'],
            ['icon' => 'fa-user-graduate',   'label' => 'My Students',        'href' => '/edumanage/teacher/students.php'],
            ['icon' => 'fa-star',            'label' => 'Marks & Grades',     'href' => '/edumanage/teacher/marks.php'],
            ['group' => 'Attendance'],
            ['icon' => 'fa-user-check',      'label' => 'My Check-In',        'href' => '/edumanage/teacher/checkin.php'],
            ['group' => 'Communication'],
            ['icon' => 'fa-comments',        'label' => 'Messages',           'href' => '/edumanage/teacher/messages.php'],
            ['icon' => 'fa-envelope',        'label' => 'Reports to Admin',   'href' => '/edumanage/teacher/requests.php'],
            ['icon' => 'fa-bell',            'label' => 'Notifications',      'href' => '/edumanage/teacher/notifications.php'],
        ];
    } elseif ($role === 'delegate') {
        $nav = [
            ['group' => 'Overview'],
            ['icon' => 'fa-tachometer-alt',  'label' => 'Dashboard',          'href' => '/edumanage/delegate/dashboard.php'],
            ['group' => 'My Class'],
            ['icon' => 'fa-list-check',      'label' => 'Mark Attendance',    'href' => '/edumanage/delegate/attendance.php'],
            ['icon' => 'fa-book',            'label' => 'Logbook',            'href' => '/edumanage/delegate/logbook.php'],
            ['icon' => 'fa-calendar-alt',    'label' => 'Timetable',          'href' => '/edumanage/delegate/timetable.php'],
            ['group' => 'Communication'],
            ['icon' => 'fa-comments',        'label' => 'Messages',           'href' => '/edumanage/delegate/messages.php'],
            ['icon' => 'fa-envelope',        'label' => 'Requests',           'href' => '/edumanage/delegate/requests.php'],
            ['icon' => 'fa-bell',            'label' => 'Notifications',      'href' => '/edumanage/delegate/notifications.php'],
        ];
    }
    return $nav;
}

function renderSidebar($role, $name, $currentPage = '') {
    $nav = getNavItems($role);
    $initial = strtoupper(substr($name, 0, 1));
    $roleLabels = ['admin'=>'Administrator','director'=>'Director','teacher'=>'Teacher','delegate'=>'Delegate'];
    $roleLabel = $roleLabels[$role] ?? $role;
    ob_start();
?>
<div class="sidebar-overlay"></div>
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-logo">
      <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
      <div class="logo-text">
        <span class="logo-name">EduManage</span>
        <span class="logo-sub">IME University</span>
      </div>
    </div>
  </div>
  <div class="sidebar-user">
    <div class="avatar"><?= $initial ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($name) ?></div>
      <div class="user-role"><?= $roleLabel ?></div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($nav as $item): ?>
      <?php if (isset($item['group'])): ?>
        <div class="nav-group-label"><?= $item['group'] ?></div>
      <?php else: ?>
        <?php $active = ($currentPage === $item['href']) ? 'active' : ''; ?>
        <a class="nav-item <?= $active ?>" href="<?= $item['href'] ?>">
          <span class="nav-icon"><i class="fas <?= $item['icon'] ?>"></i></span>
          <?= $item['label'] ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a class="nav-item" href="/edumanage/profile.php">
      <span class="nav-icon"><i class="fas fa-user-cog"></i></span>
      Profile
    </a>
    <a class="nav-item" href="#" onclick="logout(); return false;">
      <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
      Logout
    </a>
  </div>
</aside>
<?php
    return ob_get_clean();
}

function renderTopbar($title, $role) {
    ob_start();
?>
<header class="topbar">
  <button class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
  </button>
  <div class="topbar-title"><?= htmlspecialchars($title) ?></div>
  <div class="topbar-actions">
    <button class="theme-toggle" id="theme-toggle-btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode"><i class="fas fa-moon"></i></button>
    <div style="position:relative;">
      <button class="topbar-btn" onclick="toggleNotifPanel()" id="notif-btn">
        <i class="fas fa-bell"></i>
        <span class="notif-badge" id="notif-badge" style="display:none">0</span>
      </button>
      <div class="notif-panel" id="notif-panel" style="display:none;">
        <div style="padding:12px 16px; font-weight:700; font-size:14px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
          Notifications
          <button onclick="markAllRead()" style="font-size:12px; color:var(--primary); background:none; border:none; cursor:pointer; font-weight:600;">Mark all read</button>
        </div>
        <div id="notif-list">
          <div class="loading-state"><div class="spinner spinner-sm"></div></div>
        </div>
      </div>
    </div>
    <div class="topbar-user" onclick="window.location='/edumanage/profile.php'">
      <div class="t-avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?></div>
      <span class="t-name"><?= htmlspecialchars(explode(' ', $_SESSION['name'] ?? 'User')[0]) ?></span>
      <i class="fas fa-chevron-down" style="font-size:10px; color:var(--text-muted);"></i>
    </div>
  </div>
</header>
<script>
function toggleNotifPanel() {
  const panel = document.getElementById('notif-panel');
  const showing = panel.style.display !== 'none';
  panel.style.display = showing ? 'none' : 'block';
  if (!showing) loadNotifPanel();
}
async function loadNotifPanel() {
  const list = document.getElementById('notif-list');
  const data = await apiFetch('/notifications/mine.php?limit=10');
  if (!data.success || !data.data?.length) {
    list.innerHTML = '<div class="empty-state" style="padding:24px;"><i class="fas fa-bell"></i><p>No notifications</p></div>';
    return;
  }
  list.innerHTML = data.data.map(n => `
    <div class="notif-item ${n.is_read ? '' : 'unread'}" onclick="markNotifRead(${n.id}, this)">
      <div class="notif-icon ${n.type}"><i class="fas fa-info-circle"></i></div>
      <div>
        <div style="font-size:13px; font-weight:500; line-height:1.4;">${n.message}</div>
        <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">${timeSince(n.sent_at)}</div>
      </div>
    </div>`).join('');
}
async function markNotifRead(id, el) {
  el.classList.remove('unread');
  await apiFetch('/notifications/read.php', { method:'POST', body: JSON.stringify({id}) });
  updateNotifBadge();
}
async function markAllRead() {
  await apiFetch('/notifications/read-all.php', {method:'POST'});
  document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
  updateNotifBadge();
}
document.addEventListener('click', e => {
  if (!e.target.closest('#notif-btn') && !e.target.closest('#notif-panel')) {
    document.getElementById('notif-panel').style.display = 'none';
  }
});
</script>
<script>
// Apply theme immediately on every page
(function(){
  var t = localStorage.getItem('edumanage_theme') || 'light';
  document.documentElement.setAttribute('data-theme', t);
  var b = document.getElementById('theme-toggle-btn');
  if (b) b.innerHTML = t === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
})();
</script>
<script>
// Apply saved theme immediately (runs after every page load)
(function(){
  var t=localStorage.getItem('edumanage_theme')||'light';
  document.documentElement.setAttribute('data-theme',t);
  var b=document.getElementById('theme-toggle-btn');
  if(b){b.innerHTML=t==='dark'?'<i class="fas fa-sun"></i>':'<i class="fas fa-moon"></i>';}
})();
</script>
<?php
    return ob_get_clean();
}
