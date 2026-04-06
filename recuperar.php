<?php
require_once __DIR__ . '/config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';
require_once ROOT . '/includes/mail.php';

iniciar_sesion();

$error = '';
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verificar($_POST['_csrf'] ?? null)) {
        $error = 'Token inválido. Recargá la página.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El email no es válido.';
        } else {
            $usuario = DB::uno('SELECT * FROM usuarios WHERE email = ?', [$email]);

            // Siempre mostrar éxito aunque no exista el email (evitar enumeración)
            if ($usuario) {
                // Invalidar tokens anteriores
                DB::consulta('UPDATE recuperaciones SET usado = 1 WHERE email = ?', [$email]);

                $token = generar_token();
                DB::insertar(
                    'INSERT INTO recuperaciones (email, token, expira_en) VALUES (?, ?, ?)',
                    [$email, $token, date('Y-m-d H:i:s', strtotime('+2 hours'))]
                );

                enviar_mail($email, $usuario['nombre'], 'Recuperar contraseña · ' . APP_NOMBRE, mail_recuperacion($usuario['nombre'], $token));
                auditar('recuperar', 'usuario', (int)$usuario['id'], 'recuperacion_solicitada', '');
            }

            $exito = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-card">
        <a href="<?= BASE_URL ?>" class="auth-logo"><?= APP_NOMBRE ?></a>
        <h1 class="auth-titulo">Recuperar contraseña</h1>

        <?php if ($exito): ?>
            <p class="auth-sub">Si el email existe, te enviamos un link para restablecer tu contraseña.</p>
            <div class="alerta alerta-exito"><i class="bi bi-envelope-check"></i> Revisá tu bandeja de entrada.</div>
            <a href="<?= BASE_URL ?>/login.php" class="btn-secundario btn-full" style="text-decoration:none;display:block;text-align:center;margin-top:1rem">
                ← Volver al login
            </a>

        <?php else: ?>
            <p class="auth-sub">Ingresá tu email y te enviamos un link para restablecer tu contraseña.</p>

            <?php if ($error): ?>
            <div class="alerta alerta-error"><i class="bi bi-exclamation-circle"></i> <?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrf_campo() ?>
                <div class="campo-grupo">
                    <label class="campo-label">Tu email</label>
                    <input type="email" name="email" class="campo-input"
                        value="<?= h($_POST['email'] ?? '') ?>"
                        placeholder="tu@email.com" autofocus required>
                </div>
                <button type="submit" class="btn-primario btn-full">
                    Enviar link <i class="bi bi-send"></i>
                </button>
            </form>
            <p class="auth-footer"><a href="<?= BASE_URL ?>/login.php">← Volver al login</a></p>
        <?php endif; ?>
    </div>
</div>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
