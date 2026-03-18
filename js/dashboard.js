// ============================================================
//  SOLDYMEG — dashboard.js
//  Panel Administrativo completo
// ============================================================

const API = '../backend/api'; // ruta relativa desde admin/
let currentCotizacionId = null;
let authToken = null;

// ── Auth ─────────────────────────────────────────────────────
function getToken() {
  return localStorage.getItem('smg_token') || sessionStorage.getItem('smg_token');
}

function getUser() {
  const raw = localStorage.getItem('smg_user') || sessionStorage.getItem('smg_user');
  try { return raw ? JSON.parse(raw) : null; } catch { return null; }
}

function authHeaders() {
  return { 'Content-Type': 'application/json', 'Authorization': `Bearer ${getToken()}` };
}

async function checkAuth() {
  const token = getToken();
  if (!token) { window.location.href = 'login.html'; return; }
  // Mostrar info del usuario
  const user = getUser();
  if (user) {
    document.getElementById('user-name').textContent   = user.nombre || 'Admin';
    document.getElementById('user-role').textContent   = user.rol    || '';
    document.getElementById('topbar-username').textContent = user.nombre?.split(' ')[0] || 'Admin';
    document.getElementById('user-avatar').textContent = (user.nombre || 'A')[0].toUpperCase();
  }
}

// ── Logout ───────────────────────────────────────────────────
document.getElementById('logout-btn').addEventListener('click', async () => {
  try {
    await fetch(`${API}/auth.php`, { method: 'DELETE', headers: authHeaders() });
  } catch {}
  localStorage.removeItem('smg_token'); localStorage.removeItem('smg_user');
  sessionStorage.removeItem('smg_token'); sessionStorage.removeItem('smg_user');
  window.location.href = 'login.html';
});

// ── Clock ────────────────────────────────────────────────────
function updateClock() {
  const now = new Date();
  const h = String(now.getHours()).padStart(2,'0');
  const m = String(now.getMinutes()).padStart(2,'0');
  document.getElementById('topbarTime').textContent = `${h}:${m}`;
}
setInterval(updateClock, 1000);
updateClock();

// ── Toast ────────────────────────────────────────────────────
function showToast(msg, type = 'info') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = `toast show ${type}`;
  setTimeout(() => { t.className = 'toast'; }, 3500);
}

// ── Navigation ───────────────────────────────────────────────
const breadcrumbs = {
  'dashboard':'Dashboard','cotizaciones':'Cotizaciones','clientes':'Clientes',
  'visitas':'Analítica','contenido-hero':'Hero / Inicio','contenido-servicios':'Servicios',
  'contenido-nosotros':'Nosotros','contenido-proceso':'Proceso','contenido-contacto':'Contacto',
  'galeria':'Galería'
};

function navigateTo(section) {
  // Hide all panes
  document.querySelectorAll('.section-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

  const pane = document.getElementById(`pane-${section}`);
  if (pane) pane.classList.add('active');

  const navItem = document.querySelector(`[data-section="${section}"]`);
  if (navItem) navItem.classList.add('active');

  document.getElementById('breadcrumbCurrent').textContent = breadcrumbs[section] || section;

  // Load data for section
  const loaders = {
    'dashboard':          loadDashboard,
    'cotizaciones':       loadCotizaciones,
    'clientes':           loadClientes,
    'visitas':            loadVisitas,
    'contenido-hero':     () => loadContenidoEditor('hero'),
    'contenido-servicios':() => loadContenidoEditor('servicios'),
    'contenido-nosotros': () => loadContenidoEditor('nosotros'),
    'contenido-proceso':  () => loadContenidoEditor('proceso'),
    'contenido-contacto': () => loadContenidoEditor('contacto'),
    'galeria':            loadGaleria,
  };
  if (loaders[section]) loaders[section]();
}

// Nav clicks
document.querySelectorAll('.nav-item').forEach(item => {
  item.addEventListener('click', e => {
    e.preventDefault();
    const section = item.dataset.section;
    if (section) navigateTo(section);
    // Close mobile sidebar
    document.getElementById('sidebar').classList.remove('mobile-open');
  });
});

// Dashboard card link
document.querySelectorAll('.dash-card-link').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    navigateTo(link.dataset.section);
  });
});

// Sidebar collapse toggle
document.getElementById('sidebarToggle').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('collapsed');
  document.getElementById('mainWrap').classList.toggle('sidebar-collapsed');
});

// Mobile menu
document.getElementById('mobileMenuBtn').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('mobile-open');
});

// ── API helper ───────────────────────────────────────────────
async function apiFetch(endpoint, opts = {}) {
  try {
    const res = await fetch(`${API}/${endpoint}`, {
      headers: authHeaders(),
      ...opts
    });
    return await res.json();
  } catch {
    return { success: false, error: 'Error de conexión' };
  }
}

// ── DASHBOARD ────────────────────────────────────────────────
async function loadDashboard() {
  // Cotizaciones totales
  const cots = await apiFetch('cotizaciones.php?limit=5');
  if (cots.success && cots.data) {
    document.getElementById('kpi-cotizaciones').textContent = cots.data.length >= 5 ? '5+' : cots.data.length;
    renderRecentTable(cots.data);
  }

  // Cotizaciones nuevas
  const nuevas = await apiFetch('cotizaciones.php?estado=nueva&limit=100');
  if (nuevas.success) {
    const n = (nuevas.data || []).length;
    document.getElementById('kpi-cot-nuevas').textContent = `${n} nuevas`;
    document.getElementById('kpi-pendientes').textContent = n;
    const badge = document.getElementById('badge-cotizaciones');
    if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
  }

  // Clientes
  const clients = await apiFetch('clientes.php?limit=1');
  // Count via listing
  const allClients = await apiFetch('clientes.php?limit=999');
  if (allClients.success) {
    document.getElementById('kpi-clientes').textContent = (allClients.data || []).length;
  }

  // Visitas
  const vis = await apiFetch('visitas.php?dias=30');
  if (vis.success && vis.data) {
    document.getElementById('kpi-visitas').textContent = vis.data.totales?.total_visitas || 0;
    renderDeviceChart(vis.data.dispositivos || []);
  }
}

function renderRecentTable(rows) {
  const tbody = document.getElementById('recentBody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="table-empty">Sin cotizaciones aún</td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r => `
    <tr>
      <td style="color:var(--text-muted)">#${r.id}</td>
      <td>${escHtml(r.nombre)}</td>
      <td style="font-size:12px;color:var(--text-muted)">${formatServicio(r.servicio)}</td>
      <td><span class="status-badge status--${r.estado}">${r.estado?.replace('_',' ')}</span></td>
      <td style="color:var(--text-muted);font-size:12px">${formatDate(r.creado_en)}</td>
    </tr>`).join('');
}

function renderDeviceChart(data) {
  const container = document.getElementById('deviceBars');
  if (!data.length) { container.innerHTML = '<div class="chart-loading">Sin datos</div>'; return; }
  const total = data.reduce((s, d) => s + parseInt(d.visitas), 0) || 1;
  container.innerHTML = data.map(d => {
    const pct = Math.round(parseInt(d.visitas) / total * 100);
    return `
      <div class="device-row">
        <span class="device-label">${d.dispositivo}</span>
        <div class="device-track">
          <div class="device-progress progress--${d.dispositivo}" style="width:${pct}%"></div>
        </div>
        <span class="device-pct">${pct}%</span>
      </div>`;
  }).join('');
}

// ── COTIZACIONES ─────────────────────────────────────────────
async function loadCotizaciones() {
  const estado = document.getElementById('filterEstado')?.value || '';
  const url = estado ? `cotizaciones.php?estado=${estado}&limit=100` : 'cotizaciones.php?limit=100';
  const res = await apiFetch(url);
  const tbody = document.getElementById('cotizacionesBody');
  if (!res.success || !res.data?.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="table-empty">Sin cotizaciones</td></tr>'; return;
  }
  tbody.innerHTML = res.data.map(r => `
    <tr>
      <td style="color:var(--text-muted)">#${r.id}</td>
      <td><strong>${escHtml(r.nombre)}</strong><br><span style="color:var(--text-muted);font-size:11px">${escHtml(r.email)}</span></td>
      <td style="color:var(--text-muted)">${escHtml(r.empresa||'—')}</td>
      <td style="font-size:12px">${formatServicio(r.servicio)}</td>
      <td style="font-size:12px;color:var(--text-muted)">${formatPresupuesto(r.presupuesto)}</td>
      <td><span class="status-badge status--${r.estado}">${r.estado?.replace('_',' ')}</span></td>
      <td style="color:var(--text-muted);font-size:12px">${formatDate(r.creado_en)}</td>
      <td><button class="btn-ver" onclick="openCotizacion(${r.id})">Ver</button></td>
    </tr>`).join('');
}

async function openCotizacion(id) {
  currentCotizacionId = id;
  document.getElementById('modalOverlay').style.display = 'flex';
  document.getElementById('modalBody').innerHTML = '<div class="chart-loading">Cargando...</div>';

  const res = await apiFetch(`cotizaciones.php?id=${id}`);
  if (!res.success || !res.data) {
    document.getElementById('modalBody').innerHTML = '<p style="color:var(--red)">Error al cargar</p>'; return;
  }
  const d = res.data;
  document.getElementById('modalEstado').value = d.estado || 'nueva';
  document.getElementById('modalNotas').value  = d.notas_internas || '';
  document.getElementById('modalBody').innerHTML = `
    <div class="modal-detail-grid">
      <div class="modal-field"><span class="modal-field-label">Cliente</span><span class="modal-field-value">${escHtml(d.nombre)}</span></div>
      <div class="modal-field"><span class="modal-field-label">Email</span><span class="modal-field-value">${escHtml(d.email)}</span></div>
      <div class="modal-field"><span class="modal-field-label">Teléfono</span><span class="modal-field-value">${escHtml(d.telefono||'—')}</span></div>
      <div class="modal-field"><span class="modal-field-label">Empresa</span><span class="modal-field-value">${escHtml(d.empresa||'—')}</span></div>
      <div class="modal-field"><span class="modal-field-label">Servicio</span><span class="modal-field-value">${formatServicio(d.servicio)}</span></div>
      <div class="modal-field"><span class="modal-field-label">Presupuesto</span><span class="modal-field-value">${formatPresupuesto(d.presupuesto)}</span></div>
      <div class="modal-field"><span class="modal-field-label">IP Origen</span><span class="modal-field-value" style="font-size:11px;color:var(--text-muted)">${escHtml(d.ip_origen||'—')}</span></div>
      <div class="modal-field"><span class="modal-field-label">Fecha</span><span class="modal-field-value">${formatDate(d.creado_en)}</span></div>
    </div>
    <div class="modal-field" style="margin-bottom:0"><span class="modal-field-label">Descripción del Proyecto</span></div>
    <div class="modal-desc">${escHtml(d.descripcion)}</div>`;
}

async function saveCotizacion() {
  if (!currentCotizacionId) return;
  const estado = document.getElementById('modalEstado').value;
  const notas  = document.getElementById('modalNotas').value;
  const res = await apiFetch(`cotizaciones.php?id=${currentCotizacionId}`, {
    method: 'PUT',
    body: JSON.stringify({ estado, notas_internas: notas })
  });
  if (res.success) {
    showToast('Cotización actualizada', 'success');
    closeModal();
    loadCotizaciones();
    loadDashboard();
  } else {
    showToast(res.error || 'Error al guardar', 'error');
  }
}

function closeModal() {
  document.getElementById('modalOverlay').style.display = 'none';
  currentCotizacionId = null;
}

document.getElementById('modalOverlay').addEventListener('click', e => {
  if (e.target === document.getElementById('modalOverlay')) closeModal();
});

// ── CLIENTES ─────────────────────────────────────────────────
async function loadClientes(q = '') {
  const url = q ? `clientes.php?q=${encodeURIComponent(q)}&limit=100` : 'clientes.php?limit=100';
  const res = await apiFetch(url);
  const tbody = document.getElementById('clientesBody');
  if (!res.success || !res.data?.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="table-empty">Sin clientes registrados</td></tr>'; return;
  }
  tbody.innerHTML = res.data.map(c => `
    <tr>
      <td style="color:var(--text-muted)">#${c.id}</td>
      <td><strong>${escHtml(c.nombre)}</strong></td>
      <td>${escHtml(c.empresa||'—')}</td>
      <td style="font-size:12px">${escHtml(c.email)}</td>
      <td style="font-size:12px;color:var(--text-muted)">${escHtml(c.telefono||'—')}</td>
      <td style="color:var(--text-muted)">${escHtml(c.ciudad||'—')}</td>
      <td style="text-align:center"><span style="font-family:'Bebas Neue';font-size:20px;color:var(--accent-bright)">${c.total_cotizaciones||0}</span></td>
      <td style="color:var(--text-muted);font-size:12px">${formatDate(c.creado_en)}</td>
    </tr>`).join('');
}

let searchTimer;
function searchClientes() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    loadClientes(document.getElementById('searchClientes').value.trim());
  }, 350);
}

// ── VISITAS ──────────────────────────────────────────────────
async function loadVisitas() {
  const dias = document.getElementById('visitasDias')?.value || 30;
  const res = await apiFetch(`visitas.php?dias=${dias}`);
  if (!res.success || !res.data) return;
  const d = res.data;

  document.getElementById('vis-total').textContent    = d.totales?.total_visitas    || 0;
  document.getElementById('vis-unicos').textContent   = d.totales?.visitantes_unicos|| 0;
  document.getElementById('vis-sesiones').textContent = d.totales?.sesiones         || 0;

  renderBarChart(d.por_dia || []);
  renderPaginasTop(d.paginas_top || []);

  const devContainer = document.querySelector('#pane-visitas .dash-card:first-child .device-chart');
}

function renderBarChart(data) {
  const container = document.getElementById('visBarChart');
  if (!data.length) { container.innerHTML = '<div class="chart-loading">Sin datos</div>'; return; }
  const max = Math.max(...data.map(d => parseInt(d.visitas))) || 1;
  container.innerHTML = data.map(d => {
    const h = Math.max(4, Math.round(parseInt(d.visitas) / max * 140));
    const lbl = d.dia?.slice(5) || '';
    return `<div class="bar-col">
      <div class="bar-fill" style="height:${h}px" title="${d.visitas} visitas el ${d.dia}"></div>
      <span class="bar-label">${lbl}</span>
    </div>`;
  }).join('');
}

function renderPaginasTop(data) {
  const container = document.getElementById('paginasTop');
  if (!data.length) { container.innerHTML = '<div class="chart-loading">Sin datos</div>'; return; }
  container.innerHTML = data.map(p => `
    <div class="page-row">
      <span class="page-url">${escHtml(p.pagina)}</span>
      <span class="page-count">${p.visitas}</span>
    </div>`).join('');
}

// ── EDITOR DE CONTENIDO ──────────────────────────────────────
async function loadContenidoEditor(seccion) {
  const res = await apiFetch(`contenido.php?seccion=${seccion}`);
  if (!res.success) { showToast('Error cargando contenido', 'error'); return; }
  const data = res.data;

  if (seccion === 'hero')     renderHeroEditor(data);
  if (seccion === 'nosotros') renderNosotrosEditor(data);
  if (seccion === 'contacto') renderContactoEditor(data);
  if (seccion === 'servicios')renderServiciosEditor(data);
  if (seccion === 'proceso')  renderProcesoEditor(data);
}

function makeField(label, name, value, textarea = false) {
  const tag = textarea
    ? `<textarea name="${name}" rows="3">${escHtml(value||'')}</textarea>`
    : `<input type="text" name="${name}" value="${escAttr(value||'')}">`;
  return `<div class="editor-field"><label>${label}</label>${tag}</div>`;
}

function renderHeroEditor(d) {
  if (!d) return;
  const container = document.getElementById('editor-hero');
  container.innerHTML = `
    <div class="editor-section">
      <div class="editor-section-header">Textos Principales</div>
      <div class="editor-section-body">
        ${makeField('Badge / Etiqueta','badge_texto',d.badge_texto)}
        ${makeField('Título Línea 1','titulo_linea1',d.titulo_linea1)}
        ${makeField('Título Línea 2 (acento)','titulo_linea2',d.titulo_linea2)}
        ${makeField('Subtítulo','subtitulo',d.subtitulo)}
        ${makeField('Descripción','descripcion',d.descripcion,true)}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('hero','editor-hero')">Guardar Cambios</button></div>
    </div>
    <div class="editor-section">
      <div class="editor-section-header">Estadísticas (Hero)</div>
      <div class="editor-section-body">
        ${makeField('Stat 1 — Número','stat1_numero',d.stat1_numero)}
        ${makeField('Stat 1 — Etiqueta','stat1_label',d.stat1_label)}
        ${makeField('Stat 2 — Número','stat2_numero',d.stat2_numero)}
        ${makeField('Stat 2 — Etiqueta','stat2_label',d.stat2_label)}
        ${makeField('Stat 3 — Número','stat3_numero',d.stat3_numero)}
        ${makeField('Stat 3 — Etiqueta','stat3_label',d.stat3_label)}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('hero','editor-hero')">Guardar Cambios</button></div>
    </div>`;
}

function renderNosotrosEditor(d) {
  if (!d) return;
  const container = document.getElementById('editor-nosotros');
  container.innerHTML = `
    <div class="editor-section">
      <div class="editor-section-header">Sección Principal</div>
      <div class="editor-section-body">
        ${makeField('Etiqueta de sección','seccion_label',d.seccion_label)}
        ${makeField('Título Línea 1','titulo_linea1',d.titulo_linea1)}
        ${makeField('Título Línea 2','titulo_linea2',d.titulo_linea2)}
        ${makeField('Descripción','descripcion',d.descripcion,true)}
        ${makeField('Número certificación','cert_numero',d.cert_numero)}
        ${makeField('Etiqueta certificación','cert_label',d.cert_label)}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('nosotros','editor-nosotros')">Guardar Cambios</button></div>
    </div>
    <div class="editor-section">
      <div class="editor-section-header">Características (4 items)</div>
      <div class="editor-section-body">
        ${[1,2,3,4].map(i => `
          <div style="border-bottom:1px solid var(--border);padding-bottom:14px;margin-bottom:14px">
            ${makeField(`Item ${i} — Icono`,`item${i}_icono`,d[`item${i}_icono`])}
            ${makeField(`Item ${i} — Título`,`item${i}_titulo`,d[`item${i}_titulo`])}
            ${makeField(`Item ${i} — Texto`,`item${i}_texto`,d[`item${i}_texto`],true)}
          </div>`).join('')}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('nosotros','editor-nosotros')">Guardar Cambios</button></div>
    </div>`;
}

function renderContactoEditor(d) {
  if (!d) return;
  const container = document.getElementById('editor-contacto');
  container.innerHTML = `
    <div class="editor-section">
      <div class="editor-section-header">CTA / Llamado a la Acción</div>
      <div class="editor-section-body">
        ${makeField('Título Línea 1','cta_titulo1',d.cta_titulo1)}
        ${makeField('Título Línea 2 (acento)','cta_titulo2',d.cta_titulo2)}
        ${makeField('Descripción','cta_descripcion',d.cta_descripcion,true)}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('contacto','editor-contacto')">Guardar Cambios</button></div>
    </div>
    <div class="editor-section">
      <div class="editor-section-header">Datos de Contacto</div>
      <div class="editor-section-body">
        ${makeField('Teléfono principal','telefono',d.telefono)}
        ${makeField('WhatsApp','whatsapp',d.whatsapp)}
        ${makeField('Email','email',d.email)}
        ${makeField('Horario','horario',d.horario)}
        ${makeField('Emergencias','emergencias',d.emergencias)}
        ${makeField('Dirección','direccion',d.direccion,true)}
      </div>
      <div class="editor-save-row"><button class="btn-save" onclick="saveContenido('contacto','editor-contacto')">Guardar Cambios</button></div>
    </div>`;
}

function renderServiciosEditor(data) {
  const container = document.getElementById('editor-servicios');
  if (!data?.length) { container.innerHTML = '<p style="color:var(--text-muted);padding:20px">Sin servicios</p>'; return; }
  container.innerHTML = `<div class="editor-item-grid">` +
    data.map(s => `
      <div class="editor-item-card" id="servicio-card-${s.id}">
        <div class="editor-section-header">${escHtml(s.numero)} — ${escHtml(s.titulo)}</div>
        <div class="editor-section-body">
          ${makeField('Título','titulo',s.titulo)}
          ${makeField('Descripción','descripcion',s.descripcion,true)}
          ${makeField('Tags (separados por coma)','tags',s.tags)}
          ${makeField('Orden','orden',s.orden)}
        </div>
        <div class="editor-save-row">
          <button class="btn-save" onclick="saveServicio(${s.id},'servicio-card-${s.id}')">Guardar</button>
        </div>
      </div>`).join('') +
  `</div>`;
}

function renderProcesoEditor(data) {
  const container = document.getElementById('editor-proceso');
  if (!data?.length) { container.innerHTML = '<p style="color:var(--text-muted);padding:20px">Sin pasos</p>'; return; }
  container.innerHTML = `<div class="editor-item-grid">` +
    data.map(p => `
      <div class="editor-item-card" id="proceso-card-${p.id}">
        <div class="editor-section-header">Paso ${p.numero}</div>
        <div class="editor-section-body">
          ${makeField('Icono (emoji)','icono',p.icono)}
          ${makeField('Título','titulo',p.titulo)}
          ${makeField('Descripción','descripcion',p.descripcion,true)}
          ${makeField('Orden','orden',p.orden)}
        </div>
        <div class="editor-save-row">
          <button class="btn-save" onclick="savePaso(${p.id},'proceso-card-${p.id}')">Guardar</button>
        </div>
      </div>`).join('') +
  `</div>`;
}

// ── Save content ──────────────────────────────────────────────
async function saveContenido(seccion, containerId) {
  const container = document.getElementById(containerId);
  const inputs = container.querySelectorAll('input, textarea');
  const body = {};
  inputs.forEach(inp => { if (inp.name) body[inp.name] = inp.value; });

  const res = await apiFetch(`contenido.php?seccion=${seccion}`, {
    method: 'PUT', body: JSON.stringify(body)
  });
  res.success ? showToast('Contenido guardado ✓', 'success') : showToast(res.error||'Error', 'error');
}

async function saveServicio(id, containerId) {
  const container = document.getElementById(containerId);
  const inputs = container.querySelectorAll('input, textarea');
  const body = { id };
  inputs.forEach(inp => { if (inp.name) body[inp.name] = inp.value; });
  const res = await apiFetch('contenido.php?seccion=servicios', {
    method: 'PUT', body: JSON.stringify(body)
  });
  res.success ? showToast('Servicio guardado ✓','success') : showToast(res.error||'Error','error');
}

async function savePaso(id, containerId) {
  const container = document.getElementById(containerId);
  const inputs = container.querySelectorAll('input, textarea');
  const body = { id };
  inputs.forEach(inp => { if (inp.name) body[inp.name] = inp.value; });
  const res = await apiFetch('contenido.php?seccion=proceso', {
    method: 'PUT', body: JSON.stringify(body)
  });
  res.success ? showToast('Paso guardado ✓','success') : showToast(res.error||'Error','error');
}

// ── Formatters ───────────────────────────────────────────────
function formatServicio(s) {
  const map = {
    soldadura_especializada:'Soldadura Especializada',reparacion_tanques:'Reparación Tanques',
    mantenimiento_contenedores:'Mant. Contenedores',fabricacion_aluminio:'Fabricación Aluminio',
    corte_doblez_cnc:'Corte y Doblez CNC',acabados_tratamientos:'Acabados',
    asesoria_proyectos:'Asesoría',otro:'Otro'
  };
  return map[s] || s || '—';
}

function formatPresupuesto(p) {
  const map = {
    menos_5000:'< $5,000','5000_20000':'$5K–$20K','20000_50000':'$20K–$50K',
    mas_50000:'> $50,000',no_definido:'No definido'
  };
  return map[p] || p || '—';
}

function formatDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('es-MX', { day:'2-digit', month:'short', year:'numeric' });
}

function escHtml(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function escAttr(s) {
  return String(s||'').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

// ── Init ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
  await checkAuth();
  navigateTo('dashboard');
});

// ════════════════════════════════════════════════════════════
//  GALERÍA
// ════════════════════════════════════════════════════════════

let galeriaFotos = [];
let galeriaIniciada = false;

async function loadGaleria() {
  if (!galeriaIniciada) {
    iniciarGaleriaUI();
    galeriaIniciada = true;
  }
  await fetchGaleria();
}

// ── Inicializar eventos UI (solo una vez) ──────────────────
function iniciarGaleriaUI() {
  const btnAbrir  = document.getElementById('btnAbrirUpload');
  const panel     = document.getElementById('galUploadPanel');
  const drop      = document.getElementById('galDrop');
  const fileInput = document.getElementById('galFileInput');
  const fileList  = document.getElementById('galFileList');
  const btnSubir  = document.getElementById('btnSubirFotos');

  btnAbrir.addEventListener('click', () => {
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
  });

  // Drag & drop visual
  ['dragenter','dragover'].forEach(e =>
    drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('drag'); })
  );
  ['dragleave','drop'].forEach(e =>
    drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('drag'); })
  );
  drop.addEventListener('drop', e => {
    fileInput.files = e.dataTransfer.files;
    actualizarListaArchivos();
  });
  fileInput.addEventListener('change', actualizarListaArchivos);

  function actualizarListaArchivos() {
    const files = Array.from(fileInput.files);
    fileList.textContent = files.length
      ? `${files.length} archivo(s): ${files.map(f => f.name).join(', ')}`
      : '';
  }

  btnSubir.addEventListener('click', subirFotos);

  // Lightbox global
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') cerrarLightbox();
  });
}

// ── Fetch fotos ────────────────────────────────────────────
async function fetchGaleria() {
  const grid = document.getElementById('galGrid');
  grid.innerHTML = `
    <div class="gal-loading">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--steel)" stroke-width="2" class="spin">
        <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
      </svg>
      Cargando galería...
    </div>`;

  try {
    const res  = await fetch(`${API}/galeria.php?accion=listar`, { headers: authHeaders() });
    const data = await res.json();
    if (!data.success) throw new Error(data.error);
    galeriaFotos = data.data.fotos || [];
    renderGaleria();
    // Actualizar badge y stat
    const total = galeriaFotos.length;
    document.getElementById('galStat').textContent = `${total} foto${total !== 1 ? 's' : ''}`;
    const badge = document.getElementById('badge-galeria');
    if (badge) { badge.textContent = total; badge.style.display = total ? '' : 'none'; }
  } catch (err) {
    grid.innerHTML = `<div class="gal-loading" style="color:var(--red)">Error al cargar: ${escHtml(err.message)}</div>`;
  }
}

// ── Render grid ────────────────────────────────────────────
function renderGaleria() {
  const grid = document.getElementById('galGrid');

  if (!galeriaFotos.length) {
    grid.innerHTML = `
      <div class="gal-loading">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--steel)" stroke-width="1.2">
          <rect x="3" y="3" width="18" height="18" rx="2"/>
          <circle cx="8.5" cy="8.5" r="1.5"/>
          <polyline points="21 15 16 10 5 21"/>
        </svg>
        No hay fotos todavía. ¡Sube la primera!
      </div>`;
    return;
  }

  grid.innerHTML = galeriaFotos.map((foto, i) => `
    <div class="gal-card" data-index="${i}">
      <div class="gal-card-img">
        <img src="../${escAttr(foto.src)}" alt="${escAttr(foto.caption || foto.nombre)}" loading="lazy">
        <div class="gal-card-overlay">
          <button class="gal-overlay-btn" onclick="abrirLightbox(${i})" title="Ver">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </button>
          <button class="gal-overlay-btn del" onclick="eliminarFoto('${escAttr(foto.nombre)}')" title="Eliminar">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="3 6 5 6 21 6"/>
              <path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>
              <path d="M9 6V4h6v2"/>
            </svg>
          </button>
        </div>
        <div class="gal-slot-badge">${escHtml(foto.nombre.replace(/\.[^.]+$/, ''))}</div>
      </div>
      <div class="gal-card-body">
        <div class="gal-card-meta">${escHtml(foto.size)} · ${escHtml(foto.fecha)}</div>
        <textarea class="gal-caption-input"
          rows="2"
          placeholder="Descripción para el carrusel..."
          data-file="${escAttr(foto.nombre)}"
          onblur="guardarCaption(this)"
        >${escHtml(foto.caption)}</textarea>
      </div>
    </div>
  `).join('');
}

// ── Subir fotos ────────────────────────────────────────────
async function subirFotos() {
  const fileInput   = document.getElementById('galFileInput');
  const progressWrap = document.getElementById('galProgressWrap');
  const progressBar  = document.getElementById('galProgressBar');
  const progressLbl  = document.getElementById('galProgressLabel');
  const btnSubir     = document.getElementById('btnSubirFotos');

  if (!fileInput.files.length) {
    showToast('Selecciona al menos una foto', 'error');
    return;
  }

  const formData = new FormData();
  Array.from(fileInput.files).forEach(f => formData.append('fotos[]', f));
  formData.append('accion', 'subir');

  btnSubir.disabled = true;
  progressWrap.style.display = 'block';
  progressBar.style.width    = '0%';
  progressLbl.textContent    = 'Subiendo...';

  // Simular progreso visual (XHR real para progreso exacto)
  const xhr = new XMLHttpRequest();
  xhr.open('POST', `${API}/galeria.php?accion=subir`);
  // IMPORTANTE: NO fijar Content-Type en multipart — el navegador lo hace automático con boundary
  xhr.setRequestHeader('Authorization', `Bearer ${getToken()}`);

  xhr.upload.onprogress = e => {
    if (e.lengthComputable) {
      const pct = Math.round((e.loaded / e.total) * 100);
      progressBar.style.width  = pct + '%';
      progressLbl.textContent  = `Subiendo... ${pct}%`;
    }
  };

  xhr.onload = async () => {
    btnSubir.disabled = false;
    try {
      // Limpiar posible BOM o espacios antes del JSON
      const raw  = xhr.responseText.trim().replace(/^\uFEFF/, '');
      const data = JSON.parse(raw);
      if (data.success) {
        showToast(`✅ ${data.mensaje}`, 'success');
        fileInput.value = '';
        document.getElementById('galFileList').textContent = '';
        document.getElementById('galUploadPanel').style.display = 'none';
        await fetchGaleria();
      } else {
        showToast(`❌ ${data.error || 'Error desconocido'}`, 'error');
      }
    } catch (e) {
      // Mostrar los primeros 200 chars de la respuesta para diagnóstico
      const preview = xhr.responseText.substring(0, 200).replace(/</g,'&lt;');
      console.error('Respuesta no-JSON del servidor:', xhr.responseText);
      showToast(`Error al procesar respuesta (status ${xhr.status}). Ver consola para detalles.`, 'error');
    }
    setTimeout(() => { progressWrap.style.display = 'none'; progressBar.style.width = '0%'; }, 1500);
  };

  xhr.onerror = () => {
    btnSubir.disabled = false;
    showToast('Error de red al subir', 'error');
    progressWrap.style.display = 'none';
  };

  xhr.send(formData);
}

// ── Guardar caption ────────────────────────────────────────
async function guardarCaption(textarea) {
  const archivo = textarea.dataset.file;
  const caption = textarea.value.trim();

  try {
    const res  = await fetch(`${API}/galeria.php?accion=caption`, {
      method: 'POST',
      headers: authHeaders(),
      body: JSON.stringify({ archivo, caption }),
    });
    const data = await res.json();
    if (data.success) {
      showToast('Descripción guardada', 'success');
      // Actualizar local
      const foto = galeriaFotos.find(f => f.nombre === archivo);
      if (foto) foto.caption = caption;
    } else {
      showToast('Error al guardar: ' + data.error, 'error');
    }
  } catch {
    showToast('Error de red', 'error');
  }
}

// ── Eliminar foto ──────────────────────────────────────────
async function eliminarFoto(nombre) {
  if (!confirm(`¿Eliminar "${nombre}"? Esta acción no se puede deshacer.`)) return;

  try {
    const res  = await fetch(`${API}/galeria.php?accion=eliminar&file=${encodeURIComponent(nombre)}`, {
      method: 'DELETE',
      headers: authHeaders(),
    });
    const data = await res.json();
    if (data.success) {
      showToast('🗑 Foto eliminada', 'success');
      galeriaFotos = galeriaFotos.filter(f => f.nombre !== nombre);
      renderGaleria();
      const total = galeriaFotos.length;
      document.getElementById('galStat').textContent = `${total} foto${total !== 1 ? 's' : ''}`;
      const badge = document.getElementById('badge-galeria');
      if (badge) badge.textContent = total;
    } else {
      showToast('Error: ' + data.error, 'error');
    }
  } catch {
    showToast('Error de red', 'error');
  }
}

// ── Lightbox ───────────────────────────────────────────────
function abrirLightbox(index) {
  const foto = galeriaFotos[index];
  if (!foto) return;

  let lb = document.getElementById('galLightbox');
  if (!lb) {
    lb = document.createElement('div');
    lb.id = 'galLightbox';
    lb.className = 'gal-lightbox';
    lb.innerHTML = `
      <button class="gal-lb-close" onclick="cerrarLightbox()">✕</button>
      <img id="galLbImg" src="" alt="">
    `;
    lb.addEventListener('click', e => { if (e.target === lb) cerrarLightbox(); });
    document.body.appendChild(lb);
  }

  document.getElementById('galLbImg').src = `../${foto.src}`;
  document.getElementById('galLbImg').alt = foto.caption || foto.nombre;
  requestAnimationFrame(() => lb.classList.add('open'));
}

function cerrarLightbox() {
  const lb = document.getElementById('galLightbox');
  if (lb) lb.classList.remove('open');
}
