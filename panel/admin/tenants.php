<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

// Búsqueda y filtros
$buscar = trim($_GET['q'] ?? '');
$estado = $_GET['estado'] ?? '';

$where = '1=1';
$params = [];
if ($buscar) {
    $where .= ' AND (t.nombre LIKE ? OR t.email LIKE ?)';
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}
if ($estado) {
    $where .= ' AND t.estado = ?';
    $params[] = $estado;
}

$tenants = DB::todos(
    "SELECT t.*, p.nombre AS plan_nombre
     FROM tenants t
     LEFT JOIN planes p ON p.id = t.plan_id
     WHERE $where
     ORDER BY t.creado_en DESC",
    $params
);
$planes = DB::todos('SELECT id, nombre FROM planes WHERE activo = 1 ORDER BY precio');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenants · Admin · <?= APP_NOMBRE ?></title>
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
                <div class="panel-titulo">Tenants</div>
                <div class="panel-subtitulo"><?= count($tenants) ?> registros encontrados</div>
            </div>
        </header>

        <main class="panel-cuerpo">

            <!-- Filtros -->
            <form method="GET" class="card card-body mb-3" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end">
                <div style="flex:1;min-width:200px">
                    <label class="campo-label">Buscar</label>
                    <input type="text" name="q" class="campo-input" value="<?= h($buscar) ?>" placeholder="Nombre o email...">
                </div>
                <div style="min-width:160px">
                    <label class="campo-label">Estado</label>
                    <select name="estado" class="campo-select">
                        <option value="">Todos</option>
                        <option value="trial"      <?= $estado === 'trial'      ? 'selected' : '' ?>>Trial</option>
                        <option value="activo"     <?= $estado === 'activo'     ? 'selected' : '' ?>>Activo</option>
                        <option value="suspendido" <?= $estado === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                        <option value="cancelado"  <?= $estado === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
                    </select>
                </div>
                <div style="display:flex;gap:.5rem">
                    <button type="submit" class="btn-primario">Filtrar</button>
                    <?php if ($buscar || $estado): ?>
                    <a href="?" class="btn-secundario">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Tabla -->
            <div class="card tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Plan</th>
                            <th>Estado</th>
                            <th>Trial hasta</th>
                            <th>Registrado</th>
                            <th class="th-c">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($tenants)): ?>
                        <tr><td colspan="7">
                            <div class="estado-vacio">
                                <div class="estado-vacio-icono"><i class="bi bi-people"></i></div>
                                <h4>Sin resultados</h4>
                                <p>No hay tenants que coincidan con los filtros.</p>
                            </div>
                        </td></tr>
                    <?php else: ?>
                        <?php
                        $badge_map = ['activo'=>'badge-exito','trial'=>'badge-info','suspendido'=>'badge-error','cancelado'=>'badge-neutral'];
                        $label_map = ['activo'=>'Activo','trial'=>'Trial','suspendido'=>'Suspendido','cancelado'=>'Cancelado'];
                        foreach ($tenants as $t):
                        ?>
                        <tr>
                            <td>
                                <strong><?= h($t['nombre']) ?></strong>
                                <?php if (!$t['email_verificado']): ?>
                                <span class="badge badge-adv" style="font-size:.62rem">Sin verificar</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--texto-2)"><?= h($t['email']) ?></td>
                            <td><?= h($t['plan_nombre'] ?? '—') ?></td>
                            <td><span class="badge <?= $badge_map[$t['estado']] ?? 'badge-neutral' ?>"><?= $label_map[$t['estado']] ?? h($t['estado']) ?></span></td>
                            <td style="color:var(--texto-3)"><?= $t['trial_hasta'] ? fmt_fecha($t['trial_hasta']) : '—' ?></td>
                            <td style="color:var(--texto-3)"><?= fmt_fecha($t['creado_en']) ?></td>
                            <td class="td-c">
                                <div class="tabla-acciones">
                                    <a href="tenant_ficha.php?id=<?= $t['id'] ?>" class="btn-icono" title="Ver ficha">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
