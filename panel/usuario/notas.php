<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();
modulo_guard('notas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'crear') {
        $titulo    = trim($body['titulo']    ?? '');
        $contenido = trim($body['contenido'] ?? '');
        $prioridad = $body['prioridad'] ?? 'media';

        if (!$titulo) json_error('El título es requerido');
        if (!in_array($prioridad, ['baja','media','alta'])) $prioridad = 'media';

        $id = DB::insertar(
            'INSERT INTO notas (usuario_id, titulo, contenido, prioridad) VALUES (?,?,?,?)',
            [(int)$usuario['id'], $titulo, $contenido ?: null, $prioridad]
        );
        json_ok(['id' => (int)$id]);
    }

    if ($accion === 'editar') {
        $id        = (int)($body['id']       ?? 0);
        $titulo    = trim($body['titulo']    ?? '');
        $contenido = trim($body['contenido'] ?? '');
        $prioridad = $body['prioridad'] ?? 'media';

        if (!$titulo) json_error('El título es requerido');
        if (!in_array($prioridad, ['baja','media','alta'])) $prioridad = 'media';

        DB::consulta(
            'UPDATE notas SET titulo=?, contenido=?, prioridad=? WHERE id=? AND usuario_id=?',
            [$titulo, $contenido ?: null, $prioridad, $id, (int)$usuario['id']]
        );
        json_ok([]);
    }

    if ($accion === 'completar') {
        $id   = (int)($body['id']   ?? 0);
        $val  = (int)(bool)($body['completada'] ?? false);
        DB::consulta('UPDATE notas SET completada=? WHERE id=? AND usuario_id=?', [$val, $id, (int)$usuario['id']]);
        json_ok([]);
    }

    if ($accion === 'eliminar') {
        $id = (int)($body['id'] ?? 0);
        DB::consulta('DELETE FROM notas WHERE id=? AND usuario_id=?', [$id, (int)$usuario['id']]);
        json_ok([]);
    }

    if ($accion === 'obtener') {
        $id = (int)($body['id'] ?? 0);
        $n = DB::uno('SELECT * FROM notas WHERE id=? AND usuario_id=?', [$id, (int)$usuario['id']]);
        if (!$n) json_error('Nota no encontrada');
        json_ok($n);
    }

    json_error('Acción desconocida');
}

$filtro = $_GET['filtro'] ?? 'todas';
$orden  = $_GET['orden']  ?? 'prioridad';

$where = 'WHERE usuario_id = ?';
$params = [(int)$usuario['id']];
if ($filtro === 'pendientes')  { $where .= ' AND completada = 0'; }
if ($filtro === 'completadas') { $where .= ' AND completada = 1'; }

$order_sql = match($orden) {
    'reciente'  => 'ORDER BY creado_en DESC',
    'prioridad' => 'ORDER BY FIELD(prioridad,"alta","media","baja"), completada ASC, creado_en DESC',
    default     => 'ORDER BY creado_en DESC',
};

$notas = DB::todos("SELECT * FROM notas {$where} {$order_sql}", $params);

$stats = [
    'total'       => (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=?', [(int)$usuario['id']]),
    'pendientes'  => (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=? AND completada=0', [(int)$usuario['id']]),
    'completadas' => (int)DB::valor('SELECT COUNT(*) FROM notas WHERE usuario_id=? AND completada=1', [(int)$usuario['id']]),
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notas · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Notas y tareas</div>
            <button class="btn-primario btn-sm" onclick="abrirModal()">
                <i class="bi bi-plus-lg"></i> Nueva nota
            </button>
        </header>

        <main class="panel-cuerpo">

            <!-- Stats -->
            <div class="kpi-grid" style="margin-bottom:1rem">
                <a href="?filtro=todas&orden=<?= h($orden) ?>" style="text-decoration:none">
                    <div class="kpi-card <?= $filtro === 'todas' ? 'active' : '' ?>">
                        <div class="kpi-label">Total</div>
                        <div class="kpi-valor"><?= $stats['total'] ?></div>
                    </div>
                </a>
                <a href="?filtro=pendientes&orden=<?= h($orden) ?>" style="text-decoration:none">
                    <div class="kpi-card <?= $filtro === 'pendientes' ? 'active' : '' ?>">
                        <div class="kpi-label">Pendientes</div>
                        <div class="kpi-valor" style="color:var(--advertencia)"><?= $stats['pendientes'] ?></div>
                    </div>
                </a>
                <a href="?filtro=completadas&orden=<?= h($orden) ?>" style="text-decoration:none">
                    <div class="kpi-card <?= $filtro === 'completadas' ? 'active' : '' ?>">
                        <div class="kpi-label">Completadas</div>
                        <div class="kpi-valor" style="color:var(--exito)"><?= $stats['completadas'] ?></div>
                    </div>
                </a>
            </div>

            <!-- Filtros de orden -->
            <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem;flex-wrap:wrap">
                <span style="font-size:.82rem;color:var(--texto-3)">Ordenar:</span>
                <a href="?filtro=<?= h($filtro) ?>&orden=prioridad"
                   class="badge <?= $orden === 'prioridad' ? 'badge-info' : 'badge-neutral' ?>"
                   style="text-decoration:none;cursor:pointer">Prioridad</a>
                <a href="?filtro=<?= h($filtro) ?>&orden=reciente"
                   class="badge <?= $orden === 'reciente' ? 'badge-info' : 'badge-neutral' ?>"
                   style="text-decoration:none;cursor:pointer">Más reciente</a>
            </div>

            <!-- Lista de notas -->
            <?php if (empty($notas)): ?>
            <div class="estado-vacio">
                <div class="estado-vacio-icono"><i class="bi bi-journal-text"></i></div>
                <h4><?= $filtro !== 'todas' ? 'Sin notas ' . ($filtro === 'pendientes' ? 'pendientes' : 'completadas') : 'Sin notas todavía' ?></h4>
                <?php if ($filtro === 'todas'): ?>
                <p>Creá tu primera nota con el botón de arriba.</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div id="lista-notas" style="display:flex;flex-direction:column;gap:.6rem">
                <?php foreach ($notas as $n): ?>
                <?php
                $prio_color = match($n['prioridad']) {
                    'alta'  => 'var(--error)',
                    'media' => 'var(--advertencia)',
                    default => 'var(--texto-3)',
                };
                $prio_badge = match($n['prioridad']) {
                    'alta'  => 'badge-error',
                    'media' => 'badge-advertencia',
                    default => 'badge-neutral',
                };
                ?>
                <div id="nota-<?= $n['id'] ?>" class="card" style="<?= $n['completada'] ? 'opacity:.6' : '' ?>">
                    <div class="card-body" style="padding:.85rem 1rem">
                        <div style="display:flex;align-items:flex-start;gap:.75rem">
                            <!-- Checkbox -->
                            <input type="checkbox" <?= $n['completada'] ? 'checked' : '' ?>
                                   style="margin-top:.2rem;width:1rem;height:1rem;accent-color:var(--primario);cursor:pointer;flex-shrink:0"
                                   onchange="toggleCompletada(<?= $n['id'] ?>, this.checked)">
                            <!-- Contenido -->
                            <div style="flex:1;min-width:0">
                                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.2rem;flex-wrap:wrap">
                                    <span style="font-weight:600;<?= $n['completada'] ? 'text-decoration:line-through;color:var(--texto-3)' : '' ?>"><?= h($n['titulo']) ?></span>
                                    <span class="badge <?= $prio_badge ?>" style="font-size:.68rem"><?= h($n['prioridad']) ?></span>
                                </div>
                                <?php if ($n['contenido']): ?>
                                <div style="font-size:.85rem;color:var(--texto-2);margin-bottom:.35rem;white-space:pre-line"><?= h($n['contenido']) ?></div>
                                <?php endif; ?>
                                <div style="font-size:.73rem;color:var(--texto-3)"><?= fmt_fecha($n['creado_en']) ?></div>
                            </div>
                            <!-- Acciones -->
                            <div style="display:flex;gap:.3rem;flex-shrink:0">
                                <button class="btn-icono" title="Editar" onclick="editarNota(<?= $n['id'] ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn-icono" title="Eliminar" onclick="eliminarNota(<?= $n['id'] ?>, '<?= h(addslashes($n['titulo'])) ?>')" style="color:var(--error)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<!-- Modal crear/editar -->
<div id="modal-nota" class="modal-overlay" style="display:none">
    <div class="modal-caja" style="max-width:460px">
        <div class="modal-header">
            <div class="modal-titulo" id="modal-titulo">Nueva nota</div>
            <button class="btn-icono" onclick="cerrarModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="n-id">
            <div class="campo-grupo">
                <label class="campo-label">Título *</label>
                <input type="text" id="n-titulo" class="campo-input" placeholder="Título de la tarea o nota">
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Prioridad</label>
                <select id="n-prioridad" class="campo-input">
                    <option value="alta">Alta</option>
                    <option value="media" selected>Media</option>
                    <option value="baja">Baja</option>
                </select>
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Contenido</label>
                <textarea id="n-contenido" class="campo-input" rows="4" placeholder="Descripción, pasos, recordatorio…" style="resize:vertical"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secundario" onclick="cerrarModal()">Cancelar</button>
            <button class="btn-primario" onclick="guardarNota()">
                <i class="bi bi-check-lg"></i> Guardar
            </button>
        </div>
    </div>
</div>

<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
let editandoId = null;

function abrirModal(id = null) {
    editandoId = id;
    document.getElementById('modal-titulo').textContent = id ? 'Editar nota' : 'Nueva nota';
    if (!id) {
        document.getElementById('n-titulo').value    = '';
        document.getElementById('n-contenido').value = '';
        document.getElementById('n-prioridad').value = 'media';
    }
    document.getElementById('modal-nota').style.display = 'flex';
    setTimeout(() => document.getElementById('n-titulo').focus(), 50);
}

function cerrarModal() {
    document.getElementById('modal-nota').style.display = 'none';
    editandoId = null;
}

async function editarNota(id) {
    const r = await apiPost(location.pathname, { accion: 'obtener', id });
    if (!r.ok) { showToast(r.error, 'err'); return; }
    document.getElementById('n-id').value        = r.id;
    document.getElementById('n-titulo').value    = r.titulo    || '';
    document.getElementById('n-contenido').value = r.contenido || '';
    document.getElementById('n-prioridad').value = r.prioridad || 'media';
    abrirModal(id);
}

async function guardarNota() {
    const titulo = document.getElementById('n-titulo').value.trim();
    if (!titulo) { showToast('El título es requerido', 'err'); return; }

    const payload = {
        accion:    editandoId ? 'editar' : 'crear',
        titulo,
        contenido: document.getElementById('n-contenido').value.trim(),
        prioridad: document.getElementById('n-prioridad').value,
    };
    if (editandoId) payload.id = editandoId;

    const r = await apiPost(location.pathname, payload);
    if (!r.ok) { showToast(r.error, 'err'); return; }

    showToast(editandoId ? 'Nota actualizada' : 'Nota creada', 'ok');
    cerrarModal();
    setTimeout(() => location.reload(), 700);
}

async function toggleCompletada(id, completada) {
    const el = document.getElementById('nota-' + id);
    const r = await apiPost(location.pathname, { accion: 'completar', id, completada });
    if (r.ok) {
        if (el) el.style.opacity = completada ? '.6' : '1';
        showToast(completada ? 'Marcada como completada' : 'Marcada como pendiente', 'ok');
    } else {
        showToast(r.error, 'err');
    }
}

async function eliminarNota(id, titulo) {
    if (!await confirmarAsync(`¿Eliminar "${titulo}"?`)) return;
    const r = await apiPost(location.pathname, { accion: 'eliminar', id });
    if (r.ok) {
        const el = document.getElementById('nota-' + id);
        if (el) el.remove();
        showToast('Nota eliminada', 'ok');
    } else {
        showToast(r.error, 'err');
    }
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarModal(); });
</script>
</body>
</html>
