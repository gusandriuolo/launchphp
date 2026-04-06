<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

$id      = (int)($_GET['id'] ?? 0);
$usuario = $id ? DB::uno(
    'SELECT u.*, p.nombre AS plan_nombre FROM usuarios u LEFT JOIN planes p ON p.id = u.plan_id WHERE u.id = ?',
    [$id]
) : null;

if (!$usuario) {
    flash_set('error', 'Usuario no encontrado.');
    redirigir(BASE_URL . '/panel/admin/usuarios.php');
}

// ── API JSON ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'cambiar_plan') {
        $nuevo_plan = (int)($body['plan_id'] ?? 0) ?: null;
        DB::consulta('UPDATE usuarios SET plan_id = ? WHERE id = ?', [$nuevo_plan, $id]);
        auditar('usuario_ficha', 'admin', (int)$admin['id'], 'plan_cambiado', "Usuario #{$id} → plan #{$nuevo_plan}");
        json_ok(['mensaje' => 'Plan actualizado']);
    }

    if ($accion === 'cambiar_estado') {
        $nuevo_estado   = $body['estado'] ?? '';
        $estados_validos = ['trial', 'activo', 'suspendido', 'cancelado'];
        if (!in_array($nuevo_estado, $estados_validos)) json_error('Estado inválido');

        $trial_hasta = null;
        if ($nuevo_estado === 'trial') {
            $dias = (int)config_valor('trial_dias', '14');
            $trial_hasta = date('Y-m-d', strtotime("+{$dias} days"));
            DB::consulta('UPDATE usuarios SET estado = ?, trial_hasta = ? WHERE id = ?', [$nuevo_estado, $trial_hasta, $id]);
        } else {
            DB::consulta('UPDATE usuarios SET estado = ? WHERE id = ?', [$nuevo_estado, $id]);
        }
        auditar('usuario_ficha', 'admin', (int)$admin['id'], 'estado_cambiado', "Usuario #{$id} → {$nuevo_estado}");
        json_ok(['mensaje' => 'Estado actualizado']);
    }

    json_error('Acción desconocida');
}

$planes = DB::todos('SELECT id, nombre FROM planes WHERE activo = 1 ORDER BY precio');
$modulos = DB::todos(
    'SELECT m.clave, m.nombre, m.icono FROM modulos m
     JOIN plan_modulos pm ON pm.modulo_id = m.id
     WHERE pm.plan_id = ? AND m.activo = 1 ORDER BY m.orden',
    [$usuario['plan_id'] ?? 0]
);
$suscripciones = DB::todos(
    'SELECT s.*, p.nombre AS plan_nombre FROM suscripciones s
     LEFT JOIN planes p ON p.id = s.plan_id
     WHERE s.usuario_id = ? ORDER BY s.creado_en DESC LIMIT 10',
    [$id]
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($usuario['nombre']) ?> · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">
                <a href="usuarios.php" style="color:var(--texto-3);text-decoration:none">Usuarios</a>
                <span style="color:var(--texto-3);margin:0 .4rem">/</span>
                <?= h($usuario['nombre']) ?>
            </div>
        </header>

        <main class="panel-cuerpo">

            <div id="toast-resultado"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;max-width:900px">

                <!-- Datos del usuario -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Datos</div></div>
                    <div class="card-body">
                        <table style="width:100%;font-size:.88rem;border-collapse:collapse">
                            <?php
                            $rows = [
                                'Nombre'  => h($usuario['nombre']),
                                'Email'   => h($usuario['email']),
                                'Rol'     => h($usuario['rol']),
                                'Verificado' => $usuario['email_verificado'] ? '<span class="badge badge-exito">Sí</span>' : '<span class="badge badge-error">No</span>',
                                'Registro' => fmt_fecha($usuario['creado_en']),
                                'Trial hasta' => $usuario['trial_hasta'] ? fmt_fecha($usuario['trial_hasta']) : '—',
                            ];
                            foreach ($rows as $k => $v): ?>
                            <tr style="border-bottom:1px solid var(--borde)">
                                <td style="padding:.5rem .5rem .5rem 0;color:var(--texto-3);white-space:nowrap;width:40%"><?= $k ?></td>
                                <td style="padding:.5rem 0"><?= $v ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>

                <!-- Estado actual -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Estado y plan</div></div>
                    <div class="card-body" style="display:flex;flex-direction:column;gap:1.25rem">

                        <!-- Cambiar estado -->
                        <div>
                            <label class="campo-label">Estado actual</label>
                            <?php
                            $badge = match($usuario['estado']) {
                                'activo' => 'badge-exito', 'trial' => 'badge-info',
                                'suspendido' => 'badge-advertencia', 'cancelado' => 'badge-error',
                                default => 'badge-neutral'
                            };
                            $labels = ['activo'=>'Activo','trial'=>'Trial','suspendido'=>'Suspendido','cancelado'=>'Cancelado'];
                            ?>
                            <div style="margin-bottom:.75rem">
                                <span class="badge <?= $badge ?>"><?= $labels[$usuario['estado']] ?? h($usuario['estado']) ?></span>
                            </div>
                            <select id="sel-estado" class="campo-input" style="margin-bottom:.5rem">
                                <option value="trial"      <?= $usuario['estado'] === 'trial'      ? 'selected' : '' ?>>Trial</option>
                                <option value="activo"     <?= $usuario['estado'] === 'activo'     ? 'selected' : '' ?>>Activo</option>
                                <option value="suspendido" <?= $usuario['estado'] === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                                <option value="cancelado"  <?= $usuario['estado'] === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
                            </select>
                            <button class="btn-primario btn-sm" onclick="cambiarEstado()">Guardar estado</button>
                        </div>

                        <!-- Cambiar plan -->
                        <div>
                            <label class="campo-label">Plan actual</label>
                            <div style="margin-bottom:.75rem;font-weight:600"><?= $usuario['plan_nombre'] ? h($usuario['plan_nombre']) : '<span style="color:var(--texto-3)">Sin plan</span>' ?></div>
                            <select id="sel-plan" class="campo-input" style="margin-bottom:.5rem">
                                <option value="">Sin plan</option>
                                <?php foreach ($planes as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $usuario['plan_id'] == $p['id'] ? 'selected' : '' ?>><?= h($p['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn-primario btn-sm" onclick="cambiarPlan()">Guardar plan</button>
                        </div>
                    </div>
                </div>

                <!-- Módulos incluidos -->
                <?php if (!empty($modulos)): ?>
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Módulos del plan</div></div>
                    <div class="card-body">
                        <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                            <?php foreach ($modulos as $m): ?>
                            <span style="display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .75rem;border:1px solid var(--borde);border-radius:6px;font-size:.82rem">
                                <i class="bi <?= h($m['icono']) ?>" style="color:var(--primario)"></i>
                                <?= h($m['nombre']) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Historial suscripciones -->
                <?php if (!empty($suscripciones)): ?>
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Suscripciones</div></div>
                    <div class="tabla-wrap">
                        <table>
                            <thead><tr><th>Plan</th><th>Monto</th><th>Estado</th><th>Fecha</th></tr></thead>
                            <tbody>
                            <?php foreach ($suscripciones as $s): ?>
                            <tr>
                                <td><?= $s['plan_nombre'] ? h($s['plan_nombre']) : '—' ?></td>
                                <td>$<?= number_format($s['monto'], 2) ?></td>
                                <td>
                                    <?php
                                    $sb = match($s['estado']) {
                                        'pagado' => 'badge-exito', 'pendiente' => 'badge-advertencia',
                                        'vencido' => 'badge-error', default => 'badge-neutral'
                                    };
                                    ?>
                                    <span class="badge <?= $sb ?>"><?= h($s['estado']) ?></span>
                                </td>
                                <td style="font-size:.8rem;color:var(--texto-3)"><?= fmt_fecha($s['creado_en']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
async function cambiarEstado() {
    const estado = document.getElementById('sel-estado').value;
    const r = await apiPost(location.href, { accion: 'cambiar_estado', estado });
    r.ok ? showToast(r.mensaje, 'ok') : showToast(r.error, 'err');
}
async function cambiarPlan() {
    const plan_id = document.getElementById('sel-plan').value;
    const r = await apiPost(location.href, { accion: 'cambiar_plan', plan_id });
    r.ok ? showToast(r.mensaje, 'ok') : showToast(r.error, 'err');
}
</script>
</body>
</html>
