<?php
require_once __DIR__ . '/../includes/auth_guard.php';
requireRole('admin');
require_once __DIR__ . '/../includes/layout.php';
$user = currentUser();
$pageTitle = 'Academic Calendar';
$currentPage = '/edumanage/admin/calendar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= $pageTitle ?> — EduManage</title>
  <link rel="stylesheet" href="/edumanage/assets/css/style.css">
  <script>(function(){var t=localStorage.getItem('edumanage_theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    /* ── Mini calendar grid ── */
    .cal-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 2px;
    }
    .cal-day-head {
      text-align: center;
      font-size: 11px;
      font-weight: 700;
      color: var(--text-muted);
      padding: 6px 0;
      text-transform: uppercase;
    }
    .cal-day {
      aspect-ratio: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: default;
      position: relative;
      border: 1.5px solid transparent;
      transition: all .15s;
      min-height: 40px;
    }
    .cal-day.today      { border-color: var(--primary); color: var(--primary); }
    .cal-day.holiday    { background: var(--danger-light);  color: var(--danger); }
    .cal-day.break      { background: var(--warning-light); color: var(--warning); }
    .cal-day.exam       { background: var(--info-light);    color: var(--info); }
    .cal-day.special    { background: var(--primary-light); color: var(--primary); }
    .cal-day.other-month{ opacity: .3; }
    .cal-day .dot {
      width: 5px; height: 5px;
      border-radius: 50%;
      background: currentColor;
      margin-top: 2px;
    }
    .event-stripe {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      border-radius: 8px;
      margin-bottom: 6px;
    }
    .event-stripe.holiday { background: var(--danger-light);  border-left: 4px solid var(--danger); }
    .event-stripe.break   { background: var(--warning-light); border-left: 4px solid var(--warning); }
    .event-stripe.exam_period { background: var(--info-light); border-left: 4px solid var(--info); }
    .event-stripe.special { background: var(--primary-light); border-left: 4px solid var(--primary); }
  </style>
</head>
<body>
<div class="layout">
  <?= renderSidebar($user['role'], $user['name'], $currentPage) ?>
  <div class="main-wrap">
    <?= renderTopbar($pageTitle, $user['role']) ?>
    <main class="page-content">

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
          <h1>Academic Calendar</h1>
          <p>Manage holidays, exam periods and breaks. These days are excluded from teacher attendance checks.</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('modal-add-event')">
          <i class="fas fa-plus"></i> Add Event
        </button>
      </div>

      <!-- Legend -->
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
        <span class="badge badge-danger"  style="padding:6px 12px;"><i class="fas fa-umbrella-beach"></i> Holiday</span>
        <span class="badge badge-warning" style="padding:6px 12px;"><i class="fas fa-coffee"></i> School Break</span>
        <span class="badge badge-info"    style="padding:6px 12px;"><i class="fas fa-pencil-alt"></i> Exam Period</span>
        <span class="badge badge-primary" style="padding:6px 12px;"><i class="fas fa-star"></i> Special Event</span>
        <span style="font-size:12px;color:var(--text-muted);display:flex;align-items:center;gap:4px;">
          <i class="fas fa-info-circle"></i> Holiday and Break days are automatically excluded from attendance tracking
        </span>
      </div>

      <div style="display:grid;grid-template-columns:340px 1fr;gap:24px;align-items:start;">

        <!-- Calendar widget -->
        <div class="card">
          <div class="card-header">
            <button class="btn btn-sm btn-ghost" onclick="prevMonth()"><i class="fas fa-chevron-left"></i></button>
            <h3 id="cal-title" style="flex:1;text-align:center;"></h3>
            <button class="btn btn-sm btn-ghost" onclick="nextMonth()"><i class="fas fa-chevron-right"></i></button>
          </div>
          <div class="card-body" style="padding:12px;">
            <div class="cal-grid" id="cal-grid"></div>
          </div>
        </div>

        <!-- Events list -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-list"></i> All Events — Academic Year</h3>
          </div>
          <div style="padding:16px;" id="events-list">
            <div class="loading-state"><div class="spinner"></div></div>
          </div>
        </div>

      </div>
    </main>
  </div>
</div>

<!-- ADD EVENT MODAL -->
<div class="modal-overlay" id="modal-add-event">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-calendar-plus"></i> Add Calendar Event</h3>
      <button class="modal-close" data-close-modal="modal-add-event">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Event Title *</label>
        <input type="text" id="e-title" class="form-control" placeholder="e.g. National Day, Christmas Break">
      </div>
      <div class="form-group">
        <label class="form-label">Event Type *</label>
        <select id="e-type" class="form-control">
          <option value="holiday">🏖️ Public Holiday</option>
          <option value="break">☕ School Break</option>
          <option value="exam_period">✏️ Exam Period</option>
          <option value="special">⭐ Special Event</option>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Start Date *</label>
          <input type="date" id="e-start" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">End Date</label>
          <input type="date" id="e-end" class="form-control">
          <div class="form-hint">Leave same as start for a single day</div>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description (optional)</label>
        <input type="text" id="e-desc" class="form-control" placeholder="Additional details">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-add-event">Cancel</button>
      <button class="btn btn-primary" onclick="addEvent()"><i class="fas fa-save"></i> Save Event</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="/edumanage/assets/js/main.js"></script>
<script>
let calYear  = new Date().getFullYear();
let calMonth = new Date().getMonth(); // 0-based
let allEvents = [];

const DAYS  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
const MONTHS= ['January','February','March','April','May','June',
               'July','August','September','October','November','December'];
const typeColors = { holiday:'danger', break:'warning', exam_period:'info', special:'primary' };
const typeLabels = { holiday:'Holiday', break:'School Break', exam_period:'Exam Period', special:'Special Event' };
const typeIcons  = { holiday:'fa-umbrella-beach', break:'fa-coffee', exam_period:'fa-pencil-alt', special:'fa-star' };

// Load academic year events (Sep → Jul)
async function loadEvents() {
  const y     = calYear;
  const from  = `${y-1}-09-01`;
  const to    = `${y}-07-31`;
  const data  = await apiFetch(`/calendar.php?from=${from}&to=${to}`);
  allEvents   = data.data || [];
  renderCalendar();
  renderEventList();
}

// Map date string → event type
function getEventForDate(dateStr) {
  return allEvents.find(e => dateStr >= e.start_date && dateStr <= e.end_date);
}

function renderCalendar() {
  document.getElementById('cal-title').textContent = `${MONTHS[calMonth]} ${calYear}`;
  const grid    = document.getElementById('cal-grid');
  const today   = new Date().toISOString().split('T')[0];
  const firstDay= new Date(calYear, calMonth, 1).getDay();
  const daysInMonth = new Date(calYear, calMonth+1, 0).getDate();
  const prevDays    = new Date(calYear, calMonth, 0).getDate();

  let html = DAYS.map(d=>`<div class="cal-day-head">${d}</div>`).join('');

  // Previous month filler
  for (let i = firstDay-1; i >= 0; i--) {
    html += `<div class="cal-day other-month">${prevDays-i}</div>`;
  }

  // Current month days
  for (let d = 1; d <= daysInMonth; d++) {
    const dateStr = `${calYear}-${String(calMonth+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const ev      = getEventForDate(dateStr);
    const isToday = dateStr === today;
    let cls = 'cal-day';
    if (isToday) cls += ' today';
    if (ev)      cls += ` ${ev.event_type}`;
    const dot = ev ? '<div class="dot"></div>' : '';
    const tip = ev ? `title="${ev.title}"` : '';
    html += `<div class="${cls}" ${tip}>${d}${dot}</div>`;
  }

  // Fill remaining cells
  const total = firstDay + daysInMonth;
  const remaining = total % 7 === 0 ? 0 : 7 - (total % 7);
  for (let i = 1; i <= remaining; i++) {
    html += `<div class="cal-day other-month">${i}</div>`;
  }

  grid.innerHTML = html;
}

function renderEventList() {
  const div = document.getElementById('events-list');
  if (!allEvents.length) {
    div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar"></i><h4>No events added yet</h4></div>';
    return;
  }
  const sorted = [...allEvents].sort((a,b) => a.start_date.localeCompare(b.start_date));
  div.innerHTML = sorted.map(e => {
    const color  = typeColors[e.event_type] || 'primary';
    const label  = typeLabels[e.event_type] || e.event_type;
    const icon   = typeIcons[e.event_type]  || 'fa-calendar';
    const dateRange = e.start_date === e.end_date
      ? formatDate(e.start_date)
      : `${formatDate(e.start_date)} → ${formatDate(e.end_date)}`;
    return `
      <div class="event-stripe ${e.event_type}">
        <i class="fas ${icon}" style="font-size:18px;flex-shrink:0;"></i>
        <div style="flex:1;">
          <div style="font-weight:700;font-size:14px;">${e.title}</div>
          <div style="font-size:12px;opacity:.8;">${dateRange}</div>
          ${e.description ? `<div style="font-size:11.5px;opacity:.7;margin-top:2px;">${e.description}</div>` : ''}
        </div>
        <span class="badge badge-${color}" style="font-size:11px;">${label}</span>
        <button class="btn btn-sm btn-ghost" onclick="deleteEvent(${e.id},'${e.title.replace(/'/g,"&#39;")}')" style="padding:4px 6px;">
          <i class="fas fa-trash"></i>
        </button>
      </div>`;
  }).join('');
}

function prevMonth() {
  calMonth--;
  if (calMonth < 0) { calMonth = 11; calYear--; }
  renderCalendar();
}
function nextMonth() {
  calMonth++;
  if (calMonth > 11) { calMonth = 0; calYear++; }
  renderCalendar();
}

// Sync end date when start changes
document.getElementById('e-start').addEventListener('change', function() {
  const endEl = document.getElementById('e-end');
  if (!endEl.value || endEl.value < this.value) endEl.value = this.value;
});

async function addEvent() {
  const payload = {
    title:       document.getElementById('e-title').value.trim(),
    event_type:  document.getElementById('e-type').value,
    start_date:  document.getElementById('e-start').value,
    end_date:    document.getElementById('e-end').value || document.getElementById('e-start').value,
    description: document.getElementById('e-desc').value.trim(),
  };
  if (!payload.title || !payload.start_date) { showToast('Title and start date required','warning'); return; }
  const data = await apiPost('/calendar.php', payload);
  if (data.success) {
    showToast('Event added!', 'success');
    closeModal('modal-add-event');
    ['e-title','e-start','e-end','e-desc'].forEach(id => document.getElementById(id).value='');
    loadEvents();
  } else showToast(data.message||'Failed','error');
}

async function deleteEvent(id, title) {
  confirmAction(`Delete event "${title}"?`, async () => {
    const data = await apiDelete('/calendar.php', {id});
    if (data.success) { showToast('Event deleted','success'); loadEvents(); }
    else showToast('Failed','error');
  });
}

loadEvents();
</script>
</body>
</html>
