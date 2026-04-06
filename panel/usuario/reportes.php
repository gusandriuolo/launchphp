<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();
modulo_guard('reportes');

$uid = (int)$usuario['id'];

// Contactos
$tiene_contactos = modulo_activo('contactos', $uid);
$total_contactos = 0;
$contactos_recientes = [];
if ($tiene_contactos) {
    $total_contactos    = (int)DB::valor('SELECT COUNT(*) FROM contactos WHERE usuario_id=?', [$uid]);
    $contactos_recientes = DB::todos(
        'SELECT nombre, email, empresa, creado_en FROM contactos WHERE usuario_id=? ORDER BY creado_en DESC LIMIT 5',
        [$uid]
    );
}

// Notas
$tiene_notas = modulo_activo('notas', $uid);
$notas_total      = 0;
$notas_pendientes = 0;
$notas_completadas = 0;
$pct_completado   = 0;
$notas_alta       = 0;
$notas_recientes  = [];
if ($tiene_notas) {
    $notas_total      = (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=?', [$uid]);
    $notas_pendientes = (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=? AND completada=0', [$uid]);
    $notas_completadas = (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=? AND completada=1', [$uid]);
    $notas_alta        = (int)DB::valor("SELECT COUNT(*) FROM notas WHERE usuario_id=? AND prioridad='alta' AND completada=0", [$uid]);
    $pct_completado = $notas_total > 0 ? round(($notas_completadas / $notas_total) * 100) : 0;
    $notas_recientes = DB::todos(
        "SELECT titulo, prioridad, completada, creado_en FROM notas WHERE usuario_id=? ORDER BY FIELD(prioridad,'alta','media','baja'), completada ASC, creado_en DESC LIMIT 5",
        [$uid]
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Reportes</div>
        </header>

        <main class="panel-cuerpo">
            <div style="display:grid;gap:1rem">

                <!-- KPIs generales -->
                <div class="kpi-grid">
                    <?php if ($tiene_contactos): ?>
                    <div class="kpi-card">
                        <div class="kpi-label">Contactos</div>
                        <div class="kpi-valor"><?= $total_contactos ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($tiene_notas): ?>
                    <div class="kpi-card">
                        <div class="kpi-label">Notas totales</div>
                        <div class="kpi-valor"><?= $notas_total ?></div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">Pendientes</div>
                        <div class="kpi-valor" style="color:var(--advertencia)"><?= $notas_pendientes ?></div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">Completadas</div>
                        <div class="kpi-valor" style="color:var(--exito)"><?= $notas_completadas ?></div>
                    </div>
                    <?php if ($notas_alta > 0): ?>
                    <div class="kpi-card">
                        <div class="kpi-label">Alta prioridad pendiente</div>
                        <div class="kpi-valor" style="color:var(--error)"><?= $notas_alta ?></div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($tiene_notas && $notas_total > 0): ?>
                <!-- Barra de progreso de tareas -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Progreso de tareas</div></div>
                    <div class="card-body">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem">
                            <span style="font-size:.85rem;color:var(--texto-2)"><?= $notas_completadas ?> de <?= $notas_total ?> completadas</span>
                            <span style="font-weight:700;color:var(--primario)"><?= $pct_completado ?>%</span>
                        </div>
                        <div style="background:var(--borde);border-radius:6px;height:10px;overflow:hidden">
                            <div style="width:<?= $pct_completado ?>%;background:var(--primario);height:100%;border-radius:6px;transition:width .4s"></div>
                        </div>
                        <?php if ($notas_alta > 0): ?>
                        <div style="margin-top:.75rem;padding:.5rem .75rem;background:rgba(239,68,68,.08);border-radius:6px;font-size:.82rem;color:var(--error)">
                            <i class="bi bi-exclamation-triangle"></i>
                            Tenés <strong><?= $notas_alta ?></strong> tarea<?= $notas_alta !== 1 ? 's' : '' ?> de alta prioridad sin completar.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">

                    <!-- Últimos contactos -->
                    <?php if ($tiene_contactos): ?>
                    <div class="card">
                        <div class="card-header">
                            <div class="card-titulo">Últimos contactos</div>
                            <a href="<?= BASE_URL ?>/panel/usuario/contactos.php" style="font-size:.8rem;color:var(--primario)">Ver todos →</a>
                        </div>
                        <?php if (empty($contactos_recientes)): ?>
                        <div class="card-body">
                            <p style="color:var(--texto-3);font-size:.85rem;margin:0">Sin contactos aún.</p>
                        </div>
                        <?php else: ?>
                        <div class="tabla-wrap">
                            <table>
                                <thead><tr><th>Nombre</th><th>Empresa</th></tr></thead>
                                <tbody>
                                <?php foreach ($contactos_recientes as $c): ?>
                                <tr>
                                    <td style="font-size:.85rem">
                                        <div style="font-weight:500"><?= h($c['nombre']) ?></div>
                                        <?php if ($c['email']): ?>
                                        <div style="font-size:.75rem;color:var(--texto-3)"><?= h($c['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:.82rem;color:var(--texto-2)"><?= $c['empresa'] ? h($c['empresa']) : '—' ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Últimas notas -->
                    <?php if ($tiene_notas): ?>
                    <div class="card">
                        <div class="card-header">
                            <div class="card-titulo">Tareas pendientes</div>
                            <a href="<?= BASE_URL ?>/panel/usuario/notas.php?filtro=pendientes" style="font-size:.8rem;color:var(--primario)">Ver todas →</a>
                        </div>
                        <?php if (empty($notas_recientes)): ?>
                        <div class="card-body">
                            <p style="color:var(--texto-3);font-size:.85rem;margin:0">Sin notas aún.</p>
                        </div>
                        <?php else: ?>
                        <div class="tabla-wrap">
                            <table>
                                <thead><tr><th>Tarea</th><th>Prioridad</th></tr></thead>
                                <tbody>
                                <?php foreach ($notas_recientes as $n): ?>
                                <?php
                                $pb = match($n['prioridad']) {
                                    'alta'  => 'badge-error',
                                    'media' => 'badge-advertencia',
                                    default => 'badge-neutral',
                                };
                                ?>
                                <tr>
                                    <td style="font-size:.85rem;<?= $n['completada'] ? 'text-decoration:line-through;color:var(--texto-3)' : '' ?>">
                                        <?= h($n['titulo']) ?>
                                    </td>
                                    <td><span class="badge <?= $pb ?>" style="font-size:.68rem"><?= h($n['prioridad']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>

                <?php if (!$tiene_contactos && !$tiene_notas): ?>
                <div class="estado-vacio">
                    <div class="estado-vacio-icono"><i class="bi bi-bar-chart-line"></i></div>
                    <h4>Sin datos disponibles</h4>
                    <p>Tu plan no incluye los módulos de Contactos ni Notas. Activá alguno para ver reportes.</p>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
