async function guardAdminSession() {
  try {
    const res = await apiRequest('/auth/session.php');
    if (!res.data?.loggedIn) {
      window.location.href = 'login.html';
      return false;
    }
    const userEl = document.getElementById('admin-username');
    if (userEl) userEl.textContent = res.data.username || 'admin';
    return true;
  } catch (_) {
    window.location.href = 'login.html';
    return false;
  }
}

async function adminLogout() {
  await apiRequest('/auth/logout.php', { method: 'POST' });
  window.location.href = 'login.html';
}

function toggleAdminDrawer(forceState) {
  const sidebar = document.getElementById('admin-sidebar');
  const backdrop = document.getElementById('admin-backdrop');
  if (!sidebar || !backdrop) return;
  const shouldOpen = typeof forceState === 'boolean' ? forceState : !sidebar.classList.contains('open');
  sidebar.classList.toggle('open', shouldOpen);
  backdrop.classList.toggle('show', shouldOpen);
}

function renderAdminSidebar(active) {
  const el = document.getElementById('admin-sidebar');
  if (!el) return;

  if (!document.getElementById('admin-mobile-bar')) {
    const bar = document.createElement('header');
    bar.id = 'admin-mobile-bar';
    bar.className = 'admin-mobile-bar d-lg-none';
    bar.innerHTML = `
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-light" id="admin-menu-btn" aria-label="Toggle navigation">
          <i class="fa-solid fa-bars"></i>
        </button>
        <span class="brand-logo text-white fs-6 mb-0">TECH<span>BUZZ</span></span>
      </div>
      <span class="small text-uppercase" style="color:#C9A962;letter-spacing:0.08em;">${active || 'Admin'}</span>
    `;
    document.body.insertBefore(bar, document.body.firstChild);
    document.getElementById('admin-menu-btn').addEventListener('click', () => toggleAdminDrawer());
  }

  if (!document.getElementById('admin-backdrop')) {
    const backdrop = document.createElement('div');
    backdrop.id = 'admin-backdrop';
    backdrop.className = 'admin-backdrop';
    backdrop.addEventListener('click', () => toggleAdminDrawer(false));
    document.body.insertBefore(backdrop, el.nextSibling);
  }

  const links = [
    { key: 'dashboard', label: 'Dashboard', href: 'dashboard.html', icon: 'fa-gauge' },
    { key: 'products', label: 'Products', href: 'products.html', icon: 'fa-box' },
    { key: 'categories', label: 'Categories', href: 'categories.html', icon: 'fa-tags' },
    { key: 'orders', label: 'Orders', href: 'orders.html', icon: 'fa-receipt' },
    { key: 'customers', label: 'Customers', href: 'customers.html', icon: 'fa-users' },
  ];
  el.innerHTML = `
    <div class="d-flex align-items-center justify-content-between mb-4">
      <div>
        <div class="brand-logo text-white">TECH<span>BUZZ</span></div>
        <div class="small text-secondary mt-1">Admin Portal</div>
      </div>
      <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" aria-label="Close menu" onclick="toggleAdminDrawer(false)">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <nav class="nav flex-column">
      ${links.map(l => `<a class="nav-link ${active === l.key ? 'active' : ''}" href="${l.href}" onclick="toggleAdminDrawer(false)"><i class="fa-solid ${l.icon} me-2"></i>${l.label}</a>`).join('')}
    </nav>
    <hr class="border-secondary my-4">
    <div class="small text-secondary mb-2">Signed in: <span id="admin-username" class="text-white">admin</span></div>
    <button class="btn btn-sm btn-outline-light w-100" onclick="adminLogout()">Logout</button>
  `;
}

function statusBadge(status) {
  const map = {
    Pending: 'bg-warning text-dark',
    Confirmed: 'bg-info text-dark',
    Preparing: 'bg-primary',
    Shipped: 'bg-dark',
    Completed: 'bg-success',
    Cancelled: 'bg-danger',
  };
  return `<span class="badge ${map[status] || 'bg-secondary'}">${status}</span>`;
}
