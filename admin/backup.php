<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Database Backup';
$currentPage = '/edumanage/admin/backup.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= $pageTitle ?> — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">

      <div class="page-header">
        <h1>Database Backup</h1>
        <p>Download a complete backup of all EduManage data</p>
      </div>

      <!-- Main backup card -->
      <div style="max-width:680px;">
        <div class="card" style="margin-bottom:20px;">
          <div class="card-body" style="padding:32px;text-align:center;">
            <div style="width:80px;height:80px;border-radius:20px;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 20px;">
              <i class="fas fa-database"></i>
            </div>
            <h2 style="font-size:20px;font-weight:800;margin-bottom:8px;">Full Database Backup</h2>
            <p style="color:var(--text-muted);font-size:14px;margin-bottom:24px;max-width:440px;margin-left:auto;margin-right:auto;">
              Downloads a complete <code>.sql</code> file containing all tables and data.
              Import it into phpMyAdmin to restore your system at any time.
            </p>
            <button class="btn btn-primary" style="font-size:15px;padding:12px 32px;" onclick="startBackup()" id="backup-btn">
              <i class="fas fa-download"></i> Download Backup Now
            </button>
            <div id="backup-progress" style="display:none;margin-top:16px;">
              <div class="spinner" style="margin:0 auto 8px;"></div>
              <div style="font-size:13px;color:var(--text-muted);">Generating backup…</div>
            </div>
            <div id="backup-success" style="display:none;margin-top:16px;" class="alert alert-success">
              <i class="fas fa-check-circle"></i> Backup downloaded successfully! Keep this file safe.
            </div>
          </div>
        </div>

        <!-- Info cards -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
          <div class="card">
            <div class="card-body">
              <div style="font-weight:700;margin-bottom:8px;display:flex;align-items:center;gap:8px;">
                <i class="fas fa-shield-alt" style="color:var(--success);"></i> What is included
              </div>
              <ul style="list-style:none;display:flex;flex-direction:column;gap:5px;">
                <?php
                $items = ['All user accounts','All student records','Classrooms & timetables',
                          'Attendance records','Marks & grades','Fee records','Requests & notifications',
                          'Academic calendar'];
                foreach ($items as $item): ?>
                <li style="font-size:13px;color:var(--text-secondary);display:flex;align-items:center;gap:6px;">
                  <i class="fas fa-check" style="color:var(--success);font-size:11px;"></i> <?= $item ?>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
          <div class="card">
            <div class="card-body">
              <div style="font-weight:700;margin-bottom:8px;display:flex;align-items:center;gap:8px;">
                <i class="fas fa-redo" style="color:var(--primary);"></i> How to restore
              </div>
              <ol style="padding-left:16px;display:flex;flex-direction:column;gap:6px;">
                <?php
                $steps = ['Open phpMyAdmin','Drop the <strong>edumanage</strong> database',
                          'Create a new empty <strong>edumanage</strong> database',
                          'Click <strong>Import</strong> tab','Select the <code>.sql</code> backup file',
                          'Click <strong>Go</strong>'];
                foreach ($steps as $step): ?>
                <li style="font-size:12.5px;color:var(--text-secondary);"><?= $step ?></li>
                <?php endforeach; ?>
              </ol>
            </div>
          </div>
        </div>

        <!-- Recommendation -->
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle"></i>
          <div>
            <strong>Recommendation:</strong> Download a backup at least once per week and store it on a USB drive or external hard disk. If the XAMPP server fails, your backup is the only way to recover all data.
          </div>
        </div>
      </div>

    </main>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
function startBackup() {
  const btn  = document.getElementById('backup-btn');
  const prog = document.getElementById('backup-progress');
  const succ = document.getElementById('backup-success');

  btn.disabled = true;
  prog.style.display = '';
  succ.style.display = 'none';

  // Trigger file download via hidden link
  const a   = document.createElement('a');
  a.href    = '/edumanage/api/v1/backup.php';
  a.download= '';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);

  setTimeout(() => {
    btn.disabled = false;
    prog.style.display = 'none';
    succ.style.display = '';
  }, 3000);
}
</script>
</body>
</html>
