<?php
// student-login.php — Student portal login
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['student_id'])) {
    header('Location: /edumanage/student/dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Portal — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-page">
  <div class="login-card" style="max-width:440px;">
    <div class="login-logo">
      <div class="icon" style="background:var(--success);"><i class="fas fa-user-graduate"></i></div>
      <h1>Student Portal</h1>
      <p>IME University — EduManage</p>
    </div>

    <div id="login-error" class="alert alert-danger" style="display:none;margin-bottom:16px;">
      <i class="fas fa-exclamation-circle"></i> <span id="err-msg"></span>
    </div>

    <div class="form-group">
      <label class="form-label">Student Number</label>
      <div class="login-input-wrap">
        <i class="fas fa-id-card"></i>
        <input type="text" id="student-num" class="form-control" placeholder="e.g. IME2024001" autocomplete="username">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div class="login-input-wrap">
        <i class="fas fa-lock"></i>
        <input type="password" id="password" class="form-control" placeholder="••••••••" autocomplete="current-password">
      </div>
      <div class="form-hint" style="margin-top:6px;">
        <i class="fas fa-info-circle"></i> First time? Your default password is your student number.
      </div>
    </div>

    <button class="login-btn" id="login-btn" onclick="doLogin()">
      <span id="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
      <span id="btn-spin" style="display:none;"><div class="spinner spinner-sm" style="border-color:rgba(255,255,255,.3);border-top-color:white;margin:0 auto;"></div></span>
    </button>

    <div style="margin-top:20px;text-align:center;padding-top:16px;border-top:1px solid var(--border);">
      <a href="/edumanage/login.php" style="font-size:13px;color:var(--text-muted);">
        <i class="fas fa-arrow-left"></i> Staff Login (Admin / Teacher / Delegate)
      </a>
    </div>

    <div style="text-align:center;margin-top:12px;">
      <button onclick="toggleTheme()" id="theme-toggle-btn"
        style="background:none;border:1px solid var(--border);border-radius:8px;padding:5px 14px;cursor:pointer;font-size:12px;color:var(--text-muted);font-family:inherit;">
        <i class="fas fa-moon"></i> Dark Mode
      </button>
    </div>
  </div>
</div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function doLogin() {
  const num = document.getElementById('student-num').value.trim();
  const pwd = document.getElementById('password').value;
  if (!num || !pwd) { showErr('Enter your student number and password'); return; }

  document.getElementById('btn-text').style.display = 'none';
  document.getElementById('btn-spin').style.display = '';
  document.getElementById('login-btn').disabled = true;

  try {
    const r = await fetch('/edumanage/api/v1/auth/student-login.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({student_number: num, password: pwd})
    });
    const d = await r.json();
    if (d.success) {
      window.location.href = '/edumanage/student/dashboard.php';
    } else {
      showErr(d.message || 'Invalid student number or password');
    }
  } catch(e) {
    showErr('Connection error. Make sure XAMPP is running.');
  } finally {
    document.getElementById('btn-text').style.display = '';
    document.getElementById('btn-spin').style.display = 'none';
    document.getElementById('login-btn').disabled = false;
  }
}
function showErr(msg) {
  document.getElementById('err-msg').textContent = msg;
  document.getElementById('login-error').style.display = '';
}
document.addEventListener('keydown', e => { if(e.key==='Enter') doLogin(); });
</script>
</body>
</html>
