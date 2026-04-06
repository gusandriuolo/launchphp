<?php
require_once __DIR__ . '/config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';
require_once ROOT . '/includes/mail.php';

iniciar_sesion();
if (sesion_usuario()) redirigir(BASE_URL . '/panel/usuario/dashboard.php');

$error = '';
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verificar($_POST['_csrf'] ?? null)) {
        $error = 'Token inválido. Recargá la página.';
    } else {
        $nombre = fmt_nombre(trim($_POST['nombre'] ?? ''));
        $email  = strtolower(trim($_POST['email'] ?? ''));
        $pass   = $_POST['password'] ?? '';
        $pass2  = $_POST['password2'] ?? '';

        if (!$nombre) {
            $error = 'El nombre es requerido.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El email no es válido.';
        } elseif (strlen($pass) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($pass !== $pass2) {
            $error = 'Las contraseñas no coinciden.';
        } elseif (DB::valor('SELECT id FROM usuarios WHERE email = ?', [$email])) {
            $error = 'Ya existe una cuenta con ese email.';
        } else {
            $token       = generar_token();
            $hash        = password_hash($pass, PASSWORD_DEFAULT);
            $trial_dias  = (int)config_valor('trial_dias', '14');
            $trial_hasta = date('Y-m-d', strtotime('+' . $trial_dias . ' days'));

            // Plan por defecto (el primero activo)
            $plan_id = DB::valor('SELECT id FROM planes WHERE activo = 1 ORDER BY precio ASC LIMIT 1');

            DB::insertar(
                'INSERT INTO usuarios (nombre, email, password, plan_id, trial_hasta, estado, token_verificacion)
                 VALUES (?, ?, ?, ?, ?, \'trial\', ?)',
                [$nombre, $email, $hash, $plan_id, $trial_hasta, $token]
            );

            // Enviar email de verificación
            enviar_mail($email, $nombre, 'Verificá tu cuenta en ' . APP_NOMBRE, mail_verificacion($nombre, $token));

            auditar('registro', 'usuario', (int)DB::valor('SELECT id FROM usuarios WHERE email = ?', [$email]), 'registro_ok', "Email: {$email}");

            $exito = true;
        }
    }
}
$trial_dias_display = (int)config_valor('trial_dias', '14');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body class="auth-body">

<div class="auth-wrap">
    <div class="auth-card">

        <a href="<?= BASE_URL ?>" class="auth-logo"><?= APP_NOMBRE ?></a>

        <?php if ($exito): ?>
            <h1 class="auth-titulo">¡Revisá tu email!</h1>
            <p class="auth-sub">Te enviamos un link para verificar tu cuenta.</p>
            <div class="alerta alerta-exito" style="margin:1.5rem 0">
                <i class="bi bi-envelope-check"></i>
                Enviamos un email a <strong><?= h($_POST['email'] ?? '') ?></strong>.<br>
                Hacé clic en el link para activar tu cuenta.
            </div>
            <a href="<?= BASE_URL ?>/login.php" class="btn-primario btn-full" style="text-decoration:none;display:block;text-align:center">
                Ir al login
            </a>

        <?php else: ?>
            <h1 class="auth-titulo">Crear cuenta gratis</h1>
            <p class="auth-sub"><?= $trial_dias_display ?> días de prueba sin tarjeta de crédito</p>

            <?php if ($error): ?>
            <div class="alerta alerta-error">
                <i class="bi bi-exclamation-circle"></i> <?= h($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrf_campo() ?>

                <div class="campo-grupo">
                    <label class="campo-label">Nombre</label>
                    <input type="text" name="nombre" class="campo-input"
                        value="<?= h($_POST['nombre'] ?? '') ?>"
                        placeholder="Tu nombre o empresa" autofocus required>
                </div>

                <div class="campo-grupo">
                    <label class="campo-label">Email</label>
                    <input type="email" name="email" class="campo-input"
                        value="<?= h($_POST['email'] ?? '') ?>"
                        placeholder="tu@email.com" required>
                </div>

                <div class="campo-grupo">
                    <label class="campo-label">Contraseña</label>
                    <input type="password" name="password" class="campo-input"
                        placeholder="Mínimo 8 caracteres" required>
                </div>

                <div class="campo-grupo">
                    <label class="campo-label">Confirmar contraseña</label>
                    <input type="password" name="password2" class="campo-input"
                        placeholder="Repetir contraseña" required>
                </div>

                <button type="submit" class="btn-primario btn-full">
                    Crear cuenta <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <p class="auth-footer">
                ¿Ya tenés cuenta? <a href="<?= BASE_URL ?>/login.php">Ingresá</a>
            </p>
        <?php endif; ?>

    </div>
</div>

<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
