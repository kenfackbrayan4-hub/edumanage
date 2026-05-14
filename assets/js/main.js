/* ================================================================
   EduManage v2.0 — Main JavaScript
   ================================================================ */

const API = '/edumanage/api/v1';

// ================================================================
// TOAST NOTIFICATIONS
// ================================================================
function showToast(message, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }

  const icons = { success: 'fa-check-circle', error: 'fa-times-circle',
                  warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(20px)';
    toast.style.transition = 'all .3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

// ================================================================
// MODALS
// ================================================================
function openModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.remove('open');
  document.body.style.overflow = '';
}

// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// Close modal button
document.addEventListener('click', e => {
  if (e.target.closest('[data-close-modal]')) {
    const id = e.target.closest('[data-close-modal]').dataset.closeModal;
    closeModal(id);
  }
});

// ================================================================
// SIDEBAR TOGGLE (MOBILE)
// ================================================================
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  sidebar.classList.toggle('open');
  overlay.classList.toggle('open');
}

document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.querySelector('.sidebar-overlay');
  if (overlay) {
    overlay.addEventListener('click', toggleSidebar);
  }
});

// ================================================================
// API HELPERS
// ================================================================
async function apiFetch(url, options = {}) {
  try {
    const res = await fetch(`${API}${url}`, {
      headers: { 'Content-Type': 'application/json', ...options.headers },
      ...options
    });
    const data = await res.json();
    return data;
  } catch (err) {
    console.error('API Error:', err);
    return { success: false, message: 'Network error' };
  }
}

async function apiPost(url, body) {
  return apiFetch(url, { method: 'POST', body: JSON.stringify(body) });
}

async function apiDelete(url, body) {
  return apiFetch(url, { method: 'DELETE', body: JSON.stringify(body) });
}

// ================================================================
// CONFIRMATION DIALOG
// ================================================================
function confirmAction(message, callback) {
  if (confirm(message)) callback();
}

// ================================================================
// LOGOUT
// ================================================================
function logout() {
  fetch(`${API}/auth/logout.php`, { method: 'POST' })
    .finally(() => { window.location.href = '/edumanage/login.php'; });
}

// ================================================================
// FORMAT HELPERS
// ================================================================
function formatDate(d) {
  if (!d) return '-';
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatTime(t) {
  if (!t) return '-';
  return t.substring(0, 5);
}

function timeSince(d) {
  const s = Math.floor((new Date() - new Date(d)) / 1000);
  if (s < 60) return 'just now';
  if (s < 3600) return Math.floor(s / 60) + 'm ago';
  if (s < 86400) return Math.floor(s / 3600) + 'h ago';
  return Math.floor(s / 86400) + 'd ago';
}

function roleBadge(role) {
  const map = {
    admin:    '<span class="badge role-admin"><i class="fas fa-shield-alt"></i> Admin</span>',
    director: '<span class="badge role-director"><i class="fas fa-user-tie"></i> Director</span>',
    teacher:  '<span class="badge role-teacher"><i class="fas fa-chalkboard-teacher"></i> Teacher</span>',
    delegate: '<span class="badge role-delegate"><i class="fas fa-user-graduate"></i> Delegate</span>',
  };
  return map[role] || `<span class="badge badge-gray">${role}</span>`;
}

function statusBadge(status) {
  const map = {
    pending:  '<span class="badge badge-warning"><i class="fas fa-clock"></i> Pending</span>',
    resolved: '<span class="badge badge-success"><i class="fas fa-check"></i> Resolved</span>',
    rejected: '<span class="badge badge-danger"><i class="fas fa-times"></i> Rejected</span>',
    present:  '<span class="badge badge-success">Present</span>',
    absent:   '<span class="badge badge-danger">Absent</span>',
    late:     '<span class="badge badge-warning">Late</span>',
    justified:'<span class="badge badge-info">Justified</span>',
  };
  return map[status] || `<span class="badge badge-gray">${status}</span>`;
}

// ================================================================
// NOTIFICATION BADGE UPDATE
// ================================================================
async function updateNotifBadge() {
  try {
    const data = await apiFetch('/notifications/mine.php?unread=1');
    if (data.success) {
      const badge = document.getElementById('notif-badge');
      const count = data.data?.count || 0;
      if (badge) {
        badge.textContent = count > 9 ? '9+' : count;
        badge.style.display = count > 0 ? 'flex' : 'none';
      }
    }
  } catch (e) {}
}

// ================================================================
// TABLE SEARCH FILTER
// ================================================================
function initTableSearch(inputId, tableBodyId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    document.querySelectorAll(`#${tableBodyId} tr`).forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  updateNotifBadge();
  setInterval(updateNotifBadge, 30000);
});

// ================================================================
// DARK / LIGHT MODE TOGGLE
// ================================================================

// Apply theme IMMEDIATELY on page load — prevents flash
(function () {
  var saved = localStorage.getItem('edumanage_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

function initTheme() {
  var saved = localStorage.getItem('edumanage_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
  _updateThemeBtn(saved);
}

function toggleTheme() {
  var current = document.documentElement.getAttribute('data-theme') || 'light';
  var next    = current === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('edumanage_theme', next);
  _updateThemeBtn(next);
}

function _updateThemeBtn(theme) {
  var btn = document.getElementById('theme-toggle-btn');
  if (!btn) return;
  btn.innerHTML = theme === 'dark'
    ? '<i class="fas fa-sun"></i>'
    : '<i class="fas fa-moon"></i>';
  btn.title = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
}

document.addEventListener('DOMContentLoaded', initTheme);
