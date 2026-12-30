const API_BASE = (() => {
  const p = window.location.pathname;
  const adminIdx = p.indexOf('/admin/');
  if (adminIdx !== -1) return p.slice(0, adminIdx) + '/api';

  const dir = p.endsWith('/') ? p.slice(0, -1) : p.slice(0, p.lastIndexOf('/'));
  return (dir || '') + '/api';
})();

const PHP_FORMAT = new Intl.NumberFormat('en-PH', {
  style: 'currency',
  currency: 'PHP',
  minimumFractionDigits: 2,
});

function formatDatePH(dateStr) {
  if (!dateStr) return '';
  const normalized = String(dateStr).replace(' ', 'T');
  const d = new Date(normalized);
  if (Number.isNaN(d.getTime())) return String(dateStr);
  return d.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: 'Asia/Manila',
  });
}

function formatPHP(amount) {
  const num = Number(amount || 0);
  return PHP_FORMAT.format(num);
}

function showToast(msg, type = 'dark') {
  if (typeof Toastify === 'function') {
    const bg = type === 'error' ? '#8B0000' : type === 'success' ? '#000000' : '#333333';
    Toastify({
      text: msg,
      duration: 3000,
      gravity: 'top',
      position: 'right',
      style: { background: bg, color: '#FFFFFF', borderLeft: '3px solid #C9A962' },
    }).showToast();
  } else {
    alert(msg);
  }
}

async function apiRequest(endpoint, options = {}) {
  const clean = endpoint.startsWith('/') ? endpoint : '/' + endpoint;
  const url = API_BASE + clean;
  const cfg = Object.assign(
    {
      credentials: 'same-origin',
      headers: Object.assign({ 'Content-Type': 'application/json' }, TB_CSRF_TOKEN ? { 'X-CSRF-Token': TB_CSRF_TOKEN } : {}),
    },
    options
  );
  if (cfg.body && typeof cfg.body === 'object') {
    cfg.body = JSON.stringify(cfg.body);
  }
  const res = await fetch(url, cfg);
  const responseText = await res.text();
  const contentType = res.headers.get('Content-Type') || '';
  let json;
  try {
    json = JSON.parse(responseText);
  } catch (_) {
    const err = new Error(`Invalid server response from ${url} (HTTP ${res.status}${contentType ? `, ${contentType}` : ''})`);
    err.status = res.status;
    err.contentType = contentType;
    err.responseText = responseText.slice(0, 500);
    throw err;
  }
  if (!res.ok) {
    const err = new Error(json.message || 'Request failed');
    err.status = res.status;
    err.payload = json;
    throw err;
  }
  return json;
}

function initDarkMode() {
  const saved = localStorage.getItem('tb_dark') === '1';
  if (saved) document.body.classList.add('dark-mode');
  document.querySelectorAll('[data-toggle-dark]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.body.classList.toggle('dark-mode');
      localStorage.setItem('tb_dark', document.body.classList.contains('dark-mode') ? '1' : '0');
    });
  });
}

function renderNavbar(activePage = '') {
  const el = document.getElementById('site-navbar');
  if (!el) return;
  const cachedCount = Number(localStorage.getItem('tb_cart_count') || 0);
  el.innerHTML = `
    <div class="promo-bar text-center">Free Shipping on Orders Over ₱2,000 • Official Philippine Warranty</div>
    <nav class="navbar navbar-expand-lg navbar-tb">
      <div class="container">
        <a class="brand-logo" href="index.html">TECH<span>BUZZ</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#tbNav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="tbNav">
          <ul class="navbar-nav mx-auto gap-3">
            <li class="nav-item"><a class="nav-link-tb ${activePage === 'home' ? 'fw-bold' : ''}" href="index.html">Home</a></li>
            <li class="nav-item"><a class="nav-link-tb ${activePage === 'shop' ? 'fw-bold' : ''}" href="shop.html">Shop</a></li>
            <li class="nav-item"><a class="nav-link-tb" href="shop.html?category=smartphones">Categories</a></li>
            <li class="nav-item"><a class="nav-link-tb" href="index.html#contact">Contact</a></li>
          </ul>
          <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-tb-outline" data-toggle-dark title="Toggle Dark Mode"><i class="fa-solid fa-moon"></i></button>
            <a class="nav-link-tb" href="account.html"><i class="fa-regular fa-user"></i></a>
            <a class="btn-tb-outline position-relative text-decoration-none" href="cart.html">
              <i class="fa-solid fa-bag-shopping"></i>
              <span class="badge badge-gold ms-1" id="cart-count-badge">${cachedCount}</span>
            </a>
          </div>
        </div>
      </div>
    </nav>
  `;
  initDarkMode();
}

function renderFooter() {
  const el = document.getElementById('site-footer');
  if (!el) return;
  el.innerHTML = `
    <footer class="footer-tb" id="contact">
      <div class="container">
        <div class="row g-4">
          <div class="col-md-4">
            <div class="brand-logo text-white mb-2">TECH<span>BUZZ</span></div>
            <p class="text-secondary small">Premium Tech, Buzz-Worthy Prices. Authorized electronics retailer serving Metro Manila, Cebu, Davao, and nationwide.</p>
          </div>
          <div class="col-md-4" id="about">
            <h6 class="text-uppercase mb-3" style="color:#C9A962;">Contact</h6>
            <p class="small text-secondary mb-1">Paseo Toby Ronald, Canduman, Mandaue City</p>
            <p class="small text-secondary mb-1">+63 9752575481 • support-haven@techbuzz.ph</p>
            <a href="admin/login.html" class="small">Admin Portal</a>
          </div>
          <div class="col-md-4">
            <h6 class="text-uppercase mb-3" style="color:#C9A962;">Payments & Social</h6>
            <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
              <span class="badge bg-dark border border-secondary d-inline-flex align-items-center gap-1 py-2 px-2">
                <img src="https://cdn-icons-png.flaticon.com/512/2897/2897832.png" alt="COD" style="width:16px;height:16px;object-fit:contain;filter:brightness(0) invert(1);">
                <span>COD</span>
              </span>
              <span class="badge bg-dark border border-secondary d-inline-flex align-items-center gap-1 py-2 px-2">
                <img src="https://images.seeklogo.com/logo-png/38/1/gcash-logo-png_seeklogo-383190.png" alt="GCash" style="height:16px;width:auto;object-fit:contain;">
                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQgS_s85BlFGz9_HjgPOaJfGolvk3iiDjo7enFve5ymxafciPAhC-FIVBI&s=10" alt="Maya" style="height:16px;width:auto;object-fit:contain;border-radius:2px;">
                <span>GCash / Maya</span>
              </span>
              <span class="badge bg-dark border border-secondary d-inline-flex align-items-center gap-1 py-2 px-2">
                <img src="https://www.freeiconspng.com/uploads/bank-icon-5.png" alt="Bank Transfer" style="width:16px;height:16px;object-fit:contain;filter:brightness(0) invert(1);">
                <span>Bank Transfer</span>
              </span>
            </div>
            <div class="d-flex gap-3 fs-5">
              <a href="#"><i class="fa-brands fa-facebook"></i></a>
              <a href="#"><i class="fa-brands fa-instagram"></i></a>
              <a href="#"><i class="fa-brands fa-tiktok"></i></a>
            </div>
          </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="text-center small text-secondary">© 2026 TechBuzz Philippines. All rights reserved.</div>
      </div>
    </footer>
  `;
}

let TB_CSRF_TOKEN = '';
let TB_MAPS_KEY = '';

async function initAppConfig() {
  const config = window.APP_CONFIG || {};
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const metaToken = csrfMeta?.content || '';

  TB_CSRF_TOKEN =
    config.csrf_token ||
    (metaToken.includes('<?') ? '' : metaToken) ||
    localStorage.getItem('tb_csrf_token') ||
    '';
  if (!TB_MAPS_KEY) {
    TB_MAPS_KEY = config.google_maps_api_key || '';
  }
  if (!TB_MAPS_KEY) {
    try {
      const res = await fetch(API_BASE + '/config/maps.php', { credentials: 'same-origin' });
      if (res.ok) {
        const payload = await res.json();
        const serverConfig = payload?.data || {};
        TB_MAPS_KEY = serverConfig.google_maps_api_key || config.google_maps_api_key || '';
        window.APP_CONFIG = Object.assign({}, window.APP_CONFIG || {}, serverConfig);
      } else {
        TB_MAPS_KEY = config.google_maps_api_key || '';
      }
    } catch (_) {
      TB_MAPS_KEY = config.google_maps_api_key || '';
    }
  }
}

const TB_GMAPS_CALLBACKS = [];

async function loadGoogleMaps(callbackName) {
  if (callbackName && !TB_GMAPS_CALLBACKS.includes(callbackName)) {
    TB_GMAPS_CALLBACKS.push(callbackName);
  }
  if (window.google && window.google.maps && window.google.maps.places) {
    if (typeof window[callbackName] === 'function') window[callbackName]();
    return;
  }
  if (!TB_MAPS_KEY) {
    await initAppConfig();
  }
  if (!TB_MAPS_KEY) {
    console.warn('Google Maps API key is empty; check /api/config/maps.php');
    const el = document.getElementById('cust-map');
    if (el) el.innerHTML = '<div class="p-3 small text-muted">Google Maps API key is not configured.</div>';
    return;
  }
  if (document.getElementById('gmaps-script')) return;

  window.__tbMapsReady = () => {
    while (TB_GMAPS_CALLBACKS.length) {
      const cb = TB_GMAPS_CALLBACKS.shift();
      if (typeof window[cb] === 'function') window[cb]();
    }
  };

  const s = document.createElement('script');
  s.id = 'gmaps-script';
  s.async = true;
  s.defer = true;
  s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(TB_MAPS_KEY)}&libraries=places&callback=__tbMapsReady`;
  s.onerror = () => {
    s.remove();
    console.error('Failed to load Google Maps script. Check API key restrictions and Places/Maps JavaScript API access.');
    const el = document.getElementById('cust-map');
    if (el) el.innerHTML = '<div class="p-3 small text-muted">Google Maps could not load. Check the API key and browser restrictions.</div>';
  };
  document.head.appendChild(s);
}

let locateInFlight = false;
let locateSeq = 0;

function setLocateButtonState(btn, disabled) {
  if (!btn) return;
  btn.disabled = disabled;
  btn.classList.toggle('opacity-50', disabled);
}

async function requestUserLocation() {
  const status = document.getElementById('pin-status');
  const btn = document.getElementById('btn-locate-me');

  if (locateInFlight) return;
  if (!navigator.geolocation) {
    if (status) status.textContent = 'Geolocation is not supported by this browser.';
    showToast('Geolocation is not supported.', 'error');
    return;
  }

  if (navigator.permissions?.query) {
    try {
      const perm = await navigator.permissions.query({ name: 'geolocation' });
      if (perm.state === 'denied') {
        if (status) {
          status.innerHTML =
            'Location is blocked. Click the <strong>tune/lock icon</strong> in the address bar &rarr; <strong>Site settings</strong> &rarr; <strong>Location: Allow</strong>.';
        }
        showToast('Location permission is blocked in browser settings.', 'error');
        return;
      }
    } catch (_) {}
  }

  const reqId = ++locateSeq;
  locateInFlight = true;
  setLocateButtonState(btn, true);
  if (status) status.textContent = 'Requesting location permission...';

  let gotCoords = false;
  const finish = () => {
    if (reqId !== locateSeq) return;
    locateInFlight = false;
    setLocateButtonState(btn, false);
  };

  navigator.geolocation.getCurrentPosition(
    (pos) => {
      if (reqId !== locateSeq || gotCoords) return;
      gotCoords = true;
      finish();

      const coords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      pendingMapCoords = { ...coords };
      if (custMap) {
        custMap.panTo(coords);
        custMap.setZoom(17);
      }
      if (status) status.textContent = 'Moved to your location. Click Confirm Pin to lock it.';
      showToast('Location found', 'success');
    },
    (err) => {
      if (reqId !== locateSeq || gotCoords) return;
      finish();

      console.warn('[LocateMe] geolocation error:', {
        code: err?.code,
        message: err?.message,
      });

      if (err?.code === 1) {
        if (status) status.textContent = 'Location permission denied. Drag the map to place +.';
        showToast('Location permission denied.', 'error');
      } else if (err?.code === 3) {
        if (status) status.textContent = 'Location request timed out. Drag the map to place +.';
        showToast('Location request timed out.', 'error');
      } else {
        if (status) status.textContent = 'Could not get your location. Drag the map to place +.';
        showToast('Could not get your location.', 'error');
      }
    },
    { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 }
  );
}

const csrfToken =
  window.APP_CONFIG?.csrf_token ||
  localStorage.getItem('tb_csrf_token') ||
  '';

const headers = {
  'Content-Type': 'application/json',
  ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {}),
};

function bindLocateButtonOnce() {
  const currentBtn = document.getElementById('btn-locate-me');
  if (!currentBtn) return;
  const freshBtn = currentBtn.cloneNode(true);
  currentBtn.replaceWith(freshBtn);
  freshBtn.addEventListener('click', requestUserLocation);
}

function ensureLucideIcons() {
  if (!document.getElementById('lucide-cdn-script')) {
    const s = document.createElement('script');
    s.id = 'lucide-cdn-script';
    s.src = 'https://unpkg.com/lucide@latest';
    s.onload = () => { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); };
    document.head.appendChild(s);
  } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
}

function showModerationModal(type, reason, dateStr) {
  const existing = document.getElementById('tb-moderation-backdrop');
  if (existing) existing.remove();

  const isBan = type === 'banned' || type === 'ban';
  const title = isBan ? 'You are banned' : 'Account Warning';
  const safeReason = (reason || 'No reason provided.').replace(/</g, '<').replace(/>/g, '>');
  const formattedDate = formatDatePH(dateStr) || formatDatePH(new Date().toISOString());
  const safeDate = formattedDate.replace(/</g, '<');

  const backdrop = document.createElement('div');
  backdrop.id = 'tb-moderation-backdrop';
  backdrop.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.72);z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px;';
  backdrop.innerHTML = `
    <div style="background:#FFFFFF;color:#1A1A1A;border-radius:12px;max-width:440px;width:100%;padding:28px;box-shadow:0 20px 50px rgba(0,0,0,0.45);border-top:4px solid ${isBan ? '#B91C1C' : '#C9A962'};">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i data-lucide="${isBan ? 'shield-ban' : 'alert-triangle'}" style="color:${isBan ? '#B91C1C' : '#B45309'};"></i>
        <h4 class="mb-0 fw-bold">${title}</h4>
      </div>
      <p class="small text-muted mb-3">Moderation notice from TechBuzz administration.</p>
      <div class="mb-2"><span class="fw-semibold">Reason:</span> <span>${safeReason}</span></div>
      <div class="mb-4"><span class="fw-semibold">Date:</span> <span>${safeDate}</span></div>
      <div class="d-flex justify-content-end">
        ${isBan
          ? '<button type="button" id="tb-mod-logout-btn" class="btn btn-danger px-4">Logout</button>'
          : '<button type="button" id="tb-mod-close-btn" class="btn btn-dark px-4">Close</button>'
        }
      </div>
    </div>
  `;
  document.body.appendChild(backdrop);
  ensureLucideIcons();

  if (isBan) {
    document.getElementById('tb-mod-logout-btn').addEventListener('click', async () => {
      try { await apiRequest('/customer/logout.php', { method: 'POST' }); } catch (_) {}
      window.location.href = 'account.html';
    });
  } else {
    document.getElementById('tb-mod-close-btn').addEventListener('click', async () => {
      try { await apiRequest('/customer/profile.php', { method: 'POST', body: { action: 'ack_warning' } }); } catch (_) {}
      backdrop.remove();
    });
  }
}

async function checkCustomerModerationGate() {
  try {
    await initAppConfig();
    const res = await apiRequest('/customer/profile.php');
    const d = res.data || {};
    if (!d.loggedIn) return;
    const mod = d.moderation || {};
    if (mod.status === 'banned') {
      document.querySelectorAll('button, input, select, textarea, a.btn-tb, a.btn-tb-outline').forEach((el) => {
        if (el.closest('#tb-moderation-backdrop')) return;
        if (el.tagName === 'A') {
          el.addEventListener('click', (ev) => { ev.preventDefault(); showModerationModal('banned', mod.reason, mod.date); }, true);
        } else {
          el.disabled = true;
        }
      });
      showModerationModal('banned', mod.reason, mod.date);
    } else if (mod.status === 'warned' && Number(mod.warning_acknowledged || 0) === 0) {
      showModerationModal('warned', mod.reason, mod.date);
    }
  } catch (_) {}
}