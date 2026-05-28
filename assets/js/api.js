/* ─── API helper ───────────────────────────────── */
const API = {
  async request(url, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw { status: res.status, message: data.error || 'Request failed', data };
    return data;
  },
  get:    (url)         => API.request(url, 'GET'),
  post:   (url, body)   => API.request(url, 'POST', body),
  put:    (url, body)   => API.request(url, 'PUT', body),
  patch:  (url, body)   => API.request(url, 'PATCH', body),
  delete: (url)         => API.request(url, 'DELETE'),
};

/* ─── Toast ─────────────────────────────────────── */
function showToast(message, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
    document.body.appendChild(container);
  }
  const t = document.createElement('div');
  const colors = { info: '#6366f1', success: '#10b981', error: '#ef4444', warning: '#f59e0b' };
  t.style.cssText = `
    padding:12px 18px;
    background:#141930;
    border:1px solid ${colors[type] || colors.info}40;
    border-left:3px solid ${colors[type] || colors.info};
    border-radius:10px;
    color:#f1f5f9;
    font-size:0.875rem;
    box-shadow:0 4px 20px rgba(0,0,0,0.5);
    animation:slideInRight 0.3s ease;
    max-width:340px;
    cursor:pointer;
  `;
  t.innerHTML = `<span style="color:${colors[type]};margin-right:8px;">${type === 'success' ? '✓' : type === 'error' ? '✗' : type === 'warning' ? '⚠' : 'ℹ'}</span>${message}`;
  container.appendChild(t);
  t.addEventListener('click', () => t.remove());
  setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.3s'; setTimeout(() => t.remove(), 300); }, 4000);
}

/* ─── Tab System ─────────────────────────────────── */
function initTabs() {
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const parent = btn.closest('[data-tabs]') || btn.parentElement.parentElement;
      const target = btn.dataset.tab;
      parent.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      parent.querySelectorAll('.tab-panel').forEach(p => {
        p.classList.toggle('active', p.id === target);
      });
    });
  });
}

/* ─── Modal System ───────────────────────────────── */
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
  if (e.target.classList.contains('modal-close')) {
    e.target.closest('.modal-overlay')?.classList.remove('open');
  }
});

/* ─── Notifications ──────────────────────────────── */
async function loadNotifications() {
  try {
    const data = await API.get('/api/notifications.php');
    const badge = document.querySelector('.notif-badge');
    if (badge) {
      badge.textContent = data.unread_count;
      badge.style.display = data.unread_count > 0 ? 'flex' : 'none';
    }
    const list = document.querySelector('.notif-list');
    if (list) {
      list.innerHTML = '';
      if (!data.notifications?.length) {
        list.innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-muted);font-size:0.85rem;">No notifications</div>';
        return;
      }
      data.notifications.forEach(n => {
        const div = document.createElement('div');
        div.className = `notif-item ${n.is_read ? '' : 'unread'}`;
        div.innerHTML = `
          <div class="notif-item-title">${n.title}</div>
          <div class="notif-item-msg">${n.message}</div>
          <div class="notif-item-time">${timeAgo(n.created_at)}</div>
        `;
        list.appendChild(div);
      });
    }
  } catch (_) {}
}

function timeAgo(dateStr) {
  const d = new Date(dateStr); const now = new Date();
  const diff = Math.round((now - d) / 1000);
  if (diff < 60) return 'just now';
  if (diff < 3600) return Math.floor(diff/60) + 'm ago';
  if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
  return Math.floor(diff/86400) + 'd ago';
}

/* ─── Utility ────────────────────────────────────── */
function el(id) { return document.getElementById(id); }
function formatCurrency(lpa) { return lpa ? `₹${lpa} LPA` : 'Not disclosed'; }
function formatDate(d) { return d ? new Date(d).toLocaleDateString('en-IN', {day:'2-digit',month:'short',year:'numeric'}) : '—'; }
function initials(name) { return name?.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2) || '?'; }

// Inject slideInRight keyframe
const style = document.createElement('style');
style.textContent = `@keyframes slideInRight { from{opacity:0;transform:translateX(30px)} to{opacity:1;transform:translateX(0)} }`;
document.head.appendChild(style);
