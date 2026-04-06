<?php
require_once __DIR__ . '/config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

iniciar_sesion();

// Si ya está logueado, redirigir
if (sesion_admin()) redirigir(BASE_URL . '/panel/admin/dashboard.php');
if (sesion_usuario()) redirigir(BASE_URL . '/panel/usuario/dashboard.php');

$tipo   = $_GET['tipo'] ?? 'usuario';  // 'admin' o 'usuario'
$error  = '';
$flash  = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verificar($_POST['_csrf'] ?? null)) {
        $error = 'Token inválido. Recargá la página e intentá de nuevo.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $tipo  = $_POST['tipo'] ?? 'usuario';

        if (!$email || !$pass) {
            $error = 'Completá todos los campos.';
        } else {
            if ($tipo === 'admin') {
                $admin = DB::uno('SELECT * FROM admins WHERE email = ?', [$email]);
                if ($admin && password_verify($pass, $admin['password'])) {
                    login_admin($admin);
                    auditar('login', 'admin', (int)$admin['id'], 'login_ok', "IP: " . ($_SERVER['REMOTE_ADDR'] ?? ''));
                    redirigir(BASE_URL . '/panel/admin/dashboard.php');
                } else {
                    $error = 'Email o contraseña incorrectos.';
                    auditar('login', 'admin', 0, 'login_fallido', "Email: {$email}");
                }
            } else {
                $usuario = DB::uno('SELECT * FROM usuarios WHERE email = ?', [$email]);
                if ($usuario && password_verify($pass, $usuario['password'])) {
                    if (!$usuario['email_verificado']) {
                        $error = 'Primero verificá tu email. Revisá tu bandeja de entrada.';
                    } elseif (!usuario_con_acceso($usuario)) {
                        login_usuario($usuario);
                        redirigir(BASE_URL . '/panel/usuario/suscripcion.php?suspendido=1');
                    } else {
                        login_usuario($usuario);
                        auditar('login', 'usuario', (int)$usuario['id'], 'login_ok', '');
                        redirigir(BASE_URL . '/panel/usuario/dashboard.php');
                    }
                } else {
                    $error = 'Email o contraseña incorrectos.';
                    auditar('login', 'usuario', 0, 'login_fallido', "Email: {$email}");
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body class="auth-body">

<div class="auth-wrap">
    <div class="auth-card">

        <a href="<?= BASE_URL ?>" class="auth-logo"><?= APP_NOMBRE ?></a>
        <h1 class="auth-titulo">Bienvenido de nuevo</h1>
        <p class="auth-sub">
            <?= $tipo === 'admin' ? 'Panel de administración' : 'Ingresá a tu cuenta' ?>
        </p>

        <?php if ($flash): ?>
        <div class="alerta alerta-<?= $flash['tipo'] ?>">
            <?= h($flash['mensaje']) ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alerta alerta-error">
            <i class="bi bi-exclamation-circle"></i> <?= h($error) ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['suspendido'])): ?>
        <div class="alerta alerta-advertencia">
            <i class="bi bi-clock"></i> Tu período de prueba terminó. Contactá al administrador para continuar.
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?= csrf_campo() ?>
            <input type="hidden" name="tipo" value="<?= h($tipo) ?>">

            <div class="campo-grupo">
                <label class="campo-label">Email</label>
                <input type="email" name="email" class="campo-input"
                    value="<?= h($_POST['email'] ?? '') ?>"
                    placeholder="tu@email.com" autofocus required>
            </div>

            <div class="campo-grupo">
                <label class="campo-label" style="display:flex;justify-content:space-between">
                    Contraseña
                    <?php if ($tipo !== 'admin'): ?>
                    <a href="<?= BASE_URL ?>/recuperar.php" class="link-gris">¿Olvidaste tu contraseña?</a>
                    <?php endif; ?>
                </label>
                <input type="password" name="password" class="campo-input" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-primario btn-full">
                Ingresar <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <?php if ($tipo !== 'admin'): ?>
        <p class="auth-footer">
            ¿No tenés cuenta? <a href="<?= BASE_URL ?>/registro.php">Registrate gratis</a>
        </p>
        <?php endif; ?>

        <?php if ($tipo !== 'admin'): ?>
        <div class="auth-divider">
            <a href="?tipo=admin" class="link-gris" style="font-size:.78rem">Acceso administrador</a>
        </div>
        <?php else: ?>
        <div class="auth-divider">
            <a href="?" class="link-gris" style="font-size:.78rem">← Volver al login de usuarios</a>
        </div>
        <?php endif; ?>

    </div>
</div>

<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
