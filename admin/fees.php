<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Fee Management';
$currentPage = '/edumanage/admin/fees.php';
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

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div><h1>Fee Management</h1><p>Track and update student fee payment status for the academic year</p></div>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-outline" onclick="openModal('modal-bulk-fee')"><i class="fas fa-layer-group"></i> Set Class Fee</button>
          <button class="btn btn-outline" onclick="exportTableCSV('fees-table','student_fees_report')"><i class="fas fa-file-csv"></i> Export CSV</button>
        </div>
      </div>

      <!-- Summary stats -->
      <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Fees Paid</div><div class="stat-value" id="st-paid" style="color:var(--success);">—</div></div><div class="stat-icon green"><i class="fas fa-check-circle"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Partial Payment</div><div class="stat-value" id="st-partial" style="color:var(--warning);">—</div></div><div class="stat-icon yellow"><i class="fas fa-circle-half-stroke"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Unpaid</div><div class="stat-value" id="st-unpaid" style="color:var(--danger);">—</div></div><div class="stat-icon red"><i class="fas fa-times-circle"></i></div></div>
        <div class="stat-card"><div class="stat-info"><div class="stat-label">Total Collected</div><div class="stat-value" id="st-collected" style="font-size:16px;">—</div></div><div class="stat-icon cyan"><i class="fas fa-coins"></i></div></div>
      </div>

      <!-- Filters -->
      <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:14px;">
          <div class="filters-bar">
            <select id="f-classroom" class="form-control" style="flex:1;max-width:260px;" onchange="loadFees()">
              <option value="">All Classrooms</option>
            </select>
            <select id="f-status" class="form-control" style="width:140px;" onchange="loadFees()">
              <option value="">All Statuses</option>
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="unpaid">Unpaid</option>
            </select>
            <select id="f-year" class="form-control" style="width:140px;" onchange="loadFees()">
              <option value="2024-2025">2024-2025</option>
              <option value="2025-2026">2025-2026</option>
              <option value="2023-2024">2023-2024</option>
            </select>
            <div class="search-wrap" style="flex:1;max-width:240px;">
              <i class="fas fa-search"></i>
              <input type="text" id="f-search" class="form-control" placeholder="Search student…" oninput="filterTable()">
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-money-bill-wave"></i> Student Fee Records <span id="fee-count" class="badge badge-primary" style="margin-left:4px;"></span></h3>
        </div>
        <div class="table-wrap">
          <table id="fees-table">
            <thead>
              <tr><th>#</th><th>Student</th><th>Class</th><th>Specialty</th><th>Amount Due</th><th>Amount Paid</th><th>Balance</th><th>Last Payment</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody id="fees-tbody">
              <tr><td colspan="10"><div class="loading-state"><div class="spinner"></div></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- EDIT FEE MODAL -->
<div class="modal-overlay" id="modal-edit-fee">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-edit"></i> Update Fee Record</h3>
      <button class="modal-close" data-close-modal="modal-edit-fee">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="ef-student-id">
      <div style="padding:12px;background:var(--page-bg);border-radius:8px;margin-bottom:16px;">
        <div style="font-weight:700;font-size:14px;" id="ef-student-name"></div>
        <div style="font-size:12px;color:var(--text-muted);" id="ef-student-class"></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Amount Due (FCFA)</label>
          <input type="number" id="ef-due" class="form-control" min="0" step="500">
        </div>
        <div class="form-group">
          <label class="form-label">Amount Paid (FCFA)</label>
          <input type="number" id="ef-paid" class="form-control" min="0" step="500">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Last Payment Date</label>
        <input type="date" id="ef-date" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea id="ef-notes" class="form-control" rows="2" placeholder="Payment notes, receipt number…"></textarea>
      </div>
      <div id="ef-preview" style="display:none;padding:10px;border-radius:8px;font-size:13px;margin-top:8px;"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-edit-fee">Cancel</button>
      <button class="btn btn-primary" onclick="saveFee()"><i class="fas fa-save"></i> Save</button>
    </div>
  </div>
</div>

<!-- BULK SET FEE MODAL -->
<div class="modal-overlay" id="modal-bulk-fee">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-layer-group"></i> Set Fee Amount for Entire Class</h3>
      <button class="modal-close" data-close-modal="modal-bulk-fee">&times;</button>
    </div>
    <div class="modal-body">
      <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> This sets the <strong>Amount Due</strong> for all students in the selected classroom. Individual payments are not affected.</div>
      <div class="form-group">
        <label class="form-label">Classroom *</label>
        <select id="bf-classroom" class="form-control"></select>
      </div>
      <div class="form-group">
        <label class="form-label">Amount Due (FCFA) *</label>
        <input type="number" id="bf-amount" class="form-control" placeholder="e.g. 150000" min="0" step="500">
      </div>
      <div class="form-group">
        <label class="form-label">Academic Year</label>
        <select id="bf-year" class="form-control">
          <option value="2024-2025">2024-2025</option>
          <option value="2025-2026">2025-2026</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-bulk-fee">Cancel</button>
      <button class="btn btn-primary" onclick="setBulkFee()"><i class="fas fa-save"></i> Apply to All Students</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script src="/edumanage/assets/js/export.js"></script>
<script>
let allRows = [];

async function initFilters() {
  const data = await apiFetch('/classrooms.php');
  const opts = (data.data||[]).map(c=>`<option value="${c.id}">${c.name} — ${c.specialty}</option>`).join('');
  document.getElementById('f-classroom').innerHTML  += opts;
  document.getElementById('bf-classroom').innerHTML  = '<option value="">— Select Classroom —</option>' + opts;
}

async function loadFees() {
  const clsId  = document.getElementById('f-classroom').value;
  const status = document.getElementById('f-status').value;
  const year   = document.getElementById('f-year').value;
  let url      = `/fees.php?year=${year}`;
  if (clsId)  url += `&classroom_id=${clsId}`;
  if (status) url += `&status=${status}`;

  const tbody = document.getElementById('fees-tbody');
  tbody.innerHTML = '<tr><td colspan="10"><div class="loading-state"><div class="spinner"></div></div></td></tr>';

  const data = await apiFetch(url);
  allRows = data.data || [];
  document.getElementById('fee-count').textContent = allRows.length;

  // Stats
  const paid    = allRows.filter(r=>r.status==='paid').length;
  const partial = allRows.filter(r=>r.status==='partial').length;
  const unpaid  = allRows.filter(r=>r.status==='unpaid').length;
  const total   = allRows.reduce((s,r)=>s+parseFloat(r.amount_paid||0),0);
  document.getElementById('st-paid').textContent     = paid;
  document.getElementById('st-partial').textContent  = partial;
  document.getElementById('st-unpaid').textContent   = unpaid;
  document.getElementById('st-collected').textContent= total.toLocaleString()+' FCFA';

  renderTable(allRows);
}

function renderTable(rows) {
  const tbody = document.getElementById('fees-tbody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="10"><div class="empty-state"><i class="fas fa-money-bill-wave"></i><h4>No fee records found</h4></div></td></tr>';
    return;
  }
  const statusBadges = {
    paid:    '<span class="badge badge-success"><i class="fas fa-check"></i> Paid</span>',
    partial: '<span class="badge badge-warning"><i class="fas fa-circle-half-stroke"></i> Partial</span>',
    unpaid:  '<span class="badge badge-danger"><i class="fas fa-times"></i> Unpaid</span>',
  };
  tbody.innerHTML = rows.map((r,i)=>{
    const due     = parseFloat(r.amount_due||0);
    const paid    = parseFloat(r.amount_paid||0);
    const balance = due - paid;
    return `<tr>
      <td style="color:var(--text-muted)">${i+1}</td>
      <td><strong>${r.student_name}</strong><br><small style="color:var(--text-muted);">${r.student_number}</small></td>
      <td><span class="badge badge-primary">${r.classroom_name}</span></td>
      <td style="font-size:12px;">${r.specialty} Y${r.level}</td>
      <td>${due>0?due.toLocaleString()+' FCFA':'—'}</td>
      <td style="color:var(--success);font-weight:600;">${paid>0?paid.toLocaleString()+' FCFA':'—'}</td>
      <td style="color:${balance>0?'var(--danger)':'var(--success)'};font-weight:600;">${balance>0?balance.toLocaleString()+' FCFA':'0 FCFA'}</td>
      <td style="font-size:12px;color:var(--text-muted);">${r.last_payment?formatDate(r.last_payment):'—'}</td>
      <td>${statusBadges[r.status]||statusBadges.unpaid}</td>
      <td><button class="btn btn-sm btn-outline" onclick='openEditFee(${JSON.stringify(r).replace(/'/g,"&#39;")})'><i class="fas fa-edit"></i></button></td>
    </tr>`;
  }).join('');
}

function filterTable() {
  const q = document.getElementById('f-search').value.toLowerCase();
  renderTable(allRows.filter(r=>
    r.student_name.toLowerCase().includes(q)||r.student_number.toLowerCase().includes(q)
  ));
}

function openEditFee(r) {
  document.getElementById('ef-student-id').value   = r.student_id;
  document.getElementById('ef-student-name').textContent = r.student_name;
  document.getElementById('ef-student-class').textContent= `${r.classroom_name} — ${r.specialty} Y${r.level} (${r.student_number})`;
  document.getElementById('ef-due').value   = r.amount_due||'';
  document.getElementById('ef-paid').value  = r.amount_paid||'';
  document.getElementById('ef-date').value  = r.last_payment||'';
  document.getElementById('ef-notes').value = r.notes||'';
  updatePreview();
  openModal('modal-edit-fee');
}

function updatePreview() {
  const due  = parseFloat(document.getElementById('ef-due').value)||0;
  const paid = parseFloat(document.getElementById('ef-paid').value)||0;
  const prev = document.getElementById('ef-preview');
  if (due > 0) {
    const status  = paid<=0?'unpaid':paid<due?'partial':'paid';
    const colors  = {paid:'var(--success)',partial:'var(--warning)',unpaid:'var(--danger)'};
    const balance = due - paid;
    prev.style.display = '';
    prev.style.background = status==='paid'?'var(--success-light)':status==='partial'?'var(--warning-light)':'var(--danger-light)';
    prev.style.color = colors[status];
    prev.innerHTML = `Status will be: <strong>${status.toUpperCase()}</strong> · Balance: <strong>${balance.toLocaleString()} FCFA</strong>`;
  } else {
    prev.style.display = 'none';
  }
}

['ef-due','ef-paid'].forEach(id=>document.getElementById(id)?.addEventListener('input',updatePreview));

async function saveFee() {
  const year = document.getElementById('f-year').value;
  const payload = {
    student_id:    document.getElementById('ef-student-id').value,
    academic_year: year,
    amount_due:    document.getElementById('ef-due').value||0,
    amount_paid:   document.getElementById('ef-paid').value||0,
    last_payment:  document.getElementById('ef-date').value||null,
    notes:         document.getElementById('ef-notes').value,
  };
  const data = await apiPost('/fees.php', payload);
  if (data.success) {
    showToast('Fee record saved!','success');
    closeModal('modal-edit-fee');
    loadFees();
  } else showToast(data.message||'Failed','error');
}

async function setBulkFee() {
  const classroomId = document.getElementById('bf-classroom').value;
  const amount      = document.getElementById('bf-amount').value;
  const year        = document.getElementById('bf-year').value;
  if (!classroomId||!amount) { showToast('Select classroom and enter amount','warning'); return; }
  const data = await apiFetch('/fees.php',{method:'PUT',body:JSON.stringify({classroom_id:classroomId,amount_due:amount,academic_year:year})});
  if (data.success) {
    showToast(`Fee amount set for ${data.data.count} students!`,'success');
    closeModal('modal-bulk-fee');
    loadFees();
  } else showToast(data.message||'Failed','error');
}

initFilters();
loadFees();
</script>
</body>
</html>
