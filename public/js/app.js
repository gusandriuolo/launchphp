// ============================================================
// app.js — JavaScript global · LaunchPHP
// ============================================================
// Reglas:
//   - NUNCA usar alert(), confirm() o prompt() nativos
//   - Usar showToast() para feedback al usuario
//   - Usar confirmarAsync() para confirmaciones destructivas
//   - CSRF_TOKEN debe estar definido en la página antes de este script
// ============================================================

// ── Toast ─────────────────────────────────────────────────────
// Tipos: 'ok' | 'err' | 'warn' | 'info'

function showToast(mensaje, tipo = 'ok', duracion = 3500) {
    let contenedor = document.getElementById('toast-contenedor');
    if (!contenedor) {
        contenedor = document.createElement('div');
        contenedor.id = 'toast-contenedor';
        document.body.appendChild(contenedor);
    }

    const iconos = { ok: '✓', err: '✕', warn: '⚠', info: 'ℹ' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${tipo}`;
    toast.innerHTML = `
        <span>${iconos[tipo] || '•'}</span>
        <span>${mensaje}</span>
        <button class="toast-cerrar" onclick="this.closest('.toast').remove()">✕</button>
    `;
    contenedor.appendChild(toast);

    if (duracion > 0) {
        setTimeout(() => toast.remove(), duracion);
    }
    return toast;
}

// Toast que no se cierra solo (para confirmaciones importantes)
function showToastPersistente(mensaje, tipo = 'ok') {
    return showToast(mensaje, tipo, 0);
}

// ── Modal de confirmación ─────────────────────────────────────

function confirmar(mensaje, onSi, onNo = null) {
    let overlay = document.getElementById('modal-confirmar');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'modal-confirmar';
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal-box">
                <div class="modal-titulo">Confirmar acción</div>
                <div class="modal-mensaje" id="modal-confirmar-msg"></div>
                <div class="modal-acciones">
                    <button id="modal-confirmar-no"  class="btn-secundario btn-sm">Cancelar</button>
                    <button id="modal-confirmar-si"  class="btn-peligro btn-sm">Confirmar</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    document.getElementById('modal-confirmar-msg').textContent = mensaje;
    overlay.classList.add('visible');

    const btnSi = document.getElementById('modal-confirmar-si');
    const btnNo = document.getElementById('modal-confirmar-no');

    const cerrar = () => overlay.classList.remove('visible');

    btnSi.onclick = () => { cerrar(); if (onSi) onSi(); };
    btnNo.onclick = () => { cerrar(); if (onNo) onNo(); };
    overlay.onclick = (e) => { if (e.target === overlay) { cerrar(); if (onNo) onNo(); } };
}

// Versión Promise (usar con async/await)
function confirmarAsync(mensaje) {
    return new Promise(resolve => {
        confirmar(mensaje, () => resolve(true), () => resolve(false));
    });
}

// ── Sidebar mobile ────────────────────────────────────────────

function initSidebar() {
    const sidebar  = document.querySelector('.sidebar');
    const overlay  = document.querySelector('.sidebar-overlay');
    const hamburger = document.querySelector('.btn-hamburger');
    if (!sidebar) return;

    const abrir  = () => { sidebar.classList.add('abierto'); overlay?.classList.add('visible'); };
    const cerrar = () => { sidebar.classList.remove('abierto'); overlay?.classList.remove('visible'); };

    hamburger?.addEventListener('click', abrir);
    overlay?.addEventListener('click', cerrar);

    // Cerrar al navegar en mobile
    sidebar.querySelectorAll('.sidebar-link').forEach(l => l.addEventListener('click', () => {
        if (window.innerWidth <= 768) cerrar();
    }));
}

// ── CSRF helper para fetch ────────────────────────────────────

async function apiPost(url, datos = {}) {
    const csrf = typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '';
    const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ _csrf: csrf, ...datos }),
    });
    if (!resp.ok) throw new Error('Error de red: ' + resp.status);
    return resp.json();
}

// ── Flash messages desde PHP (si existen en el DOM) ──────────

function initFlash() {
    const flash = document.getElementById('flash-msg');
    if (flash) {
        const tipo = flash.dataset.tipo || 'info';
        const msg  = flash.dataset.mensaje || '';
        if (msg) showToast(msg, tipo === 'exito' ? 'ok' : tipo === 'error' ? 'err' : tipo, 5000);
        flash.remove();
    }
}

// ── Confirmar antes de enviar formularios destructivos ────────

function initFormsPeligrosos() {
    document.querySelectorAll('[data-confirmar]').forEach(el => {
        el.addEventListener('click', async (e) => {
            e.preventDefault();
            const msg = el.dataset.confirmar || '¿Estás seguro?';
            const ok = await confirmarAsync(msg);
            if (ok) {
                // Si es un link, navegar
                if (el.tagName === 'A') window.location.href = el.href;
                // Si es un botón dentro de form, submitear
                else if (el.form) el.form.submit();
                // Si tiene data-href, navegar
                else if (el.dataset.href) window.location.href = el.dataset.href;
            }
        });
    });
}

// ── Init ──────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initFlash();
    initFormsPeligrosos();
});
