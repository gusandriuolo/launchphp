<?php
// ============================================================
// auth.php — Autenticación y guardas de sesión
// ============================================================

/**
 * Iniciar sesión con parámetros seguros.
 */
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESION_NOMBRE);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly'  => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// ── Guards ────────────────────────────────────────────────────

/**
 * Guard de admin. Redirige a login si no autenticado.
 * Devuelve array con datos del admin.
 */
function admin_guard(): array
{
    iniciar_sesion();
    $admin = sesion_admin();
    if (!$admin) {
        redirigir(BASE_URL . '/login.php?tipo=admin');
    }
    return $admin;
}

/**
 * Guard de usuario (cliente del SaaS).
 * Verifica sesión, email y acceso (trial/activo).
 * Devuelve array con datos frescos del usuario.
 */
function usuario_guard(): array
{
    iniciar_sesion();
    if (empty($_SESSION['usuario'])) {
        redirigir(BASE_URL . '/login.php');
    }

    // Releer de BD para datos frescos
    $usuario = DB::uno('SELECT * FROM usuarios WHERE id = ?', [(int)$_SESSION['usuario']['id']]);
    if (!$usuario) {
        logout();
    }

    // Verificar email
    if (!$usuario['email_verificado']) {
        logout();
    }

    // Actualizar sesión con datos frescos
    $_SESSION['usuario'] = $usuario;

    // Verificar acceso (trial vigente o activo)
    if (!usuario_con_acceso($usuario)) {
        // Permitir acceso solo a suscripcion.php y cuenta.php
        $pagina = basename($_SERVER['PHP_SELF']);
        if (!in_array($pagina, ['suscripcion.php', 'cuenta.php'])) {
            redirigir(BASE_URL . '/panel/usuario/suscripcion.php?suspendido=1');
        }
    }

    return $usuario;
}

// ── Sesión ────────────────────────────────────────────────────

function sesion_admin(): ?array
{
    iniciar_sesion();
    return $_SESSION['admin'] ?? null;
}

function sesion_usuario(): ?array
{
    iniciar_sesion();
    return $_SESSION['usuario'] ?? null;
}

// ── Login / Logout ───────────────────────────────────────────

function login_admin(array $admin): void
{
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['admin'] = $admin;
}

function login_usuario(array $usuario): void
{
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario;
}

function logout(): void
{
    iniciar_sesion();
    $_SESSION = [];
    session_destroy();
    redirigir(BASE_URL . '/login.php');
}
