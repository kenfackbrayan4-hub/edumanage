<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent(); $s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>My Profile — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--page-bg);">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div style="padding:24px;">
  <div class="page-header"><h1>My Profile</h1></div>
  <div style="display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;">
    <div class="card">
      <div class="card-body" style="text-align:center;padding:32px 20px;">
        <div style="width:80px;height:80px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:28px;margin:0 auto 16px;">
          <?= strtoupper(substr($s['name'],0,1)) ?>
        </div>
        <h2 style="font-size:17px;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($s['name']) ?></h2>
        <span class="badge badge-success">Student</span>
        <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);">
          <div style="font-size:12px;color:var(--text-muted);">Student Number</div>
          <div style="font-weight:700;font-size:15px;margin-top:2px;"><?= htmlspecialchars($s['student_number']) ?></div>
        </div>
        <div style="margin-top:10px;">
          <div style="font-size:12px;color:var(--text-muted);">Class</div>
          <div style="font-weight:600;font-size:13.5px;margin-top:2px;"><?= htmlspecialchars($s['classroom_name']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($s['specialty']) ?> — Year <?= htmlspecialchars($s['level']) ?></div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-key"></i> Change Password</h3></div>
      <div class="card-body">
        <div class="alert alert-info" style="margin-bottom:16px;">
          <i class="fas fa-info-circle"></i> Your default password is your student number. Change it here to something secure.
        </div>
        <div class="form-group">
          <label class="form-label">Current Password</label>
          <input type="password" id="old-pwd" class="form-control" placeholder="Current password">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" id="new-pwd" class="form-control" placeholder="Min. 6 characters">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" id="new-pwd2" class="form-control" placeholder="Repeat new password">
          </div>
        </div>
        <button class="btn btn-primary" onclick="changePassword()"><i class="fas fa-save"></i> Save New Password</button>
      </div>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function changePassword() {
  const old  = document.getElementById('old-pwd').value;
  const np   = document.getElementById('new-pwd').value;
  const np2  = document.getElementById('new-pwd2').value;
  if (!old||!np||!np2) { showToast('Fill all fields','warning'); return; }
  if (np!==np2)         { showToast('New passwords do not match','error'); return; }
  if (np.length<6)      { showToast('Password must be at least 6 characters','warning'); return; }
  const d = await fetch('/edumanage/api/v1/student-portal/change-password.php',{
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({old_password:old, new_password:np})
  }).then(r=>r.json());
  if (d.success) {
    showToast('Password changed successfully!','success');
    document.getElementById('old-pwd').value='';
    document.getElementById('new-pwd').value='';
    document.getElementById('new-pwd2').value='';
  } else { showToast(d.message||'Failed','error'); }
}
</script>
</body>
</html>
