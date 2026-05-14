<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent();
$s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Dashboard — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    .student-layout { display:flex; min-height:100vh; flex-direction:column; }
    .student-topbar {
      background:var(--card-bg); border-bottom:1px solid var(--border);
      padding:0 24px; height:64px; display:flex; align-items:center;
      justify-content:space-between; position:sticky; top:0; z-index:100;
    }
    .student-brand { display:flex; align-items:center; gap:10px; }
    .student-brand .icon { width:36px; height:36px; border-radius:8px; background:var(--success); color:white; display:flex; align-items:center; justify-content:center; font-size:16px; }
    .student-brand .name { font-weight:800; font-size:16px; color:var(--text-primary); }
    .s-nav { display:flex; gap:4px; }
    .s-nav a { padding:7px 14px; border-radius:8px; font-size:13.5px; font-weight:600; color:var(--text-secondary); text-decoration:none; transition:all .15s; display:flex; align-items:center; gap:6px; }
    .s-nav a:hover, .s-nav a.active { background:var(--primary-light); color:var(--primary); }
    .s-nav a.active { color:var(--primary); }
    .student-content { padding:24px; flex:1; background:var(--page-bg); }
    @media(max-width:768px){
      .student-topbar{padding:0 16px;}
      .s-nav a span{display:none;}
      .s-nav a{padding:8px;}
      .student-content{padding:16px;}
    }
  </style>
</head>
<body>
<div class="student-layout">

  <!-- Topbar -->
  <div class="student-topbar">
    <div class="student-brand">
      <div class="icon"><i class="fas fa-user-graduate"></i></div>
      <div>
        <div class="name">Student Portal</div>
        <div style="font-size:11px;color:var(--text-muted);">IME University</div>
      </div>
    </div>
    <nav class="s-nav">
      <a href="/edumanage/student/dashboard.php" class="active"><i class="fas fa-home"></i> <span>Home</span></a>
      <a href="/edumanage/student/attendance.php"><i class="fas fa-list-check"></i> <span>Attendance</span></a>
      <a href="/edumanage/student/marks.php"><i class="fas fa-star"></i> <span>Marks</span></a>
      <a href="/edumanage/student/fees.php"><i class="fas fa-money-bill-wave"></i> <span>Fees</span></a>
      <a href="/edumanage/student/messages.php"><i class="fas fa-comments"></i> <span>Messages</span></a>
      <a href="/edumanage/student/notifications.php"><i class="fas fa-bell"></i> <span>Alerts</span></a>
      <a href="/edumanage/student/profile.php"><i class="fas fa-user-cog"></i> <span>Profile</span></a>
    </nav>
    <div style="display:flex;align-items:center;gap:8px;">
      <button onclick="toggleTheme()" id="theme-toggle-btn" class="theme-toggle"><i class="fas fa-moon"></i></button>
      <div style="display:flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid var(--border);border-radius:8px;cursor:pointer;" onclick="window.location='/edumanage/student/profile.php'">
        <div style="width:28px;height:28px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;"><?= strtoupper(substr($s['name'],0,1)) ?></div>
        <span style="font-size:13px;font-weight:600;color:var(--text-primary);"><?= htmlspecialchars(explode(' ',$s['name'])[0]) ?></span>
      </div>
      <a href="/edumanage/api/v1/auth/student-logout.php" class="btn btn-outline btn-sm"><i class="fas fa-sign-out-alt"></i></a>
    </div>
  </div>

  <div class="student-content">

    <!-- Welcome -->
    <div style="margin-bottom:20px;">
      <h1 style="font-size:22px;font-weight:800;color:var(--text-primary);">Welcome, <?= htmlspecialchars(explode(' ',$s['name'])[0]) ?> 👋</h1>
      <p style="color:var(--text-muted);font-size:13.5px;">
        <span class="badge badge-primary"><?= htmlspecialchars($s['classroom_name']) ?></span>
        <span class="badge badge-info" style="margin-left:4px;"><?= htmlspecialchars($s['faculty'] ?: 'General') ?></span>
        <span class="badge badge-secondary" style="margin-left:4px;"><?= htmlspecialchars($s['specialty']) ?> — Year <?= htmlspecialchars($s['level']) ?></span>
      </p>
    </div>

    <!-- Stats row -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-info"><div class="stat-label">Attendance Rate</div><div class="stat-value" id="s-att-rate" style="color:var(--success);">—</div></div>
        <div class="stat-icon green"><i class="fas fa-percent"></i></div>
      </div>
      <div class="stat-card">
        <div class="stat-info"><div class="stat-label">Total Absences</div><div class="stat-value" id="s-absences">—</div></div>
        <div class="stat-icon red"><i class="fas fa-calendar-times"></i></div>
      </div>
      <div class="stat-card">
        <div class="stat-info"><div class="stat-label">Average Mark</div><div class="stat-value" id="s-avg-mark">—</div></div>
        <div class="stat-icon yellow"><i class="fas fa-star"></i></div>
      </div>
      <div class="stat-card">
        <div class="stat-info"><div class="stat-label">Fee Status</div><div class="stat-value" id="s-fee-status" style="font-size:16px;">—</div></div>
        <div class="stat-icon purple"><i class="fas fa-money-bill-wave"></i></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
      <!-- Attendance chart -->
      <div class="card">
        <div class="card-header"><h3><i class="fas fa-chart-pie"></i> My Attendance Overview</h3></div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:center;">
          <canvas id="att-chart" style="max-height:180px;max-width:180px;"></canvas>
        </div>
      </div>
      <!-- Recent marks -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-star"></i> Recent Marks</h3>
          <a href="/edumanage/student/marks.php" class="btn btn-sm btn-outline">All Marks</a>
        </div>
        <div id="recent-marks">
          <div class="loading-state"><div class="spinner"></div></div>
        </div>
      </div>
    </div>

    <!-- Class timetable -->
    <div class="card">
      <div class="card-header">
        <h3><i class="fas fa-calendar-week"></i> My Class Timetable</h3>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th></tr></thead>
          <tbody id="tt-table">
            <tr><td colspan="4"><div class="loading-state"><div class="spinner"></div></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
const API = '/edumanage/api/v1';
const classroomId = <?= intval($s['classroom_id']) ?>;
const studentId   = <?= intval($s['id']) ?>;

async function loadStats() {
  const [attData, marksData, feeData] = await Promise.all([
    fetch(`${API}/student-portal/attendance.php`).then(r=>r.json()),
    fetch(`${API}/student-portal/marks.php`).then(r=>r.json()),
    fetch(`${API}/student-portal/fees.php`).then(r=>r.json()),
  ]);

  if (attData.success && attData.data) {
    const d = attData.data.summary;
    const rate = d.total > 0 ? Math.round((d.present + d.late) / d.total * 100) : 100;
    document.getElementById('s-att-rate').textContent   = rate + '%';
    document.getElementById('s-absences').textContent   = d.absent || 0;
    // Pie chart
    new Chart(document.getElementById('att-chart'), {
      type:'doughnut',
      data:{
        labels:['Present','Absent','Late','Justified'],
        datasets:[{data:[d.present||0, d.absent||0, d.late||0, d.justified||0],
          backgroundColor:['#059669','#dc2626','#d97706','#0891b2'], borderWidth:0}]
      },
      options:{responsive:true,maintainAspectRatio:true,
        plugins:{legend:{position:'bottom',labels:{font:{size:10}}}}}
    });
  }

  if (marksData.success && marksData.data?.length) {
    const scores = marksData.data.map(m => parseFloat(m.score)/parseFloat(m.max_score)*20);
    const avg    = scores.reduce((a,b)=>a+b,0)/scores.length;
    document.getElementById('s-avg-mark').textContent = avg.toFixed(1)+'/20';
    const div = document.getElementById('recent-marks');
    div.innerHTML = marksData.data.slice(0,5).map(m => {
      const pct   = Math.round(parseFloat(m.score)/parseFloat(m.max_score)*100);
      const color = pct>=75?'badge-success':pct>=50?'badge-warning':'badge-danger';
      return `<div style="padding:10px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;">
        <div>
          <div style="font-weight:600;font-size:13.5px;">${m.subject}</div>
          <div style="font-size:11px;color:var(--text-muted);">${m.mark_type} · ${formatDate(m.date)}</div>
        </div>
        <span class="badge ${color}">${m.score}/${m.max_score}</span>
      </div>`;
    }).join('');
  } else {
    document.getElementById('s-avg-mark').textContent = '—';
    document.getElementById('recent-marks').innerHTML =
      '<div class="empty-state" style="padding:24px;"><i class="fas fa-star"></i><h4>No marks yet</h4></div>';
  }

  if (feeData.success && feeData.data) {
    const f = feeData.data;
    const map = {paid:'<span class="badge badge-success">Fees Paid</span>',
                 partial:'<span class="badge badge-warning">Partial</span>',
                 unpaid:'<span class="badge badge-danger">Fees Unpaid</span>'};
    document.getElementById('s-fee-status').innerHTML = map[f.status] || '—';
  }
}

async function loadTimetable() {
  const data = await fetch(`${API}/timetable.php?classroom_id=${classroomId}`).then(r=>r.json());
  const tbody = document.getElementById('tt-table');
  const days  = {monday:'Monday',tuesday:'Tuesday',wednesday:'Wednesday',thursday:'Thursday',friday:'Friday',saturday:'Saturday'};
  const today = new Date().toLocaleDateString('en-US',{weekday:'long'}).toLowerCase();
  if (!data.success||!data.data?.length) {
    tbody.innerHTML='<tr><td colspan="4"><div class="empty-state"><i class="fas fa-calendar"></i><h4>No timetable yet</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(t=>`
    <tr style="${t.day_of_week===today?'background:var(--primary-light);':''}">
      <td><span class="badge ${t.day_of_week===today?'badge-primary':'badge-gray'}">${days[t.day_of_week]||t.day_of_week}${t.day_of_week===today?' ★':''}</span></td>
      <td style="font-weight:600;color:var(--primary);">${t.start_time.substring(0,5)} – ${t.end_time.substring(0,5)}</td>
      <td><strong>${t.subject}</strong></td>
      <td>${t.teacher_name}</td>
    </tr>`).join('');
}

loadStats();
loadTimetable();
</script>
</body>
</html>
