<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent(); $s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>My Marks — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--page-bg);">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div style="padding:24px;">
  <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
    <div><h1>My Marks & Grades</h1><p>All evaluation results recorded by your teachers</p></div>
    <button class="btn btn-primary" onclick="exportCSV()"><i class="fas fa-download"></i> Download CSV</button>
  </div>

  <div id="subjects-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:24px;">
    <div class="loading-state" style="grid-column:1/-1;"><div class="spinner"></div></div>
  </div>

  <div class="card">
    <div class="card-header"><h3><i class="fas fa-list"></i> All Marks</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Subject</th><th>Type</th><th>Score</th><th>Max</th><th>%</th><th>Teacher</th><th>Date</th><th>Comment</th></tr></thead>
        <tbody id="marks-tbody"><tr><td colspan="8"><div class="loading-state"><div class="spinner"></div></div></td></tr></tbody>
      </table>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let allMarks = [];
async function load() {
  const d = await fetch('/edumanage/api/v1/student-portal/marks.php').then(r=>r.json());
  if (!d.success) return;
  allMarks = d.data;
  // Group by subject
  const subjects = {};
  allMarks.forEach(m => {
    if (!subjects[m.subject]) subjects[m.subject] = {subject:m.subject, marks:[]};
    subjects[m.subject].marks.push(m);
  });
  const grid = document.getElementById('subjects-grid');
  if (!Object.keys(subjects).length) {
    grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;"><i class="fas fa-star"></i><h4>No marks recorded yet</h4></div>';
  } else {
    grid.innerHTML = Object.values(subjects).map(sub => {
      const avgs   = sub.marks.map(m => parseFloat(m.score)/parseFloat(m.max_score)*20);
      const avg    = (avgs.reduce((a,b)=>a+b,0)/avgs.length).toFixed(1);
      const pct    = Math.round(parseFloat(avg)/20*100);
      const color  = pct>=75?'var(--success)':pct>=50?'var(--warning)':'var(--danger)';
      return `<div class="card">
        <div class="card-body">
          <div style="font-weight:800;font-size:15px;margin-bottom:4px;">${sub.subject}</div>
          <div style="font-size:28px;font-weight:800;color:${color};line-height:1;">${avg}<span style="font-size:14px;color:var(--text-muted);">/20</span></div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${sub.marks.length} evaluation(s)</div>
          <div class="progress" style="margin-top:10px;"><div class="progress-bar ${pct>=75?'green':pct>=50?'yellow':'red'}" style="width:${pct}%;transition:width .5s;"></div></div>
        </div>
      </div>`;
    }).join('');
  }
  // Flat table
  renderTable(allMarks);
}
function renderTable(rows) {
  const tbody = document.getElementById('marks-tbody');
  if (!rows.length) {
    tbody.innerHTML='<tr><td colspan="8"><div class="empty-state"><i class="fas fa-star"></i><h4>No marks yet</h4></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(m => {
    const pct   = Math.round(parseFloat(m.score)/parseFloat(m.max_score)*100);
    const color = pct>=75?'badge-success':pct>=50?'badge-warning':'badge-danger';
    return `<tr>
      <td><strong>${m.subject}</strong></td>
      <td><span class="badge badge-gray">${m.mark_type}</span></td>
      <td><span class="badge ${color}">${m.score}</span></td>
      <td>${m.max_score}</td>
      <td style="font-weight:700;color:${pct>=75?'var(--success)':pct>=50?'var(--warning)':'var(--danger)'};">${pct}%</td>
      <td style="font-size:12px;">${m.teacher_name}</td>
      <td style="font-size:12px;color:var(--text-muted);">${formatDate(m.date)}</td>
      <td style="font-size:12px;color:var(--text-muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${m.comment||'—'}</td>
    </tr>`;
  }).join('');
}
function exportCSV() {
  const rows = [['Subject','Type','Score','Max','Percentage','Teacher','Date','Comment']];
  allMarks.forEach(m=>rows.push([m.subject,m.mark_type,m.score,m.max_score,
    Math.round(parseFloat(m.score)/parseFloat(m.max_score)*100)+'%',m.teacher_name,m.date,m.comment||'']));
  const csv = rows.map(r=>r.map(c=>`"${c}"`).join(',')).join('\n');
  const a   = document.createElement('a');
  a.href    = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download= 'my_marks.csv';
  a.click();
}
load();
</script>
</body>
</html>
