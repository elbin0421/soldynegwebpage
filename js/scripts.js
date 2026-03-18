// ============================================================
//  SOLDYMEG — scripts.js
// ============================================================

// Detecta automáticamente la ruta base del API
// relativa a donde está index.html
function getApiBase() {
  // Toma la URL actual sin el archivo final
  var loc = window.location.href;
  // Quitar query string y hash
  loc = loc.split('?')[0].split('#')[0];
  // Si termina en .html o .php, quitar el archivo
  if (loc.match(/\.(html|php)$/)) {
    loc = loc.substring(0, loc.lastIndexOf('/'));
  }
  // Quitar slash final si hay
  loc = loc.replace(/\/$/, '');
  return loc + '/backend/api';
}

var API_BASE = getApiBase();

// Log para depuración — abre F12 > Console para verlo
console.log('[SOLDYMEG] API_BASE detectado:', API_BASE);

// ── Sesión ────────────────────────────────────────────────────
function getSessionId() {
  var sid = sessionStorage.getItem('smg_sid');
  if (!sid) {
    sid = 'sid_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9);
    sessionStorage.setItem('smg_sid', sid);
  }
  return sid;
}

// ── Fetch con log de error detallado ─────────────────────────
function apiGet(endpoint, callback) {
  var url = API_BASE + '/' + endpoint;
  console.log('[SOLDYMEG] Cargando:', url);

  var xhr = new XMLHttpRequest();
  xhr.open('GET', url, true);
  xhr.setRequestHeader('Accept', 'application/json');
  xhr.onreadystatechange = function() {
    if (xhr.readyState !== 4) return;

    console.log('[SOLDYMEG] Respuesta ' + endpoint + ' — HTTP', xhr.status);

    if (xhr.status === 0) {
      console.error('[SOLDYMEG] ERROR: No se pudo conectar. ¿Está XAMPP corriendo?');
      callback(null); return;
    }
    if (xhr.status !== 200) {
      console.error('[SOLDYMEG] HTTP ' + xhr.status + ' en ' + url);
      console.error('[SOLDYMEG] Respuesta:', xhr.responseText.substring(0, 300));
      callback(null); return;
    }

    var text = xhr.responseText;
    // Limpiar posible BOM o espacios antes del JSON
    text = text.replace(/^\uFEFF/, '').trim();

    var json;
    try {
      json = JSON.parse(text);
    } catch(e) {
      console.error('[SOLDYMEG] JSON inválido en ' + endpoint + ':', text.substring(0, 300));
      callback(null); return;
    }

    if (!json.success) {
      console.error('[SOLDYMEG] API error en ' + endpoint + ':', json.error);
      callback(null); return;
    }

    console.log('[SOLDYMEG] OK ' + endpoint + ':', json.data);
    callback(json.data);
  };
  xhr.send();
}

// ── Utilidad ──────────────────────────────────────────────────
function setText(selector, value) {
  if (!value) return;
  var el = document.querySelector(selector);
  if (el) el.textContent = value;
}

function setHTML(selector, html) {
  if (!html) return;
  var el = document.querySelector(selector);
  if (el) el.innerHTML = html;
}

// ════════════════════════════════════════════════════════════
//  HERO
// ════════════════════════════════════════════════════════════
function cargarHero() {
  apiGet('contenido.php?seccion=hero', function(d) {
    if (!d) return;

    setText('.hero-badge', d.badge_texto);

    var h1 = document.querySelector('.hero-content h1');
    if (h1 && d.titulo_linea1) {
      h1.innerHTML = d.titulo_linea1 + '\n<span class="accent-word">' + (d.titulo_linea2 || '') + '</span>';
    }

    setText('.hero-tagline', d.subtitulo);
    setText('.hero-desc', d.descripcion);

    // Botones CTA — restaurar textos
    var btnPrimary = document.querySelector('.hero-ctas .btn-primary');
    if (btnPrimary) {
      var svgEl = btnPrimary.querySelector('svg');
      var svgHtml = svgEl ? svgEl.outerHTML : '';
      btnPrimary.innerHTML = svgHtml + '\n        Cotizar Ahora\n      ';
    }
    var btnSecondary = document.querySelector('.hero-ctas .btn-secondary');
    if (btnSecondary) {
      var svgEl2 = btnSecondary.querySelector('svg');
      var svgHtml2 = svgEl2 ? svgEl2.outerHTML : '';
      btnSecondary.innerHTML = 'Ver Servicios\n        ' + svgHtml2;
    }

    // Stats
    var statData = [
      { numero: d.stat1_numero, label: d.stat1_label },
      { numero: d.stat2_numero, label: d.stat2_label },
      { numero: d.stat3_numero, label: d.stat3_label }
    ];
    var stats = document.querySelectorAll('.hero-stats .stat');
    for (var i = 0; i < stats.length; i++) {
      var s = statData[i];
      if (!s) continue;
      var numEl = stats[i].querySelector('.stat-number');
      var lblEl = stats[i].querySelector('.stat-label');
      if (numEl && s.numero) {
        var m = String(s.numero).match(/^(\d+)([^0-9]*)$/);
        numEl.innerHTML = m ? m[1] + '<span>' + m[2] + '</span>' : s.numero;
      }
      if (lblEl && s.label) lblEl.textContent = s.label;
    }
  });
}

// ════════════════════════════════════════════════════════════
//  SERVICIOS
// ════════════════════════════════════════════════════════════
function cargarServicios() {
  apiGet('contenido.php?seccion=servicios', function(servicios) {
    if (!servicios || !servicios.length) return;
    var cards = document.querySelectorAll('.service-card:not(.featured-service)');
    for (var i = 0; i < cards.length; i++) {
      var s = servicios[i];
      if (!s) continue;
      var numEl   = cards[i].querySelector('.service-number');
      var titleEl = cards[i].querySelector('.service-title');
      var descEl  = cards[i].querySelector('.service-desc');
      var tagsEl  = cards[i].querySelector('.service-tags');
      if (numEl)   numEl.textContent   = s.numero || String(i+1).padStart(2,'0');
      if (titleEl) titleEl.textContent = s.titulo    || '';
      if (descEl)  descEl.textContent  = s.descripcion || '';
      if (tagsEl && s.tags) {
        var tagList = s.tags.split(',');
        var tagsHtml = '';
        for (var t = 0; t < tagList.length; t++) {
          var tag = tagList[t].trim();
          if (tag) tagsHtml += '<span class="tag">' + tag + '</span>';
        }
        tagsEl.innerHTML = tagsHtml;
      }
    }
  });
}

// ════════════════════════════════════════════════════════════
//  NOSOTROS
// ════════════════════════════════════════════════════════════
function cargarNosotros() {
  apiGet('contenido.php?seccion=nosotros', function(d) {
    if (!d) return;
    setText('#nosotros .section-label', d.seccion_label);
    var titulo = document.querySelector('#nosotros .section-title');
    if (titulo && d.titulo_linea1) {
      titulo.innerHTML = d.titulo_linea1 + '<br><span class="line2">' + (d.titulo_linea2||'') + '</span>';
    }
    var introP = document.querySelector('#nosotros .why-grid > div > p');
    if (introP && d.descripcion) introP.textContent = d.descripcion;

    var certNum = document.querySelector('.cert-number');
    var certLbl = document.querySelector('.cert-label');
    if (certNum && d.cert_numero) certNum.textContent = d.cert_numero;
    if (certLbl && d.cert_label)  certLbl.innerHTML   = d.cert_label.replace(' de ', ' de<br>');

    var itemData = [
      { icono: d.item1_icono, titulo: d.item1_titulo, texto: d.item1_texto },
      { icono: d.item2_icono, titulo: d.item2_titulo, texto: d.item2_texto },
      { icono: d.item3_icono, titulo: d.item3_titulo, texto: d.item3_texto },
      { icono: d.item4_icono, titulo: d.item4_titulo, texto: d.item4_texto }
    ];
    var items = document.querySelectorAll('.why-item');
    for (var i = 0; i < items.length; i++) {
      var data = itemData[i];
      if (!data) continue;
      var iconEl = items[i].querySelector('.why-icon');
      var h3El   = items[i].querySelector('h3');
      var pEl    = items[i].querySelector('p');
      if (iconEl && data.icono)  iconEl.textContent = data.icono;
      if (h3El   && data.titulo) h3El.textContent   = data.titulo;
      if (pEl    && data.texto)  pEl.textContent    = data.texto;
    }
  });
}

// ════════════════════════════════════════════════════════════
//  PROCESO
// ════════════════════════════════════════════════════════════
function cargarProceso() {
  apiGet('contenido.php?seccion=proceso', function(pasos) {
    if (!pasos || !pasos.length) return;
    var steps = document.querySelectorAll('.process-step');
    for (var i = 0; i < steps.length; i++) {
      var p = pasos[i];
      if (!p) continue;
      var numEl   = steps[i].querySelector('.step-number');
      var iconEl  = steps[i].querySelector('.step-icon');
      var titleEl = steps[i].querySelector('.step-title');
      var descEl  = steps[i].querySelector('.step-desc');
      if (numEl   && p.numero)      numEl.textContent   = p.numero;
      if (iconEl  && p.icono)       iconEl.textContent  = p.icono;
      if (titleEl && p.titulo)      titleEl.textContent = p.titulo;
      if (descEl  && p.descripcion) descEl.textContent  = p.descripcion;
    }
  });
}

// ════════════════════════════════════════════════════════════
//  CONTACTO
// ════════════════════════════════════════════════════════════
function cargarContacto() {
  apiGet('contenido.php?seccion=contacto', function(d) {
    if (!d) return;

    var ctaTitle = document.querySelector('.cta-title');
    if (ctaTitle && d.cta_titulo1) {
      ctaTitle.innerHTML = d.cta_titulo1 + '<br><span class="highlight">' + (d.cta_titulo2||'') + '</span>';
    }
    setText('.cta-desc', d.cta_descripcion);

    if (d.telefono) {
      var tel = d.telefono;
      var ctaPhone = document.querySelector('.cta-phone-number');
      if (ctaPhone) ctaPhone.textContent = tel;
      var footerPhone = document.querySelector('.footer-phone-highlight');
      if (footerPhone) footerPhone.textContent = tel;
      // Nav phone text node
      var navPhone = document.querySelector('.nav-phone > div');
      if (navPhone) {
        for (var i = 0; i < navPhone.childNodes.length; i++) {
          var node = navPhone.childNodes[i];
          if (node.nodeType === 3 && node.textContent.replace(/\s/g,'') !== '') {
            node.textContent = '\n      ' + tel + '\n    ';
          }
        }
      }
    }

    if (d.horario) {
      var horarioEl = document.querySelector('.contact-card:nth-child(2) .contact-card-text');
      if (horarioEl) horarioEl.textContent = d.horario;
      var contactItems = document.querySelectorAll('.contact-item');
      for (var i = 0; i < contactItems.length; i++) {
        var txt = contactItems[i].querySelector('span:last-child');
        if (txt && txt.textContent.indexOf('Lunes') !== -1) txt.innerHTML = d.horario.replace('–','–<br>');
      }
    }

    if (d.emergencias) {
      var emergEl = document.querySelector('.contact-card:nth-child(3) .contact-card-text');
      if (emergEl) emergEl.textContent = d.emergencias;
    }
  });
}

// ════════════════════════════════════════════════════════════
//  VISITA
// ════════════════════════════════════════════════════════════
function registrarVisita() {
  try {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', API_BASE + '/visitas.php', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.send(JSON.stringify({
      pagina: window.location.pathname || '/',
      referrer: document.referrer || null,
      sesion_id: getSessionId()
    }));
  } catch(e) {}
}

// ════════════════════════════════════════════════════════════
//  FORMULARIO
// ════════════════════════════════════════════════════════════
function initFormulario() {
  var form = document.getElementById('form-cotizacion');
  if (!form) return;

  var btnSubmit  = form.querySelector('[type="submit"]');
  var msgSuccess = document.getElementById('msg-success');
  var msgError   = document.getElementById('msg-error');

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    var originalHTML = btnSubmit.innerHTML;
    btnSubmit.disabled = true;
    btnSubmit.textContent = 'Enviando...';
    if (msgSuccess) msgSuccess.style.display = 'none';
    if (msgError)   msgError.style.display   = 'none';

    var data = JSON.stringify({
      nombre:      (form.nombre      ? form.nombre.value.trim()      : ''),
      email:       (form.email       ? form.email.value.trim()       : ''),
      telefono:    (form.telefono    ? form.telefono.value.trim()    : ''),
      empresa:     (form.empresa     ? form.empresa.value.trim()     : ''),
      servicio:    (form.servicio    ? form.servicio.value           : 'otro'),
      descripcion: (form.descripcion ? form.descripcion.value.trim() : ''),
      presupuesto: (form.presupuesto ? form.presupuesto.value        : 'no_definido'),
      sesion_id:   getSessionId()
    });

    var xhr = new XMLHttpRequest();
    xhr.open('POST', API_BASE + '/cotizaciones.php', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onreadystatechange = function() {
      if (xhr.readyState !== 4) return;
      btnSubmit.disabled  = false;
      btnSubmit.innerHTML = originalHTML;
      try {
        var json = JSON.parse(xhr.responseText);
        if (json.success) {
          form.reset();
          if (msgSuccess) { msgSuccess.textContent = json.mensaje || '¡Cotización enviada!'; msgSuccess.style.display = 'block'; }
        } else {
          throw new Error(json.error || 'Error desconocido');
        }
      } catch(err) {
        if (msgError) { msgError.textContent = err.message || 'Error al enviar.'; msgError.style.display = 'block'; }
      }
    };
    xhr.send(data);
  });
}

// ════════════════════════════════════════════════════════════
//  NAV + ANIMACIONES
// ════════════════════════════════════════════════════════════
function initNav() {
  var nav = document.querySelector('nav');
  if (!nav) return;
  window.addEventListener('scroll', function() {
    nav.style.background = window.scrollY > 50 ? 'rgba(8,14,22,0.98)' : 'rgba(8,14,22,0.85)';
  }, { passive: true });
}

function initAnimaciones() {
  var targets = document.querySelectorAll('.service-card, .why-item, .process-step');
  if (!targets.length || !window.IntersectionObserver) return;
  var obs = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
      if (e.isIntersecting) { e.target.style.opacity = '1'; e.target.style.transform = 'translateY(0)'; }
    });
  }, { threshold: 0.1 });
  targets.forEach(function(el, i) {
    el.style.opacity = '0';
    el.style.transform = 'translateY(24px)';
    el.style.transition = 'opacity 0.5s ' + (i * 0.08) + 's ease, transform 0.5s ' + (i * 0.08) + 's ease';
    obs.observe(el);
  });
}

// ════════════════════════════════════════════════════════════
//  INIT
// ════════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function() {
  console.log('[SOLDYMEG] DOM listo, cargando contenido...');
  initNav();
  initFormulario();
  registrarVisita();

  // Cargar secciones
  cargarHero();
  cargarServicios();
  cargarNosotros();
  cargarProceso();
  cargarContacto();

  // Animaciones después de un tick para dar tiempo al contenido
  setTimeout(initAnimaciones, 500);
});

  