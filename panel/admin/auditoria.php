<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

// Filtros
$q       = trim($_GET['q']      ?? '');
$origen  = trim($_GET['origen'] ?? '');
$tipo    = trim($_GET['tipo']   ?? '');
$accion  = trim($_GET['accion'] ?? '');
$desde   = trim($_GET['desde']  ?? '');
$hasta   = trim($_GET['hasta']  ?? '');
$pag     = max(1, (int)($_GET['pag'] ?? 1));
$por_pag = 50;

$where  = '1=1';
$params = [];

if ($q) {
    $where   .= ' AND (a.descripcion LIKE ? OR a.accion LIKE ? OR a.ip LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($origen) { $where .= ' AND a.origen = ?';     $params[] = $origen; }
if ($tipo)   { $where .= ' AND a.actor_tipo = ?'; $params[] = $tipo; }
if ($accion) { $where .= ' AND a.accion = ?';     $params[] = $accion; }
if ($desde)  { $where .= ' AND DATE(a.creado_en) >= ?'; $params[] = $desde; }
if ($hasta)  { $where .= ' AND DATE(a.creado_en) <= ?'; $params[] = $hasta; }

$total = (int)DB::valor("SELECT COUNT(*) FROM auditoria a WHERE $where", $params);
$offset = ($pag - 1) * $por_pag;
$paginas = (int)ceil($total / $por_pag);

$registros = DB::todos(
    "SELECT a.*,
            CASE WHEN a.actor_tipo = 'admin'  THEN (SELECT nombre FROM admins  WHERE id = a.actor_id)
                 WHEN a.actor_tipo = 'usuario' THEN (SELECT nombre FROM usuarios WHERE id = a.actor_id)
            END AS actor_nombre
     FROM auditoria a
     WHERE $where
     ORDER BY a.creado_en DESC
     LIMIT $por_pag OFFSET $offset",
    $params
);

// Para los filtros de selects
$origenes_disponibles = DB::todos('SELECT DISTINCT origen FROM auditoria ORDER BY origen');
$acciones_disponibles = DB::todos('SELECT DISTINCT accion FROM auditoria ORDER BY accion');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Auditoría</div>
        </header>

        <main class="panel-cuerpo">

            <!-- Filtros -->
            <form method="get" class="card" style="margin-bottom:1rem">
                <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.75rem;align-items:end">
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Buscar</label>
                        <input type="text" name="q" value="<?= h($q) ?>" placeholder="acción, descripción, IP…" class="campo-input">
                    </div>
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Origen</label>
                        <select name="origen" class="campo-input">
                            <option value="">Todos</option>
                            <?php foreach ($origenes_disponibles as $o): ?>
                            <option value="<?= h($o['origen']) ?>" <?= $origen === $o['origen'] ? 'selected' : '' ?>><?= h($o['origen']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Actor</label>
                        <select name="tipo" class="campo-input">
                            <option value="">Todos</option>
                            <option value="admin"  <?= $tipo === 'admin'  ? 'selected' : '' ?>>Admin</option>
                            <option value="usuario" <?= $tipo === 'usuario' ? 'selected' : '' ?>>Usuario</option>
                        </select>
                    </div>
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Acción</label>
                        <select name="accion" class="campo-input">
                            <option value="">Todas</option>
                            <?php foreach ($acciones_disponibles as $ac): ?>
                            <option value="<?= h($ac['accion']) ?>" <?= $accion === $ac['accion'] ? 'selected' : '' ?>><?= h($ac['accion']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Desde</label>
                        <input type="date" name="desde" value="<?= h($desde) ?>" class="campo-input">
                    </div>
                    <div class="campo-grupo" style="margin:0">
                        <label class="campo-label">Hasta</label>
                        <input type="date" name="hasta" value="<?= h($hasta) ?>" class="campo-input">
                    </div>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <button type="submit" class="btn-primario btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                        <a href="auditoria.php" class="btn-secundario btn-sm">Limpiar</a>
                    </div>
                    <div style="font-size:.82rem;color:var(--texto-3);align-self:center">
                        <?= number_format($total) ?> registro<?= $total !== 1 ? 's' : '' ?>
                    </div>
                </div>
            </form>

            <!-- Tabla -->
            <?php if (empty($registros)): ?>
            <div class="estado-vacio">
                <div class="estado-vacio-icono"><i class="bi bi-shield-check"></i></div>
                <h4>Sin registros</h4>
                <p>No hay eventos de auditoría que coincidan con los filtros.</p>
            </div>
            <?php else: ?>
            <div class="card tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:140px">Fecha</th>
                            <th style="width:90px">Origen</th>
                            <th style="width:75px">Actor</th>
                            <th>Nombre</th>
                            <th style="width:130px">Acción</th>
                            <th>Descripción</th>
                            <th style="width:110px">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr>
                        <td style="font-size:.78rem;color:var(--texto-3);white-space:nowrap">
                            <?= fmt_fecha_hora($r['creado_en']) ?>
                        </td>
                        <td>
                            <code style="font-size:.75rem;color:var(--primario)"><?= h($r['origen']) ?></code>
                        </td>
                        <td>
                            <?php if ($r['actor_tipo'] === 'admin'): ?>
                            <span class="badge badge-advertencia" style="font-size:.68rem">admin</span>
                            <?php else: ?>
                            <span class="badge badge-info" style="font-size:.68rem">usuario</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:.85rem">
                            <?php if ($r['actor_nombre']): ?>
                                <?= h($r['actor_nombre']) ?>
                                <span style="color:var(--texto-3);font-size:.75rem">#<?= $r['actor_id'] ?></span>
                            <?php elseif ($r['actor_id'] === 0): ?>
                                <span style="color:var(--texto-3)">desconocido</span>
                            <?php else: ?>
                                <span style="color:var(--texto-3)">#<?= $r['actor_id'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $badge_accion = match(true) {
                                str_contains($r['accion'], 'fallido') => 'badge-error',
                                str_contains($r['accion'], 'ok')      => 'badge-exito',
                                str_contains($r['accion'], 'elimina') => 'badge-error',
                                default => 'badge-neutral',
                            };
                            ?>
                            <span class="badge <?= $badge_accion ?>" style="font-size:.72rem"><?= h($r['accion']) ?></span>
                        </td>
                        <td style="font-size:.82rem;color:var(--texto-2)">
                            <?= h($r['descripcion'] ?: '—') ?>
                        </td>
                        <td style="font-size:.75rem;color:var(--texto-3);font-family:monospace">
                            <?= h($r['ip'] ?: '—') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <?php if ($paginas > 1): ?>
            <div class="paginacion" style="margin-top:1rem">
                <?php
                $qs = http_build_query(array_filter(['q'=>$q,'origen'=>$origen,'tipo'=>$tipo,'accion'=>$accion,'desde'=>$desde,'hasta'=>$hasta]));
                $base_url = 'auditoria.php?' . ($qs ? $qs . '&' : '');
                ?>
                <?php if ($pag > 1): ?>
                <a href="<?= $base_url ?>pag=<?= $pag - 1 ?>" class="pag-btn">‹ Anterior</a>
                <?php endif; ?>
                <span class="pag-info">Página <?= $pag ?> de <?= $paginas ?></span>
                <?php if ($pag < $paginas): ?>
                <a href="<?= $base_url ?>pag=<?= $pag + 1 ?>" class="pag-btn">Siguiente ›</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php endif; ?>

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
