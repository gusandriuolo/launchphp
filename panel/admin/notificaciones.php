<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'crear') {
        $titulo  = trim($body['titulo']  ?? '');
        $mensaje = trim($body['mensaje'] ?? '');
        $tipo    = $body['tipo']    ?? 'info';
        $destino = $body['destino'] ?? 'todos';
        $dest_id = (int)($body['destino_id'] ?? 0) ?: null;

        if (!$titulo || !$mensaje) json_error('Título y mensaje son requeridos');
        if (!in_array($tipo, ['info','advertencia','urgente'])) $tipo = 'info';
        if (!in_array($destino, ['todos','plan','usuario'])) $destino = 'todos';

        $id = DB::insertar(
            'INSERT INTO notificaciones (titulo, mensaje, tipo, destino, destino_id) VALUES (?,?,?,?,?)',
            [$titulo, $mensaje, $tipo, $destino, $dest_id]
        );
        auditar('notificaciones', 'admin', (int)$admin['id'], 'notificacion_creada', $titulo);
        json_ok(['id' => (int)$id]);
    }

    if ($accion === 'desactivar') {
        $id = (int)($body['id'] ?? 0);
        DB::consulta('UPDATE notificaciones SET activa = 0 WHERE id = ?', [$id]);
        json_ok();
    }

    json_error('Acción desconocida');
}

$notificaciones = DB::todos(
    'SELECT n.*, p.nombre AS plan_nombre, u.nombre AS usuario_nombre
     FROM notificaciones n
     LEFT JOIN planes p ON p.id = n.destino_id AND n.destino = \'plan\'
     LEFT JOIN usuarios u ON u.id = n.destino_id AND n.destino = \'usuario\'
     ORDER BY n.creado_en DESC'
);

$planes   = DB::todos('SELECT id, nombre FROM planes WHERE activo = 1 ORDER BY precio');
$usuarios_lista = DB::todos('SELECT id, nombre, email FROM usuarios ORDER BY nombre LIMIT 200');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Notificaciones</div>
        </header>

        <main class="panel-cuerpo">
            <div style="display:grid;grid-template-columns:1fr 1.5fr;gap:1.25rem;align-items:start">

                <!-- Formulario nueva notificación -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Nueva notificación</div></div>
                    <div class="card-body">
                        <div class="campo-grupo">
                            <label class="campo-label">Título *</label>
                            <input type="text" id="n-titulo" class="campo-input" placeholder="Título de la notificación">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Mensaje *</label>
                            <textarea id="n-mensaje" class="campo-input" rows="3" placeholder="Escribí el mensaje aquí…" style="resize:vertical"></textarea>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                            <div class="campo-grupo">
                                <label class="campo-label">Tipo</label>
                                <select id="n-tipo" class="campo-input">
                                    <option value="info">Info</option>
                                    <option value="advertencia">Advertencia</option>
                                    <option value="urgente">Urgente</option>
                                </select>
                            </div>
                            <div class="campo-grupo">
                                <label class="campo-label">Destino</label>
                                <select id="n-destino" class="campo-input" onchange="toggleDestino(this.value)">
                                    <option value="todos">Todos los usuarios</option>
                                    <option value="plan">Un plan</option>
                                    <option value="usuario">Un usuario</option>
                                </select>
                            </div>
                        </div>
                        <div id="destino-plan" class="campo-grupo" style="display:none">
                            <label class="campo-label">Plan</label>
                            <select id="n-plan" class="campo-input">
                                <?php foreach ($planes as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= h($p['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="destino-usuario" class="campo-grupo" style="display:none">
                            <label class="campo-label">Usuario</label>
                            <select id="n-usuario" class="campo-input">
                                <?php foreach ($usuarios_lista as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= h($u['nombre']) ?> &lt;<?= h($u['email']) ?>&gt;</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn-primario" onclick="crearNotificacion()">
                            <i class="bi bi-bell-fill"></i> Publicar notificación
                        </button>
                    </div>
                </div>

                <!-- Listado -->
                <div>
                    <?php if (empty($notificaciones)): ?>
                    <div class="estado-vacio">
                        <div class="estado-vacio-icono"><i class="bi bi-bell-slash"></i></div>
                        <h4>Sin notificaciones</h4>
                        <p>Creá la primera desde el formulario.</p>
                    </div>
                    <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:.75rem">
                        <?php foreach ($notificaciones as $n): ?>
                        <div id="notif-<?= $n['id'] ?>" class="card" style="<?= !$n['activa'] ? 'opacity:.5' : '' ?>">
                            <div class="card-body" style="padding:1rem">
                                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;margin-bottom:.4rem">
                                    <div style="display:flex;align-items:center;gap:.5rem">
                                        <?php
                                        $tb = match($n['tipo']) {
                                            'urgente' => 'badge-error',
                                            'advertencia' => 'badge-advertencia',
                                            default => 'badge-info'
                                        };
                                        ?>
                                        <span class="badge <?= $tb ?>"><?= h($n['tipo']) ?></span>
                                        <?php if (!$n['activa']): ?>
                                        <span class="badge badge-neutral">Inactiva</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($n['activa']): ?>
                                    <button class="btn-icono" title="Desactivar" onclick="desactivar(<?= $n['id'] ?>)" style="color:var(--error)">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <div style="font-weight:600;margin-bottom:.25rem"><?= h($n['titulo']) ?></div>
                                <div style="font-size:.85rem;color:var(--texto-2);margin-bottom:.5rem"><?= h($n['mensaje']) ?></div>
                                <div style="font-size:.75rem;color:var(--texto-3)">
                                    <?php
                                    $dest_label = match($n['destino']) {
                                        'plan'    => '→ Plan: ' . ($n['plan_nombre'] ?? '#' . $n['destino_id']),
                                        'usuario' => '→ Usuario: ' . ($n['usuario_nombre'] ?? '#' . $n['destino_id']),
                                        default   => '→ Todos',
                                    };
                                    ?>
                                    <?= h($dest_label) ?> · <?= fmt_fecha_hora($n['creado_en']) ?>
                                </div>
                            </div>
                        </div>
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
<script>
function toggleDestino(val) {
    document.getElementById('destino-plan').style.display    = val === 'plan'    ? '' : 'none';
    document.getElementById('destino-usuario').style.display = val === 'usuario' ? '' : 'none';
}

async function crearNotificacion() {
    const destino = document.getElementById('n-destino').value;
    let destino_id = null;
    if (destino === 'plan')    destino_id = document.getElementById('n-plan').value;
    if (destino === 'usuario') destino_id = document.getElementById('n-usuario').value;

    const datos = {
        accion:  'crear',
        titulo:  document.getElementById('n-titulo').value.trim(),
        mensaje: document.getElementById('n-mensaje').value.trim(),
        tipo:    document.getElementById('n-tipo').value,
        destino, destino_id,
    };
    try {
        const r = await apiPost(location.href, datos);
        r.ok ? (showToast('Notificación publicada', 'ok'), setTimeout(() => location.reload(), 900))
             : showToast(r.error, 'err');
    } catch(e) { showToast('Error de conexión', 'err'); }
}

async function desactivar(id) {
    if (!await confirmarAsync('¿Desactivar esta notificación?')) return;
    const r = await apiPost(location.href, { accion: 'desactivar', id });
    if (r.ok) {
        const el = document.getElementById('notif-' + id);
        if (el) el.style.opacity = '.5';
        showToast('Notificación desactivada', 'ok');
    }
}
</script>
</body>
</html>
