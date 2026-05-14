<?php
require_once __DIR__ . '/includes/auth_guard.php';
requireLogin();
require_once __DIR__ . '/includes/layout.php';
$user = currentUser();
$pageTitle = 'My Profile';
$currentPage = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile — EduManage</title>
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
      <div class="page-header"><h1>My Profile</h1></div>
      <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">
        <!-- Avatar card -->
        <div class="card">
          <div class="card-body" style="text-align:center;padding:32px 20px;">
            <div id="avatar-circle" style="width:80px;height:80px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:28px;margin:0 auto 16px;"><?= strtoupper(substr($user['name'],0,1)) ?></div>
            <h2 id="display-name" style="font-size:18px;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($user['name']) ?></h2>
            <?php $roleLabels=['admin'=>'<span class="badge role-admin">Admin</span>','director'=>'<span class="badge role-director">Director</span>','teacher'=>'<span class="badge role-teacher">Teacher</span>','delegate'=>'<span class="badge role-delegate">Delegate</span>']; ?>
            <?= $roleLabels[$user['role']] ?? '' ?>
            <div id="display-faculty" style="margin-top:10px;font-size:13px;color:var(--text-muted);"><?= htmlspecialchars($user['faculty']) ?></div>
            <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
              <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Email</div>
              <div id="display-email" style="font-size:13px;font-weight:600;"><?= htmlspecialchars($user['email']) ?></div>
            </div>
          </div>
        </div>

        <!-- Edit form -->
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-user-edit"></i> Edit Profile</h3></div>
          <div class="card-body">
            <div id="profile-alert" style="display:none;" class="alert"></div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" id="p-name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" id="p-email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Faculty / Department</label>
              <input type="text" id="p-faculty" class="form-control" value="<?= htmlspecialchars($user['faculty']) ?>">
            </div>
            <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
            <h4 style="font-size:14px;font-weight:700;color:var(--text-secondary);margin-bottom:16px;">Change Password</h4>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" id="p-pwd" class="form-control" placeholder="Leave blank to keep current">
              </div>
              <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" id="p-pwd2" class="form-control" placeholder="Repeat new password">
              </div>
            </div>
            <button class="btn btn-primary" onclick="saveProfile()"><i class="fas fa-save"></i> Save Changes</button>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function saveProfile() {
  const name    = document.getElementById('p-name').value.trim();
  const email   = document.getElementById('p-email').value.trim();
  const faculty = document.getElementById('p-faculty').value.trim();
  const pwd     = document.getElementById('p-pwd').value;
  const pwd2    = document.getElementById('p-pwd2').value;

  if (pwd && pwd !== pwd2) { showToast('Passwords do not match', 'error'); return; }
  if (pwd && pwd.length < 6) { showToast('Password must be at least 6 characters', 'warning'); return; }

  const data = await apiFetch('/users.php', {
    method: 'PUT',
    body: JSON.stringify({ id: <?= $user['id'] ?>, name, email, faculty, password: pwd })
  });

  if (data.success) {
    // Refresh the session on the server side so sidebar/topbar update immediately
    await apiFetch('/auth/me.php');

    // Update the visible elements on THIS page without a reload
    document.getElementById('display-name').textContent    = name;
    document.getElementById('display-email').textContent   = email;
    document.getElementById('display-faculty').textContent = faculty;
    document.getElementById('avatar-circle').textContent   = name.charAt(0).toUpperCase();

    // Update topbar name + sidebar user name live
    const tName = document.querySelector('.t-name');
    if (tName) tName.textContent = name.split(' ')[0];
    const sName = document.querySelector('.user-name');
    if (sName) sName.textContent = name;

    showToast('Profile updated! Changes are applied immediately.', 'success');
  } else {
    showToast(data.message || 'Failed to update profile', 'error');
  }
}
</script>
</body>
</html>
