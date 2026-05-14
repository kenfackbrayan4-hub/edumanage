<?php
if (!isset($s)) { require_once __DIR__ . '/../../includes/student_guard.php'; requireStudent(); $s = currentStudent(); }
$page = basename($_SERVER['PHP_SELF']);
?>
<header style="background:var(--card-bg);border-bottom:1px solid var(--border);padding:0 24px;height:64px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;gap:12px;">
  <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
    <div style="width:36px;height:36px;border-radius:8px;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-size:16px;"><i class="fas fa-user-graduate"></i></div>
    <div>
      <div style="font-weight:800;font-size:15px;color:var(--text-primary);">Student Portal</div>
      <div style="font-size:10px;color:var(--text-muted);">IME University</div>
    </div>
  </div>
  <nav style="display:flex;gap:2px;flex-wrap:wrap;">
    <?php
    $links = [
      ['dashboard.php','fa-home','Home'],
      ['attendance.php','fa-list-check','Attendance'],
      ['marks.php','fa-star','Marks'],
      ['fees.php','fa-money-bill-wave','Fees'],
      ['messages.php','fa-comments','Messages'],
      ['notifications.php','fa-bell','Alerts'],
      ['profile.php','fa-user-cog','Profile'],
    ];
    foreach ($links as $l):
      $active = ($page===$l[0]) ? 'background:var(--primary-light);color:var(--primary);' : '';
    ?>
    <a href="/edumanage/student/<?= $l[0] ?>" style="padding:7px 12px;border-radius:8px;font-size:13px;font-weight:600;color:var(--text-secondary);text-decoration:none;display:flex;align-items:center;gap:5px;transition:all .15s;<?= $active ?>">
      <i class="fas <?= $l[1] ?>"></i>
      <span style="<?= '' ?>"><?= $l[2] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>
  <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
    <button onclick="toggleTheme()" id="theme-toggle-btn" class="theme-toggle"><i class="fas fa-moon"></i></button>
    <div style="display:flex;align-items:center;gap:8px;padding:5px 10px;border:1px solid var(--border);border-radius:8px;">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;"><?= strtoupper(substr($s['name'],0,1)) ?></div>
      <div style="line-height:1.2;">
        <div style="font-size:12px;font-weight:700;color:var(--text-primary);"><?= htmlspecialchars(explode(' ',$s['name'])[0]) ?></div>
        <div style="font-size:10px;color:var(--text-muted);"><?= htmlspecialchars($s['student_number']) ?></div>
      </div>
    </div>
    <a href="/edumanage/api/v1/auth/student-logout.php" class="btn btn-outline btn-sm" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
  </div>
</header>
