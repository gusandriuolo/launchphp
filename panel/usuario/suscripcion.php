<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();
$flash   = flash_get();

$plan = null;
if ($usuario['plan_id']) {
    $plan = DB::uno('SELECT * FROM planes WHERE id = ?', [$usuario['plan_id']]);
}

$modulos_plan = [];
if ($usuario['plan_id']) {
    $modulos_plan = DB::todos(
        'SELECT m.nombre, m.icono FROM modulos m
         JOIN plan_modulos pm ON pm.modulo_id = m.id
         WHERE pm.plan_id = ? AND m.activo = 1
         ORDER BY m.orden, m.nombre',
        [$usuario['plan_id']]
    );
}

$historial = DB::todos(
    'SELECT s.*, p.nombre AS plan_nombre
     FROM suscripciones s
     LEFT JOIN planes p ON p.id = s.plan_id
     WHERE s.usuario_id = ?
     ORDER BY s.creado_en DESC
     LIMIT 12',
    [(int)$usuario['id']]
);

$dias_trial = 0;
if ($usuario['estado'] === 'trial' && !empty($usuario['trial_hasta'])) {
    $dias_trial = dias_trial($usuario['trial_hasta']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suscripción · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Suscripción</div>
        </header>

        <main class="panel-cuerpo">

            <?php if ($flash): ?>
            <div id="flash-msg" data-tipo="<?= h($flash['tipo']) ?>" data-mensaje="<?= h($flash['mensaje']) ?>"></div>
            <?php endif; ?>

            <div style="display:grid;gap:1rem;max-width:700px">

                <!-- Estado actual -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Estado de tu cuenta</div></div>
                    <div class="card-body">

                        <?php if ($usuario['estado'] === 'trial'): ?>
                        <div class="alerta alerta-<?= $dias_trial <= 3 ? 'advertencia' : 'info' ?>">
                            <i class="bi bi-clock"></i>
                            <div>
                                <strong>Período de prueba activo</strong><br>
                                Te quedan <strong><?= $dias_trial ?> día<?= $dias_trial !== 1 ? 's' : '' ?></strong>
                                de prueba gratuita<?php if ($usuario['trial_hasta']): ?> (vence el <?= fmt_fecha($usuario['trial_hasta']) ?>)<?php endif; ?>.
                                <?php if ($dias_trial <= 5): ?><br>Contactá al equipo para continuar usando el sistema.<?php endif; ?>
                            </div>
                        </div>

                        <?php elseif ($usuario['estado'] === 'activo'): ?>
                        <div class="alerta alerta-exito">
                            <i class="bi bi-check-circle"></i>
                            <div><strong>Cuenta activa</strong> — Tu suscripción está al día.</div>
                        </div>

                        <?php elseif ($usuario['estado'] === 'suspendido'): ?>
                        <div class="alerta alerta-error">
                            <i class="bi bi-exclamation-triangle"></i>
                            <div><strong>Cuenta suspendida</strong><br>Tu acceso está limitado por falta de pago. Contactá al equipo para regularizar.</div>
                        </div>

                        <?php else: ?>
                        <div class="alerta alerta-error">
                            <i class="bi bi-x-circle"></i>
                            <div><strong>Cuenta cancelada.</strong></div>
                        </div>
                        <?php endif; ?>

                        <div style="margin-top:1.25rem;display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                            <div>
                                <div style="font-size:.78rem;color:var(--texto-3);margin-bottom:.2rem">Plan actual</div>
                                <div style="font-weight:600">
                                    <?= $plan ? h($plan['nombre']) : '<em style="color:var(--texto-3)">Sin plan</em>' ?>
                                </div>
                                <?php if ($plan): ?>
                                <div style="font-size:.82rem;color:var(--texto-3)"><?= $plan['precio'] > 0 ? fmt_dinero($plan['precio']) . '/mes' : 'Gratuito' ?></div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div style="font-size:.78rem;color:var(--texto-3);margin-bottom:.2rem">Estado</div>
                                <?php
                                $badge_estado = match($usuario['estado']) {
                                    'trial'      => ['badge-info',        'Período de prueba'],
                                    'activo'     => ['badge-exito',       'Activo'],
                                    'suspendido' => ['badge-advertencia', 'Suspendido'],
                                    'cancelado'  => ['badge-neutral',     'Cancelado'],
                                    default      => ['badge-neutral',      $usuario['estado']],
                                };
                                ?>
                                <span class="badge <?= $badge_estado[0] ?>"><?= $badge_estado[1] ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Módulos incluidos -->
                <?php if ($plan && !empty($modulos_plan)): ?>
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Módulos incluidos en tu plan</div></div>
                    <div class="card-body">
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:.6rem">
                            <?php foreach ($modulos_plan as $mod): ?>
                            <div style="display:flex;align-items:center;gap:.6rem;padding:.5rem .75rem;border-radius:8px;border:1px solid var(--borde);font-size:.85rem">
                                <i class="bi <?= h($mod['icono']) ?>" style="color:var(--primario);font-size:1rem"></i>
                                <?= h($mod['nombre']) ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Historial -->
                <?php if (!empty($historial)): ?>
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Historial de pagos</div></div>
                    <div class="tabla-wrap">
                        <table>
                            <thead><tr><th>Período</th><th>Plan</th><th>Monto</th><th>Estado</th></tr></thead>
                            <tbody>
                            <?php foreach ($historial as $s): ?>
                            <tr>
                                <td style="font-size:.85rem">
                                    <?= $s['fecha_desde'] && $s['fecha_hasta']
                                        ? fmt_fecha($s['fecha_desde']) . ' → ' . fmt_fecha($s['fecha_hasta'])
                                        : fmt_fecha($s['creado_en']) ?>
                                </td>
                                <td><?= $s['plan_nombre'] ? h($s['plan_nombre']) : '—' ?></td>
                                <td><?= fmt_dinero($s['monto']) ?></td>
                                <td>
                                    <?php
                                    $sb = match($s['estado']) {
                                        'pagado' => 'badge-exito', 'pendiente' => 'badge-advertencia',
                                        'vencido' => 'badge-error', default => 'badge-neutral'
                                    };
                                    ?>
                                    <span class="badge <?= $sb ?>"><?= h($s['estado']) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Contacto -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">¿Necesitás cambiar tu plan?</div></div>
                    <div class="card-body">
                        <p style="margin:0 0 .75rem;color:var(--texto-2);font-size:.9rem">
                            Para actualizar, cancelar o consultar tu suscripción, contactate con el equipo.
                        </p>
                        <a href="mailto:<?= h(config_valor('mail_from')) ?>" class="btn-primario btn-sm">
                            <i class="bi bi-envelope"></i> Contactar soporte
                        </a>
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
