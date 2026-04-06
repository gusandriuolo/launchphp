<?php
require_once __DIR__ . '/config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

iniciar_sesion();

$token   = trim($_GET['token'] ?? '');
$pendiente = isset($_GET['pendiente']);
$resultado = null; // 'ok' | 'invalido' | 'ya_verificado'

if ($token) {
    $usuario = DB::uno(
        'SELECT * FROM usuarios WHERE token_verificacion = ? AND email_verificado = 0',
        [$token]
    );

    if ($usuario) {
        DB::consulta(
            'UPDATE usuarios SET email_verificado = 1, token_verificacion = NULL WHERE id = ?',
            [(int)$usuario['id']]
        );
        auditar('verificar', 'usuario', (int)$usuario['id'], 'email_verificado', '');
        flash_set('exito', '¡Tu cuenta fue verificada! Ya podés ingresar.');
        redirigir(BASE_URL . '/login.php');
    } else {
        // Verificar si ya fue verificado antes
        $ya = DB::valor('SELECT id FROM usuarios WHERE token_verificacion = ? AND email_verificado = 1', [$token]);
        $resultado = $ya ? 'ya_verificado' : 'invalido';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-card" style="text-align:center">
        <a href="<?= BASE_URL ?>" class="auth-logo"><?= APP_NOMBRE ?></a>

        <?php if ($pendiente && !$token): ?>
            <div style="font-size:3rem;margin:1rem 0">📧</div>
            <h1 class="auth-titulo">Verificá tu email</h1>
            <p class="auth-sub">Te enviamos un link de verificación. Revisá tu bandeja de entrada (y spam).</p>
            <a href="<?= BASE_URL ?>/login.php" class="btn-primario btn-full" style="text-decoration:none;display:block;text-align:center;margin-top:1.5rem">
                Volver al login
            </a>

        <?php elseif ($resultado === 'invalido'): ?>
            <div style="font-size:3rem;margin:1rem 0">⚠️</div>
            <h1 class="auth-titulo">Link inválido</h1>
            <p class="auth-sub">El link de verificación no es válido o ya expiró.</p>
            <a href="<?= BASE_URL ?>/login.php" class="btn-primario btn-full" style="text-decoration:none;display:block;text-align:center;margin-top:1.5rem">
                Volver al login
            </a>

        <?php elseif ($resultado === 'ya_verificado'): ?>
            <div style="font-size:3rem;margin:1rem 0">✅</div>
            <h1 class="auth-titulo">Ya verificada</h1>
            <p class="auth-sub">Tu cuenta ya fue verificada. Podés ingresar normalmente.</p>
            <a href="<?= BASE_URL ?>/login.php" class="btn-primario btn-full" style="text-decoration:none;display:block;text-align:center;margin-top:1.5rem">
                Ingresar
            </a>
        <?php endif; ?>
    </div>
</div>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
