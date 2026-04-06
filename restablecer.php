<?php
require_once __DIR__ . '/config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

iniciar_sesion();

$token = trim($_GET['token'] ?? '');
$error = '';
$exito = false;

// Validar token
$recuperacion = $token ? DB::uno(
    'SELECT * FROM recuperaciones WHERE token = ? AND usado = 0 AND expira_en > NOW()',
    [$token]
) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verificar($_POST['_csrf'] ?? null)) {
        $error = 'Token inválido.';
    } elseif (!$recuperacion) {
        $error = 'El link expiró o ya fue usado.';
    } else {
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['password2'] ?? '';

        if (strlen($pass) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($pass !== $pass2) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            DB::consulta('UPDATE usuarios SET password = ? WHERE email = ?', [$hash, $recuperacion['email']]);
            DB::consulta('UPDATE recuperaciones SET usado = 1 WHERE id = ?', [(int)$recuperacion['id']]);

            $usuario = DB::uno('SELECT id FROM usuarios WHERE email = ?', [$recuperacion['email']]);
            if ($usuario) {
                auditar('restablecer', 'usuario', (int)$usuario['id'], 'password_cambiada', '');
            }

            flash_set('exito', 'Contraseña actualizada. Ya podés ingresar.');
            redirigir(BASE_URL . '/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contraseña · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-card">
        <a href="<?= BASE_URL ?>" class="auth-logo"><?= APP_NOMBRE ?></a>
        <h1 class="auth-titulo">Nueva contraseña</h1>

        <?php if (!$recuperacion && !$_POST): ?>
            <div class="alerta alerta-error"><i class="bi bi-x-circle"></i> El link es inválido o ya expiró.</div>
            <a href="<?= BASE_URL ?>/recuperar.php" class="btn-secundario btn-full" style="text-decoration:none;display:block;text-align:center;margin-top:1rem">
                Solicitar un nuevo link
            </a>
        <?php else: ?>
            <p class="auth-sub">Elegí una contraseña nueva para tu cuenta.</p>

            <?php if ($error): ?>
            <div class="alerta alerta-error"><i class="bi bi-exclamation-circle"></i> <?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrf_campo() ?>
                <div class="campo-grupo">
                    <label class="campo-label">Nueva contraseña</label>
                    <input type="password" name="password" class="campo-input" placeholder="Mínimo 8 caracteres" autofocus required>
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Confirmar contraseña</label>
                    <input type="password" name="password2" class="campo-input" placeholder="Repetir contraseña" required>
                </div>
                <button type="submit" class="btn-primario btn-full">
                    Guardar contraseña <i class="bi bi-check-lg"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
