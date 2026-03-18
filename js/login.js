// ============================================================
//  SOLDYMEG — login.js
//  Manejo del formulario de login administrativo
// ============================================================

const API_BASE = '../backend/api';

// ── Elementos del DOM ────────────────────────────────────────
const form      = document.getElementById('login-form');
const btnLogin  = document.getElementById('btn-login');
const btnText   = btnLogin.querySelector('.btn-text');
const btnIcon   = btnLogin.querySelector('.btn-icon');
const btnLoader = btnLogin.querySelector('.btn-loader');
const msgError  = document.getElementById('msg-error');
const msgSuccess= document.getElementById('msg-success');
const passInput = document.getElementById('password');
const togglePass= document.getElementById('toggle-pass');
const eyeIcon   = document.getElementById('eye-icon');

// ── Toggle mostrar/ocultar contraseña ─────────────────────────
togglePass.addEventListener('click', () => {
  const visible = passInput.type === 'text';
  passInput.type = visible ? 'password' : 'text';
  eyeIcon.innerHTML = visible
    ? `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
       <circle cx="12" cy="12" r="3"/>`
    : `<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
       <line x1="1" y1="1" x2="23" y2="23"/>`;
});

// ── Estado del botón ─────────────────────────────────────────
function setLoading(loading) {
  btnLogin.disabled = loading;
  btnText.style.display   = loading ? 'none' : '';
  btnIcon.style.display   = loading ? 'none' : '';
  btnLoader.style.display = loading ? 'flex' : 'none';
}

function showError(msg) {
  msgError.textContent    = msg;
  msgError.style.display  = 'block';
  msgSuccess.style.display= 'none';
  // Shake animation
  form.style.animation = 'none';
  requestAnimationFrame(() => { form.style.animation = 'shake 0.4s ease'; });
}

function showSuccess(msg) {
  msgSuccess.textContent  = msg;
  msgSuccess.style.display= 'block';
  msgError.style.display  = 'none';
}

// ── Añadir animación shake al CSS dinámicamente ───────────────
const shakeStyle = document.createElement('style');
shakeStyle.textContent = `
  @keyframes shake {
    0%,100% { transform: translateX(0); }
    20%      { transform: translateX(-8px); }
    40%      { transform: translateX(8px); }
    60%      { transform: translateX(-5px); }
    80%      { transform: translateX(5px); }
  }
`;
document.head.appendChild(shakeStyle);

// ── Submit del formulario ─────────────────────────────────────
form.addEventListener('submit', async (e) => {
  e.preventDefault();

  const email    = form.email.value.trim();
  const password = form.password.value;
  const remember = form.remember.checked;

  // Validación básica cliente
  if (!email || !password) {
    showError('Por favor completa todos los campos.');
    return;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showError('Ingresa un correo electrónico válido.');
    return;
  }

  setLoading(true);
  msgError.style.display   = 'none';
  msgSuccess.style.display = 'none';

  try {
    const res  = await fetch(`${API_BASE}/auth.php`, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ email, password, remember })
    });

    const json = await res.json();

    if (json.success) {
      // Guardar token de sesión
      const storage = remember ? localStorage : sessionStorage;
      storage.setItem('smg_token', json.data.token);
      storage.setItem('smg_user',  JSON.stringify(json.data.user));

      showSuccess('Acceso correcto. Redirigiendo...');

      // Redirigir al dashboard
      setTimeout(() => {
        window.location.href = 'dashboard.html';
      }, 800);

    } else {
      showError(json.error || 'Credenciales incorrectas. Intenta de nuevo.');
    }

  } catch (err) {
    showError('No se pudo conectar con el servidor. Verifica tu conexión.');
  } finally {
    setLoading(false);
  }
});

// ── Verificar si ya hay sesión activa ─────────────────────────
(function checkSession() {
  const token = localStorage.getItem('smg_token') || sessionStorage.getItem('smg_token');
  if (token) {
    window.location.href = 'dashboard.html';
  }
})();

// ── Limpiar error al escribir ─────────────────────────────────
form.querySelectorAll('input').forEach(input => {
  input.addEventListener('input', () => {
    if (msgError.style.display !== 'none') {
      msgError.style.display = 'none';
    }
  });
});
