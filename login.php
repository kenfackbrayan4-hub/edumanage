<?php
// login.php
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in? Redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    $redirects = [
        'admin'    => '/edumanage/admin/dashboard.php',
        'director' => '/edumanage/director/dashboard.php',
        'teacher'  => '/edumanage/teacher/dashboard.php',
        'delegate' => '/edumanage/delegate/dashboard.php',
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? '/edumanage/login.php'));
    exit;
}

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'access_denied') {
    $error = 'Access denied. Please log in with appropriate credentials.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — EduManage | IME University</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>
    // Anti-flash: apply saved theme before CSS renders
    (function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="icon"><i class="fas fa-graduation-cap"></i></div>
      <h1>EduManage</h1>
      <p>IME University — Douala</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger" style="margin-bottom:16px;">
      <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <div id="login-error" class="alert alert-danger" style="display:none; margin-bottom:16px;">
      <i class="fas fa-exclamation-circle"></i> <span id="login-error-msg"></span>
    </div>

    <div class="form-group">
      <label class="form-label">Email Address</label>
      <div class="login-input-wrap">
        <i class="fas fa-envelope"></i>
        <input type="email" id="email" class="form-control" placeholder="your@email.com" autocomplete="email">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Password</label>
      <div class="login-input-wrap">
        <i class="fas fa-lock"></i>
        <input type="password" id="password" class="form-control" placeholder="••••••••" autocomplete="current-password">
        <button type="button" onclick="togglePwd()" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:14px;">
          <i class="fas fa-eye" id="eye-icon"></i>
        </button>
      </div>
    </div>

    <button class="login-btn" id="login-btn" onclick="doLogin()">
      <span id="login-btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
      <span id="login-btn-loading" style="display:none;"><div class="spinner spinner-sm" style="border-color:rgba(255,255,255,.3); border-top-color:white;"></div></span>
    </button>

    <!-- Student portal link -->
    <div style="text-align:center;margin-top:8px;padding-top:12px;border-top:1px solid var(--border);">
      <a href="/edumanage/student-login.php"
         style="font-size:13px;color:var(--text-muted);text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
        <i class="fas fa-user-graduate" style="color:var(--success);"></i>
        Are you a student? <strong style="color:var(--success);">Go to Student Portal →</strong>
      </a>
    </div>
    <!-- Theme toggle on login page -->
    <div style="text-align:center;margin-top:16px;">
      <button onclick="toggleTheme()" style="background:none;border:1px solid var(--border);border-radius:8px;padding:6px 16px;cursor:pointer;font-size:13px;color:var(--text-muted);font-family:inherit;transition:all .15s;" id="theme-toggle-btn">
        <i class="fas fa-moon"></i> Dark Mode
      </button>
    </div>
    <div style="margin-top:12px; padding-top:16px; border-top:1px solid var(--border);">
      <p style="font-size:12px; color:var(--text-muted); text-align:center; margin-bottom:10px; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Demo Credentials</p>
      <div style="display:grid; gap:6px;">
        <button class="demo-cred" onclick="fillCreds('admin@edumanage.cm','password')">
          <i class="fas fa-shield-alt" style="color:#be185d"></i> Admin — admin@edumanage.cm
        </button>
        <button class="demo-cred" onclick="fillCreds('director@edumanage.cm','password')">
          <i class="fas fa-user-tie" style="color:#6d28d9"></i> Director — director@edumanage.cm
        </button>
      </div>
    </div>
  </div>
</div>

<style>
.demo-cred {
  width: 100%;
  padding: 8px 12px;
  background: var(--page-bg);
  border: 1px solid var(--border);
  border-radius: 8px;
  font-size: 12.5px;
  color: var(--text-secondary);
  cursor: pointer;
  text-align: left;
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: inherit;
  transition: all .15s;
  font-weight: 500;
}
.demo-cred:hover { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }
</style>

<script>
function fillCreds(email, pass) {
  document.getElementById('email').value = email;
  document.getElementById('password').value = pass;
}

function togglePwd() {
  const inp = document.getElementById('password');
  const icon = document.getElementById('eye-icon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    inp.type = 'password';
    icon.className = 'fas fa-eye';
  }
}

async function doLogin() {
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const errorDiv = document.getElementById('login-error');
  const errMsg = document.getElementById('login-error-msg');

  errorDiv.style.display = 'none';

  if (!email || !password) {
    errMsg.textContent = 'Please enter your email and password.';
    errorDiv.style.display = 'flex';
    return;
  }

  const btn = document.getElementById('login-btn');
  document.getElementById('login-btn-text').style.display = 'none';
  document.getElementById('login-btn-loading').style.display = 'flex';
  btn.disabled = true;

  try {
    const res = await fetch('/edumanage/api/v1/auth/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    });
    const data = await res.json();

    if (data.success) {
      const redirects = {
        admin:    '/edumanage/admin/dashboard.php',
        director: '/edumanage/director/dashboard.php',
        teacher:  '/edumanage/teacher/dashboard.php',
        delegate: '/edumanage/delegate/dashboard.php',
      };
      window.location.href = redirects[data.data.role] || '/edumanage/login.php';
    } else {
      errMsg.textContent = data.message || 'Invalid credentials.';
      errorDiv.style.display = 'flex';
    }
  } catch (e) {
    errMsg.textContent = 'Connection error. Check that XAMPP is running.';
    errorDiv.style.display = 'flex';
  } finally {
    document.getElementById('login-btn-text').style.display = 'flex';
    document.getElementById('login-btn-loading').style.display = 'none';
    btn.disabled = false;
  }
}

document.addEventListener('keydown', e => {
  if (e.key === 'Enter') doLogin();
});
</script>
</body>
</html>
