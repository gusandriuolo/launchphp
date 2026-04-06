<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

$id = (int)($_GET['id'] ?? 0);
$tenant = $id ? DB::uno('SELECT t.*, p.nombre AS plan_nombre FROM tenants t LEFT JOIN planes p ON p.id = t.plan_id WHERE t.id = ?', [$id]) : null;
if (!$tenant) {
    flash_set('error', 'Tenant no encontrado.');
    redirigir(BASE_URL . '/panel/admin/tenants.php');
}

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verificar($_POST['_csrf'] ?? null)) {
        flash_set('error', 'Token inválido.');
        redirigir($_SERVER['REQUEST_URI']);
    }

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_plan') {
        $nuevo_plan = (int)$_POST['plan_id'];
        DB::consulta('UPDATE tenants SET plan_id = ? WHERE id = ?', [$nuevo_plan ?: null, $id]);
        auditar('tenant_ficha', 'admin', (int)$admin['id'], 'plan_cambiado', "Tenant #{$id} → plan #{$nuevo_plan}");
        flash_set('exito', 'Plan actualizado.');

    } elseif ($accion === 'cambiar_estado') {
        $nuevo_estado = $_POST['estado'] ?? '';
        $estados_validos = ['trial', 'activo', 'suspendido', 'cancelado'];
        if (in_array($nuevo_estado, $estados_validos)) {
            DB::consulta('UPDATE tenants SET estado = ? WHERE id = ?', [$nuevo_estado, $id]);
            auditar('tenant_ficha', 'admin', (int)$admin['id'], 'estado_cambiado', "Tenant #{$id} → {$nuevo_estado}");
            flash_set('exito', 'Estado actualizado.');
        }
    }

    redirigir(BASE_URL . '/panel/admin/tenant_ficha.php?id=' . $id);
}

$planes  = DB::todos('SELECT id, nombre FROM planes WHERE activo = 1 ORDER BY precio');
$modulos = DB::todos(
    'SELECT m.clave, m.nombre, m.icono FROM modulos m
     JOIN plan_modulos pm ON pm.modulo_id = m.id
     WHERE pm.plan_id = ? AND m.activo = 1 ORDER BY m.orden',
    [$tenant['plan_id'] ?? 0]
);
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($tenant['nombre']) ?> · Admin · <?= APP_NOMBRE ?></title>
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
                <div class="panel-titulo"><?= h($tenant['nombre']) ?></div>
                <div class="panel-subtitulo"><a href="tenants.php" style="color:var(--texto-3)">← Tenants</a></div>
            </div>
        </header>

        <main class="panel-cuerpo">

            <?php if ($flash): ?>
            <div id="flash-msg" data-tipo="<?= h($flash['tipo']) ?>" data-mensaje="<?= h($flash['mensaje']) ?>"></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem">

                <!-- Datos -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Datos de la cuenta</div></div>
                    <div class="card-body" style="display:grid;gap:.6rem">
                        <div style="display:flex;justify-content:space-between;font-size:.875rem">
                            <span style="color:var(--texto-3)">Email</span>
                            <span><?= h($tenant['email']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.875rem">
                            <span style="color:var(--texto-3)">Rol</span>
                            <span><?= h($tenant['rol']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.875rem">
                            <span style="color:var(--texto-3)">Email verificado</span>
                            <span><?= $tenant['email_verificado'] ? '✅ Sí' : '❌ No' ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.875rem">
                            <span style="color:var(--texto-3)">Registrado</span>
                            <span><?= fmt_fecha_hora($tenant['creado_en']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.875rem">
                            <span style="color:var(--texto-3)">Trial hasta</span>
                            <span><?= $tenant['trial_hasta'] ? fmt_fecha($tenant['trial_hasta']) : '—' ?></span>
                        </div>
                    </div>
                </div>

                <!-- Acciones -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Acciones</div></div>
                    <div class="card-body" style="display:grid;gap:1rem">

                        <!-- Cambiar plan -->
                        <form method="POST">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="cambiar_plan">
                            <label class="campo-label">Plan asignado</label>
                            <div style="display:flex;gap:.5rem">
                                <select name="plan_id" class="campo-select" style="flex:1">
                                    <option value="">Sin plan</option>
                                    <?php foreach ($planes as $pl): ?>
                                    <option value="<?= $pl['id'] ?>" <?= $tenant['plan_id'] == $pl['id'] ? 'selected' : '' ?>>
                                        <?= h($pl['nombre']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-primario btn-sm">Guardar</button>
                            </div>
                        </form>

                        <!-- Cambiar estado -->
                        <form method="POST">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="cambiar_estado">
                            <label class="campo-label">Estado de la cuenta</label>
                            <div style="display:flex;gap:.5rem">
                                <select name="estado" class="campo-select" style="flex:1">
                                    <option value="trial"      <?= $tenant['estado'] === 'trial'      ? 'selected' : '' ?>>Trial</option>
                                    <option value="activo"     <?= $tenant['estado'] === 'activo'     ? 'selected' : '' ?>>Activo</option>
                                    <option value="suspendido" <?= $tenant['estado'] === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                                    <option value="cancelado"  <?= $tenant['estado'] === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
                                </select>
                                <button type="submit" class="btn-primario btn-sm">Guardar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Módulos del plan -->
            <div class="card">
                <div class="card-header"><div class="card-titulo">Módulos habilitados en el plan</div></div>
                <div class="card-body">
                    <?php if (empty($modulos)): ?>
                    <p style="color:var(--texto-3);font-size:.875rem;margin:0">Este tenant no tiene módulos habilitados en su plan.</p>
                    <?php else: ?>
                    <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                        <?php foreach ($modulos as $m): ?>
                        <span class="badge badge-info">
                            <i class="bi <?= h($m['icono']) ?>"></i> <?= h($m['nombre']) ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
