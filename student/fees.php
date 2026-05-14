<?php
require_once __DIR__ . '/../includes/student_guard.php';
requireStudent(); $s = currentStudent();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>My Fees — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--page-bg);">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div style="padding:24px;">
  <div class="page-header"><h1>My Fee Status</h1><p>Academic year fee payment information</p></div>

  <div style="display:grid;grid-template-columns:360px 1fr;gap:24px;align-items:start;">
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-money-bill-wave"></i> 2024-2025 Fees</h3></div>
      <div class="card-body" id="fee-card">
        <div class="loading-state"><div class="spinner"></div></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-info-circle"></i> Important Information</h3></div>
      <div class="card-body">
        <div class="alert alert-info"><i class="fas fa-info-circle"></i>
          <div>To update your fee payment status, contact the <strong>Administration Office</strong> with your receipt. The admin will record the payment in the system.</div>
        </div>
        <div class="alert alert-warning" style="margin-top:12px;"><i class="fas fa-exclamation-triangle"></i>
          <div>Students with <strong>unpaid fees</strong> may be restricted from accessing exam results. Contact admin if there is an error in your fee status.</div>
        </div>
        <div style="margin-top:16px;padding:16px;background:var(--page-bg);border-radius:var(--radius);">
          <div style="font-weight:700;margin-bottom:8px;">Administration Contact</div>
          <div style="font-size:13.5px;color:var(--text-secondary);">
            <div><i class="fas fa-map-marker-alt" style="width:16px;"></i> IME University, Douala</div>
            <div style="margin-top:4px;"><i class="fas fa-clock" style="width:16px;"></i> Mon–Fri, 08:00–16:00</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
async function loadFees() {
  const d = await fetch('/edumanage/api/v1/student-portal/fees.php').then(r=>r.json());
  const div = document.getElementById('fee-card');
  if (!d.success) { div.innerHTML='<div class="alert alert-danger">Failed to load fee data</div>'; return; }
  const f = d.data;
  const paid = parseFloat(f.amount_paid||0);
  const due  = parseFloat(f.amount_due||0);
  const pct  = due > 0 ? Math.min(100, Math.round(paid/due*100)) : (f.status==='paid'?100:0);
  const statusColors = {paid:'badge-success', partial:'badge-warning', unpaid:'badge-danger'};
  const statusLabels = {paid:'Fees Fully Paid', partial:'Partial Payment', unpaid:'Fees Not Paid'};
  div.innerHTML = `
    <div style="text-align:center;padding:16px 0;">
      <div style="font-size:48px;margin-bottom:8px;">
        ${f.status==='paid'?'✅':f.status==='partial'?'⚠️':'❌'}
      </div>
      <span class="badge ${statusColors[f.status]||'badge-gray'}" style="font-size:14px;padding:8px 20px;">
        ${statusLabels[f.status]||'—'}
      </span>
    </div>
    ${due > 0 ? `
    <div style="margin:16px 0;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span style="color:var(--text-muted);">Amount Due</span>
        <strong>${due.toLocaleString()} FCFA</strong>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span style="color:var(--text-muted);">Amount Paid</span>
        <strong style="color:var(--success);">${paid.toLocaleString()} FCFA</strong>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:12px;">
        <span style="color:var(--text-muted);">Balance</span>
        <strong style="color:var(--danger);">${(due-paid).toLocaleString()} FCFA</strong>
      </div>
      <div class="progress" style="height:12px;">
        <div class="progress-bar ${pct>=100?'green':pct>=50?'yellow':'red'}" style="width:${pct}%;"></div>
      </div>
      <div style="font-size:11px;color:var(--text-muted);margin-top:4px;text-align:right;">${pct}% paid</div>
    </div>` : ''}
    ${f.last_payment ? `<div style="font-size:12px;color:var(--text-muted);text-align:center;margin-top:8px;">Last payment: ${new Date(f.last_payment).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'})}</div>` : ''}
    ${f.notes ? `<div style="margin-top:12px;padding:10px;background:var(--info-light);border-radius:8px;font-size:13px;color:var(--info);">${f.notes}</div>` : ''}`;
}
loadFees();
</script>
</body>
</html>
