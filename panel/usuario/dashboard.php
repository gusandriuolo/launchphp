<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();
$flash   = flash_get();

// KPIs de módulos de ejemplo
$total_contactos = modulo_activo('contactos', (int)$usuario['id'])
    ? (int)DB::valor('SELECT COUNT(*) FROM contactos WHERE usuario_id = ?', [(int)$usuario['id']])
    : null;
$notas_pendientes = modulo_activo('notas', (int)$usuario['id'])
    ? (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id = ? AND completada = 0', [(int)$usuario['id']])
    : null;

// Notificaciones activas para este usuario
$plan_id = (int)($usuario['plan_id'] ?? 0);
$notificaciones = DB::todos(
    "SELECT * FROM notificaciones
     WHERE activa = 1
     AND (destino = 'todos'
          OR (destino = 'plan' AND destino_id = ?)
          OR (destino = 'usuario' AND destino_id = ?))
     ORDER BY creado_en DESC",
    [$plan_id, (int)$usuario['id']]
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · <?= APP_NOMBRE ?></title>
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
            <div>
                <div class="panel-titulo">Dashboard</div>
                <div class="panel-subtitulo">Bienvenido, <?= h($usuario['nombre']) ?></div>
            </div>
        </header>

        <main class="panel-cuerpo">

            <?php if ($flash): ?>
            <div id="flash-msg" data-tipo="<?= h($flash['tipo']) ?>" data-mensaje="<?= h($flash['mensaje']) ?>"></div>
            <?php endif; ?>

            <!-- Notificaciones del admin -->
            <?php foreach ($notificaciones as $n): ?>
            <?php
            $alerta_tipo = match($n['tipo']) {
                'urgente'     => 'alerta-error',
                'advertencia' => 'alerta-advertencia',
                default       => 'alerta-info',
            };
            ?>
            <div class="alerta <?= $alerta_tipo ?>" style="margin-bottom:.75rem">
                <i class="bi bi-bell"></i>
                <div>
                    <strong><?= h($n['titulo']) ?></strong><br>
                    <span style="font-size:.9rem"><?= h($n['mensaje']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Badge trial -->
            <?php if ($usuario['estado'] === 'trial'): ?>
            <?php $dias = dias_trial($usuario['trial_hasta'] ?? ''); ?>
            <div class="alerta alerta-<?= $dias <= 3 ? 'advertencia' : 'info' ?>" style="margin-bottom:1.25rem">
                <i class="bi bi-clock"></i>
                <div>
                    <strong>Período de prueba</strong> · Tenés <?= $dias ?> día<?= $dias !== 1 ? 's' : '' ?> restante<?= $dias !== 1 ? 's' : '' ?>.
                    <?php if ($dias <= 3): ?>
                    <a href="<?= BASE_URL ?>/panel/usuario/suscripcion.php" style="margin-left:.5rem">Ver opciones →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- KPIs -->
            <?php if ($total_contactos !== null || $notas_pendientes !== null): ?>
            <div class="kpi-grid" style="margin-bottom:1.25rem">
                <?php if ($total_contactos !== null): ?>
                <div class="kpi-card">
                    <div class="kpi-label">Contactos</div>
                    <div class="kpi-valor"><?= $total_contactos ?></div>
                </div>
                <?php endif; ?>
                <?php if ($notas_pendientes !== null): ?>
                <div class="kpi-card">
                    <div class="kpi-label">Tareas pendientes</div>
                    <div class="kpi-valor" style="color:var(--advertencia)"><?= $notas_pendientes ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Área principal -->
            <div class="card">
                <div class="card-header">
                    <div class="card-titulo">Bienvenido a <?= h(config_valor('app_nombre', APP_NOMBRE)) ?></div>
                </div>
                <div class="card-body">
                    <div class="estado-vacio">
                        <div class="estado-vacio-icono"><i class="bi bi-rocket-takeoff"></i></div>
                        <h4>¡Todo listo para empezar!</h4>
                        <p>
                            Usá el menú lateral para acceder a tus módulos.<br>
                            Reemplazá este bloque con las métricas de tu proyecto.
                        </p>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
