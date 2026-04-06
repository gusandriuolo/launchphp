<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

// ── API JSON ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre    = fmt_nombre(trim($body['nombre'] ?? ''));
        $email     = strtolower(trim($body['email'] ?? ''));
        $pass      = $body['password'] ?? '';
        $plan_id   = (int)($body['plan_id'] ?? 0) ?: null;
        $estado    = $body['estado'] ?? 'trial';
        $verificado = !empty($body['email_verificado']);

        if (!$nombre) json_error('El nombre es requerido');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email inválido');
        if (strlen($pass) < 6) json_error('La contraseña debe tener al menos 6 caracteres');
        if (DB::valor('SELECT id FROM usuarios WHERE email = ?', [$email])) json_error('Ya existe un usuario con ese email');

        $estados_validos = ['trial', 'activo', 'suspendido', 'cancelado'];
        if (!in_array($estado, $estados_validos)) $estado = 'trial';

        $trial_hasta = null;
        if ($estado === 'trial') {
            $dias = (int)config_valor('trial_dias', '14');
            $trial_hasta = date('Y-m-d', strtotime("+{$dias} days"));
        }

        $hash  = password_hash($pass, PASSWORD_DEFAULT);
        $token = $verificado ? null : generar_token();

        $id = DB::insertar(
            'INSERT INTO usuarios (nombre, email, password, plan_id, trial_hasta, estado, email_verificado, token_verificacion)
             VALUES (?,?,?,?,?,?,?,?)',
            [$nombre, $email, $hash, $plan_id, $trial_hasta, $estado, $verificado ? 1 : 0, $token]
        );

        auditar('usuarios', 'admin', (int)$admin['id'], 'usuario_creado', "Email: {$email}");
        json_ok(['id' => (int)$id, 'nombre' => $nombre, 'email' => $email, 'estado' => $estado]);
    }

    json_error('Acción desconocida');
}

// ── Listado ───────────────────────────────────────────────────
$buscar = trim($_GET['q']      ?? '');
$estado = trim($_GET['estado'] ?? '');
$pag    = max(1, (int)($_GET['pag'] ?? 1));
$por_pag = 25;

$where  = '1=1';
$params = [];
if ($buscar) {
    $where   .= ' AND (u.nombre LIKE ? OR u.email LIKE ?)';
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}
if ($estado) {
    $where   .= ' AND u.estado = ?';
    $params[] = $estado;
}

$total   = (int)DB::valor("SELECT COUNT(*) FROM usuarios u WHERE $where", $params);
$offset  = ($pag - 1) * $por_pag;
$paginas = (int)ceil($total / $por_pag);

$usuarios = DB::todos(
    "SELECT u.*, p.nombre AS plan_nombre
     FROM usuarios u
     LEFT JOIN planes p ON p.id = u.plan_id
     WHERE $where
     ORDER BY u.creado_en DESC
     LIMIT $por_pag OFFSET $offset",
    $params
);

$planes = DB::todos('SELECT id, nombre FROM planes WHERE activo = 1 ORDER BY precio');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Usuarios</div>
        </header>

        <main class="panel-cuerpo">

            <!-- Filtros -->
            <form method="get" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem">
                <div class="campo-grupo" style="margin:0;flex:1;min-width:180px">
                    <label class="campo-label">Buscar</label>
                    <input type="text" name="q" value="<?= h($buscar) ?>" placeholder="Nombre o email…" class="campo-input">
                </div>
                <div class="campo-grupo" style="margin:0">
                    <label class="campo-label">Estado</label>
                    <select name="estado" class="campo-input">
                        <option value="">Todos</option>
                        <option value="trial"      <?= $estado === 'trial'      ? 'selected' : '' ?>>Trial</option>
                        <option value="activo"     <?= $estado === 'activo'     ? 'selected' : '' ?>>Activo</option>
                        <option value="suspendido" <?= $estado === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                        <option value="cancelado"  <?= $estado === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
                    </select>
                </div>
                <button type="submit" class="btn-primario btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <?php if ($buscar || $estado): ?>
                <a href="usuarios.php" class="btn-secundario btn-sm">Limpiar</a>
                <?php endif; ?>
                <button type="button" class="btn-primario btn-sm" style="margin-left:auto" onclick="abrirModalNuevo()">
                    <i class="bi bi-plus-lg"></i> Nuevo usuario
                </button>
            </form>

            <div style="font-size:.82rem;color:var(--texto-3);margin-bottom:.75rem">
                <?= number_format($total) ?> usuario<?= $total !== 1 ? 's' : '' ?>
            </div>

            <!-- Tabla -->
            <?php if (empty($usuarios)): ?>
            <div class="estado-vacio">
                <div class="estado-vacio-icono"><i class="bi bi-people"></i></div>
                <h4>Sin usuarios</h4>
                <p>No hay usuarios que coincidan con los filtros.</p>
            </div>
            <?php else: ?>
            <div class="card tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Plan</th>
                            <th>Estado</th>
                            <th>Trial hasta</th>
                            <th>Registro</th>
                            <th class="th-c"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><strong><?= h($u['nombre']) ?></strong></td>
                        <td style="color:var(--texto-2);font-size:.88rem"><?= h($u['email']) ?></td>
                        <td><?= $u['plan_nombre'] ? h($u['plan_nombre']) : '<span style="color:var(--texto-3)">—</span>' ?></td>
                        <td>
                            <?php
                            $badge = match($u['estado']) {
                                'activo'     => 'badge-exito',
                                'trial'      => 'badge-info',
                                'suspendido' => 'badge-advertencia',
                                'cancelado'  => 'badge-error',
                                default      => 'badge-neutral',
                            };
                            $labels = ['activo'=>'Activo','trial'=>'Trial','suspendido'=>'Suspendido','cancelado'=>'Cancelado'];
                            ?>
                            <span class="badge <?= $badge ?>"><?= $labels[$u['estado']] ?? h($u['estado']) ?></span>
                        </td>
                        <td style="font-size:.82rem;color:var(--texto-3)">
                            <?= $u['trial_hasta'] ? fmt_fecha($u['trial_hasta']) : '—' ?>
                        </td>
                        <td style="font-size:.82rem;color:var(--texto-3)"><?= fmt_fecha($u['creado_en']) ?></td>
                        <td class="td-c">
                            <div class="tabla-acciones">
                                <a href="usuario_ficha.php?id=<?= $u['id'] ?>" class="btn-icono" title="Ver ficha">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($paginas > 1): ?>
            <div class="paginacion" style="margin-top:1rem">
                <?php
                $qs = http_build_query(array_filter(['q'=>$buscar,'estado'=>$estado]));
                $bu = 'usuarios.php?' . ($qs ? $qs . '&' : '');
                ?>
                <?php if ($pag > 1): ?><a href="<?= $bu ?>pag=<?= $pag-1 ?>" class="pag-btn">‹ Anterior</a><?php endif; ?>
                <span class="pag-info">Página <?= $pag ?> de <?= $paginas ?></span>
                <?php if ($pag < $paginas): ?><a href="<?= $bu ?>pag=<?= $pag+1 ?>" class="pag-btn">Siguiente ›</a><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>

        </main>
    </div>
</div>

<!-- Modal nuevo usuario -->
<div id="modal-nuevo" class="modal-overlay" style="display:none">
    <div class="modal-caja" style="max-width:480px">
        <div class="modal-header">
            <div class="modal-titulo">Nuevo usuario</div>
            <button class="btn-icono" onclick="cerrarModalNuevo()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="form-nuevo" novalidate>
        <div class="modal-body">
            <div class="campo-grupo">
                <label class="campo-label">Nombre *</label>
                <input type="text" id="nu-nombre" class="campo-input" required placeholder="Nombre completo">
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Email *</label>
                <input type="email" id="nu-email" class="campo-input" required placeholder="email@ejemplo.com">
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Contraseña *</label>
                <input type="password" id="nu-pass" class="campo-input" required placeholder="Mínimo 6 caracteres">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                <div class="campo-grupo">
                    <label class="campo-label">Plan</label>
                    <select id="nu-plan" class="campo-input">
                        <option value="">Sin plan</option>
                        <?php foreach ($planes as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= h($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Estado inicial</label>
                    <select id="nu-estado" class="campo-input">
                        <option value="trial">Trial</option>
                        <option value="activo">Activo</option>
                        <option value="suspendido">Suspendido</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:.5rem">
                <input type="checkbox" id="nu-verificado" style="width:16px;height:16px;accent-color:var(--primario)">
                <label for="nu-verificado" style="font-size:.85rem;color:var(--texto-2);cursor:pointer">Marcar email como verificado</label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secundario" onclick="cerrarModalNuevo()">Cancelar</button>
            <button type="submit" class="btn-primario"><i class="bi bi-person-plus"></i> Crear usuario</button>
        </div>
        </form>
    </div>
</div>

<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
function abrirModalNuevo() {
    const m = document.getElementById('modal-nuevo');
    m.style.display = 'flex';
    document.getElementById('nu-nombre').focus();
}
function cerrarModalNuevo() {
    document.getElementById('modal-nuevo').style.display = 'none';
    document.getElementById('form-nuevo').reset();
}
document.getElementById('modal-nuevo').addEventListener('click', e => {
    if (e.target === document.getElementById('modal-nuevo')) cerrarModalNuevo();
});

document.getElementById('form-nuevo').addEventListener('submit', async e => {
    e.preventDefault();
    const datos = {
        accion:           'crear',
        nombre:           document.getElementById('nu-nombre').value.trim(),
        email:            document.getElementById('nu-email').value.trim(),
        password:         document.getElementById('nu-pass').value,
        plan_id:          document.getElementById('nu-plan').value,
        estado:           document.getElementById('nu-estado').value,
        email_verificado: document.getElementById('nu-verificado').checked,
    };
    try {
        const r = await apiPost(location.href, datos);
        if (r.ok) {
            showToast('Usuario creado correctamente', 'ok');
            cerrarModalNuevo();
            setTimeout(() => location.reload(), 900);
        } else {
            showToast(r.error || 'Error al crear usuario', 'err');
        }
    } catch(err) {
        showToast('Error de conexión', 'err');
    }
});
</script>
</body>
</html>
