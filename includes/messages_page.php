<?php
function renderMessagesPage($title = 'Messages') {
?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;">
  <div>
    <h1><?= htmlspecialchars($title) ?></h1>
    <p>Direct messages, faculty groups, and school communication.</p>
  </div>
  <button class="btn btn-primary" onclick="openCompose()"><i class="fas fa-pen"></i> New Chat</button>
</div>

<div class="chat-shell">
  <aside class="chat-list-panel">
    <div class="chat-search">
      <i class="fas fa-search"></i>
      <input type="text" id="chat-search" placeholder="Search conversations">
    </div>
    <div id="conversation-list" class="chat-conversations">
      <div class="loading-state"><div class="spinner"></div></div>
    </div>
  </aside>
  <section class="chat-thread-panel">
    <div class="chat-thread-header">
      <div>
        <h3 id="chat-title">Select a conversation</h3>
        <p id="chat-subtitle">Messages stay inside EduManage.</p>
      </div>
      <button class="btn btn-sm btn-outline" onclick="loadConversations()"><i class="fas fa-sync-alt"></i></button>
    </div>
    <div id="chat-messages" class="chat-messages empty-thread">
      <i class="fas fa-comments"></i>
      <h4>No conversation selected</h4>
    </div>
    <div class="chat-composer">
      <textarea id="message-body" rows="2" placeholder="Type a message..." disabled></textarea>
      <button class="btn btn-primary" id="send-btn" onclick="sendMessage()" disabled><i class="fas fa-paper-plane"></i></button>
    </div>
  </section>
</div>

<div class="modal-overlay" id="modal-compose">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3><i class="fas fa-comments"></i> New Conversation</h3>
      <button class="modal-close" data-close-modal="modal-compose">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Conversation name</label>
          <input type="text" id="new-title" class="form-control" placeholder="Optional for direct messages">
        </div>
        <div class="form-group">
          <label class="form-label">Type</label>
          <select id="new-type" class="form-control">
            <option value="direct">Direct message</option>
            <option value="group">Group chat</option>
            <option value="announcement">Announcement</option>
          </select>
        </div>
      </div>
      <div class="chat-recipient-tools">
        <div class="search-wrap">
          <i class="fas fa-search"></i>
          <input type="text" id="recipient-search" class="form-control" placeholder="Find people by name, role, class, faculty">
        </div>
      </div>
      <div id="recipient-list" class="recipient-list">
        <div class="loading-state"><div class="spinner"></div></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" data-close-modal="modal-compose">Cancel</button>
      <button class="btn btn-primary" onclick="createConversation()"><i class="fas fa-check"></i> Start Chat</button>
    </div>
  </div>
</div>

<script>
let conversations = [];
let recipients = [];
let activeConversation = null;

async function loadConversations() {
  const data = await apiFetch('/messages.php?action=conversations');
  conversations = data.data || [];
  renderConversations();
}

function renderConversations() {
  const q = (document.getElementById('chat-search')?.value || '').toLowerCase();
  const list = document.getElementById('conversation-list');
  const rows = conversations.filter(c => `${c.display_title || c.title} ${c.last_message || ''}`.toLowerCase().includes(q));
  if (!rows.length) {
    list.innerHTML = '<div class="empty-state" style="padding:24px;"><i class="fas fa-comments"></i><h4>No chats yet</h4></div>';
    return;
  }
  list.innerHTML = rows.map(c => `
    <button class="chat-conversation ${activeConversation == c.id ? 'active' : ''}" onclick="openConversation(${c.id})">
      <span class="chat-avatar"><i class="fas ${c.type === 'direct' ? 'fa-user' : 'fa-users'}"></i></span>
      <span class="chat-meta">
        <strong>${escapeHtml(c.display_title || c.title || 'Conversation')}</strong>
        <small>${escapeHtml(c.last_message || 'No messages yet')}</small>
      </span>
      ${parseInt(c.unread_count || 0) > 0 ? `<span class="chat-unread">${c.unread_count}</span>` : ''}
    </button>`).join('');
}

async function openConversation(id) {
  activeConversation = id;
  const convo = conversations.find(c => parseInt(c.id) === parseInt(id));
  document.getElementById('chat-title').textContent = convo?.display_title || convo?.title || 'Conversation';
  document.getElementById('chat-subtitle').textContent = convo?.type || 'chat';
  document.getElementById('message-body').disabled = false;
  document.getElementById('send-btn').disabled = false;
  renderConversations();
  const data = await apiFetch(`/messages.php?action=messages&conversation_id=${id}`);
  const box = document.getElementById('chat-messages');
  const rows = data.data || [];
  if (!rows.length) {
    box.className = 'chat-messages empty-thread';
    box.innerHTML = '<i class="fas fa-comment"></i><h4>No messages yet</h4>';
    return;
  }
  box.className = 'chat-messages';
  box.innerHTML = rows.map(m => `
    <div class="message-row ${m.sender_type === CURRENT_ACTOR_TYPE && parseInt(m.sender_id) === CURRENT_ACTOR_ID ? 'mine' : ''}">
      <div class="message-bubble">
        <div class="message-sender">${escapeHtml(m.sender_name || 'User')} <small>${escapeHtml(m.sender_role || '')}</small></div>
        <div>${escapeHtml(m.body)}</div>
        <time>${timeSince(m.sent_at)}</time>
      </div>
    </div>`).join('');
  box.scrollTop = box.scrollHeight;
}

async function sendMessage() {
  const body = document.getElementById('message-body').value.trim();
  if (!activeConversation || !body) return;
  const data = await apiPost('/messages.php?action=send', { conversation_id: activeConversation, body });
  if (data.success) {
    document.getElementById('message-body').value = '';
    await openConversation(activeConversation);
    await loadConversations();
  } else showToast(data.message || 'Message failed', 'error');
}

async function openCompose() {
  openModal('modal-compose');
  if (!recipients.length) {
    const data = await apiFetch('/messages.php?action=recipients');
    recipients = data.data || [];
  }
  renderRecipients();
}

function renderRecipients() {
  const q = (document.getElementById('recipient-search').value || '').toLowerCase();
  const list = document.getElementById('recipient-list');
  const rows = recipients.filter(r => `${r.name} ${r.subtitle} ${r.group}`.toLowerCase().includes(q));
  if (!rows.length) {
    list.innerHTML = '<div class="empty-state" style="padding:20px;"><i class="fas fa-user"></i><h4>No recipients available</h4></div>';
    return;
  }
  list.innerHTML = rows.map(r => `
    <label class="recipient-item">
      <input type="checkbox" value="${r.key}">
      <span>
        <strong>${escapeHtml(r.name)}</strong>
        <small>${escapeHtml(r.subtitle || '')}</small>
      </span>
      <em>${escapeHtml(r.group || '')}</em>
    </label>`).join('');
}

async function createConversation() {
  const participants = [...document.querySelectorAll('#recipient-list input:checked')].map(i => i.value);
  const payload = {
    title: document.getElementById('new-title').value.trim(),
    type: document.getElementById('new-type').value,
    participants
  };
  const data = await apiPost('/messages.php?action=create', payload);
  if (data.success) {
    closeModal('modal-compose');
    document.getElementById('new-title').value = '';
    await loadConversations();
    openConversation(data.data.id);
  } else showToast(data.message || 'Could not create chat', 'error');
}

function escapeHtml(v) {
  return String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
}

document.getElementById('chat-search').addEventListener('input', renderConversations);
document.getElementById('recipient-search').addEventListener('input', renderRecipients);
document.getElementById('message-body').addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});
loadConversations();
</script>
<?php
}
?>
