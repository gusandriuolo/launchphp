<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

// KPIs
$total_usuarios   = DB::valor('SELECT COUNT(*) FROM usuarios');
$usuarios_trial   = DB::valor("SELECT COUNT(*) FROM usuarios WHERE estado = 'trial'");
$usuarios_activos = DB::valor("SELECT COUNT(*) FROM usuarios WHERE estado = 'activo'");
$usuarios_susp    = DB::valor("SELECT COUNT(*) FROM usuarios WHERE estado IN ('suspendido','cancelado')");

// Últimos registros
$ultimos = DB::todos(
    'SELECT u.*, p.nombre AS plan_nombre
     FROM usuarios u
     LEFT JOIN planes p ON p.id = u.plan_id
     ORDER BY u.creado_en DESC LIMIT 10'
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · Admin · <?= APP_NOMBRE ?></title>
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
            <button class="btn-hamburger" id="btn-hamburger"><i class="bi bi-list"></i></button>
            <div>
                <div class="panel-titulo">Dashboard</div>
                <div class="panel-subtitulo">Resumen general del sistema</div>
            </div>
        </header>

        <main class="panel-cuerpo">

            <!-- KPIs -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Total usuarios</div>
                    <div class="kpi-valor"><?= $total_usuarios ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">En trial</div>
                    <div class="kpi-valor" style="color:var(--advertencia)"><?= $usuarios_trial ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Activos</div>
                    <div class="kpi-valor" style="color:var(--exito)"><?= $usuarios_activos ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Suspendidos</div>
                    <div class="kpi-valor" style="color:var(--error)"><?= $usuarios_susp ?></div>
                </div>
            </div>

            <!-- Últimos registros -->
            <div class="card">
                <div class="card-header">
                    <div class="card-titulo">Últimos registros</div>
                    <a href="<?= BASE_URL ?>/panel/admin/usuarios.php" class="btn-secundario btn-sm">
                        Ver todos <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Plan</th>
                                <th>Estado</th>
                                <th>Registrado</th>
                                <th class="th-c">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($ultimos)): ?>
                            <tr><td colspan="6">
                                <div class="estado-vacio">
                                    <div class="estado-vacio-icono"><i class="bi bi-people"></i></div>
                                    <h4>Sin registros aún</h4>
                                    <p>Los usuarios que se registren aparecerán acá.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($ultimos as $t): ?>
                            <tr>
                                <td><strong><?= h($t['nombre']) ?></strong></td>
                                <td style="color:var(--texto-2)"><?= h($t['email']) ?></td>
                                <td><?= h($t['plan_nombre'] ?? '—') ?></td>
                                <td>
                                    <?php
                                    $badge = match($t['estado']) {
                                        'activo'     => 'badge-exito',
                                        'trial'      => 'badge-info',
                                        'suspendido' => 'badge-error',
                                        'cancelado'  => 'badge-neutral',
                                        default      => 'badge-neutral',
                                    };
                                    $labels = ['activo'=>'Activo','trial'=>'Trial','suspendido'=>'Suspendido','cancelado'=>'Cancelado'];
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= $labels[$t['estado']] ?? h($t['estado']) ?></span>
                                </td>
                                <td style="color:var(--texto-3)"><?= fmt_fecha($t['creado_en']) ?></td>
                                <td class="td-c">
                                    <a href="<?= BASE_URL ?>/panel/admin/usuario_ficha.php?id=<?= $t['id'] ?>" class="btn-icono" title="Ver ficha">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
