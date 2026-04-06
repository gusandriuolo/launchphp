<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();

// API JSON — sin recarga de página
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'datos') {
        $nombre = fmt_nombre(trim($body['nombre'] ?? ''));
        if (!$nombre) json_error('El nombre es requerido');

        DB::consulta('UPDATE usuarios SET nombre = ? WHERE id = ?', [$nombre, (int)$usuario['id']]);
        $_SESSION['usuario']['nombre'] = $nombre;
        auditar('cuenta', 'usuario', (int)$usuario['id'], 'datos_actualizados', '');
        json_ok(['nombre' => $nombre]);
    }

    if ($accion === 'password') {
        $actual = $body['password_actual'] ?? '';
        $nueva  = $body['password_nueva']  ?? '';
        $nueva2 = $body['password_nueva2'] ?? '';

        if (!password_verify($actual, $usuario['password'])) json_error('La contraseña actual es incorrecta');
        if (strlen($nueva) < 8) json_error('La nueva contraseña debe tener al menos 8 caracteres');
        if ($nueva !== $nueva2) json_error('Las contraseñas nuevas no coinciden');

        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        DB::consulta('UPDATE usuarios SET password = ? WHERE id = ?', [$hash, (int)$usuario['id']]);
        auditar('cuenta', 'usuario', (int)$usuario['id'], 'password_cambiada', '');
        json_ok(['mensaje' => 'Contraseña actualizada']);
    }

    json_error('Acción desconocida');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/panel.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body>
<div class="panel-wrap">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="panel-contenido">
        <header class="panel-header">
            <button class="btn-hamburger"><i class="bi bi-list"></i></button>
            <div class="panel-titulo">Mi cuenta</div>
        </header>

        <main class="panel-cuerpo">
            <div style="display:grid;gap:1rem;max-width:600px">

                <!-- Datos personales -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Datos de la cuenta</div></div>
                    <div class="card-body">
                        <div class="campo-grupo">
                            <label class="campo-label">Nombre</label>
                            <input type="text" id="nombre" class="campo-input" value="<?= h($usuario['nombre']) ?>">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Email</label>
                            <input type="email" class="campo-input" value="<?= h($usuario['email']) ?>" disabled>
                            <div class="campo-ayuda">El email no se puede cambiar desde acá.</div>
                        </div>
                        <button class="btn-primario btn-sm" onclick="guardarDatos()">Guardar cambios</button>
                    </div>
                </div>

                <!-- Cambiar contraseña -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Cambiar contraseña</div></div>
                    <div class="card-body">
                        <div class="campo-grupo">
                            <label class="campo-label">Contraseña actual</label>
                            <input type="password" id="pass-actual" class="campo-input">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Nueva contraseña</label>
                            <input type="password" id="pass-nueva" class="campo-input" placeholder="Mínimo 8 caracteres">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Confirmar nueva contraseña</label>
                            <input type="password" id="pass-nueva2" class="campo-input">
                        </div>
                        <button class="btn-primario btn-sm" onclick="cambiarPassword()">Actualizar contraseña</button>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
async function guardarDatos() {
    const nombre = document.getElementById('nombre').value.trim();
    if (!nombre) { showToast('El nombre es requerido', 'err'); return; }
    const r = await apiPost(location.href, { accion: 'datos', nombre });
    r.ok ? showToast('Datos guardados', 'ok') : showToast(r.error, 'err');
}

async function cambiarPassword() {
    const r = await apiPost(location.href, {
        accion:           'password',
        password_actual:  document.getElementById('pass-actual').value,
        password_nueva:   document.getElementById('pass-nueva').value,
        password_nueva2:  document.getElementById('pass-nueva2').value,
    });
    if (r.ok) {
        showToast(r.mensaje, 'ok');
        document.getElementById('pass-actual').value = '';
        document.getElementById('pass-nueva').value  = '';
        document.getElementById('pass-nueva2').value = '';
    } else {
        showToast(r.error, 'err');
    }
}
</script>
</body>
</html>
