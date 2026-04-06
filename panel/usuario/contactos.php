<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();
modulo_guard('contactos');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre  = trim($body['nombre']   ?? '');
        $email   = trim($body['email']    ?? '');
        $telefono = trim($body['telefono'] ?? '');
        $empresa = trim($body['empresa']  ?? '');
        $notas   = trim($body['notas']    ?? '');

        if (!$nombre) json_error('El nombre es requerido');

        $id = DB::insertar(
            'INSERT INTO contactos (usuario_id, nombre, email, telefono, empresa, notas) VALUES (?,?,?,?,?,?)',
            [(int)$usuario['id'], $nombre, $email ?: null, $telefono ?: null, $empresa ?: null, $notas ?: null]
        );
        json_ok(['id' => (int)$id, 'nombre' => $nombre, 'email' => $email, 'telefono' => $telefono, 'empresa' => $empresa]);
    }

    if ($accion === 'editar') {
        $id      = (int)($body['id']       ?? 0);
        $nombre  = trim($body['nombre']    ?? '');
        $email   = trim($body['email']     ?? '');
        $telefono = trim($body['telefono'] ?? '');
        $empresa = trim($body['empresa']   ?? '');
        $notas   = trim($body['notas']     ?? '');

        if (!$nombre) json_error('El nombre es requerido');

        DB::consulta(
            'UPDATE contactos SET nombre=?, email=?, telefono=?, empresa=?, notas=? WHERE id=? AND usuario_id=?',
            [$nombre, $email ?: null, $telefono ?: null, $empresa ?: null, $notas ?: null, $id, (int)$usuario['id']]
        );
        json_ok([]);
    }

    if ($accion === 'eliminar') {
        $id = (int)($body['id'] ?? 0);
        DB::consulta('DELETE FROM contactos WHERE id=? AND usuario_id=?', [$id, (int)$usuario['id']]);
        json_ok([]);
    }

    if ($accion === 'obtener') {
        $id = (int)($body['id'] ?? 0);
        $c = DB::uno('SELECT * FROM contactos WHERE id=? AND usuario_id=?', [$id, (int)$usuario['id']]);
        if (!$c) json_error('Contacto no encontrado');
        json_ok($c);
    }

    json_error('Acción desconocida');
}

$busqueda = trim($_GET['q'] ?? '');
$params = [(int)$usuario['id']];
$where  = 'WHERE usuario_id = ?';
if ($busqueda) {
    $where .= ' AND (nombre LIKE ? OR email LIKE ? OR empresa LIKE ?)';
    $like = "%{$busqueda}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}

$contactos = DB::todos("SELECT * FROM contactos {$where} ORDER BY nombre", $params);
$total = count($contactos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contactos · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Contactos</div>
            <button class="btn-primario btn-sm" onclick="abrirModal()">
                <i class="bi bi-plus-lg"></i> Nuevo contacto
            </button>
        </header>

        <main class="panel-cuerpo">

            <!-- Buscador -->
            <div class="card" style="margin-bottom:1rem">
                <div class="card-body" style="padding:.75rem 1rem">
                    <form method="get" style="display:flex;gap:.75rem;align-items:center">
                        <input type="text" name="q" value="<?= h($busqueda) ?>"
                               class="campo-input" placeholder="Buscar por nombre, email o empresa…"
                               style="flex:1;margin:0">
                        <button type="submit" class="btn-primario btn-sm">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                        <?php if ($busqueda): ?>
                        <a href="?" class="btn-secundario btn-sm">Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Tabla -->
            <?php if (empty($contactos)): ?>
            <div class="estado-vacio">
                <div class="estado-vacio-icono"><i class="bi bi-person-lines-fill"></i></div>
                <h4><?= $busqueda ? 'Sin resultados para "' . h($busqueda) . '"' : 'Sin contactos todavía' ?></h4>
                <?php if (!$busqueda): ?>
                <p>Creá tu primer contacto con el botón de arriba.</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header" style="justify-content:space-between">
                    <div class="card-titulo">Contactos</div>
                    <span style="font-size:.8rem;color:var(--texto-3)"><?= $total ?> registro<?= $total !== 1 ? 's' : '' ?></span>
                </div>
                <div class="tabla-wrap">
                    <table id="tabla-contactos">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Teléfono</th>
                                <th>Empresa</th>
                                <th style="width:90px"></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($contactos as $c): ?>
                        <tr id="fila-<?= $c['id'] ?>">
                            <td style="font-weight:500"><?= h($c['nombre']) ?></td>
                            <td style="font-size:.85rem"><?= $c['email'] ? h($c['email']) : '<span style="color:var(--texto-3)">—</span>' ?></td>
                            <td style="font-size:.85rem"><?= $c['telefono'] ? h($c['telefono']) : '<span style="color:var(--texto-3)">—</span>' ?></td>
                            <td style="font-size:.85rem"><?= $c['empresa'] ? h($c['empresa']) : '<span style="color:var(--texto-3)">—</span>' ?></td>
                            <td>
                                <div style="display:flex;gap:.4rem">
                                    <button class="btn-icono" title="Editar" onclick="editarContacto(<?= $c['id'] ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn-icono" title="Eliminar" onclick="eliminarContacto(<?= $c['id'] ?>, '<?= h(addslashes($c['nombre'])) ?>')" style="color:var(--error)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<!-- Modal crear/editar -->
<div id="modal-contacto" class="modal-overlay" style="display:none">
    <div class="modal-caja" style="max-width:480px">
        <div class="modal-header">
            <div class="modal-titulo" id="modal-titulo">Nuevo contacto</div>
            <button class="btn-icono" onclick="cerrarModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="c-id">
            <div class="campo-grupo">
                <label class="campo-label">Nombre *</label>
                <input type="text" id="c-nombre" class="campo-input" placeholder="Nombre completo">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                <div class="campo-grupo">
                    <label class="campo-label">Email</label>
                    <input type="email" id="c-email" class="campo-input" placeholder="email@ejemplo.com">
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Teléfono</label>
                    <input type="text" id="c-telefono" class="campo-input" placeholder="+54 11 1234-5678">
                </div>
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Empresa</label>
                <input type="text" id="c-empresa" class="campo-input" placeholder="Empresa u organización">
            </div>
            <div class="campo-grupo">
                <label class="campo-label">Notas</label>
                <textarea id="c-notas" class="campo-input" rows="3" placeholder="Observaciones…" style="resize:vertical"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secundario" onclick="cerrarModal()">Cancelar</button>
            <button class="btn-primario" onclick="guardarContacto()">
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
    document.getElementById('modal-titulo').textContent = id ? 'Editar contacto' : 'Nuevo contacto';
    if (!id) {
        ['c-nombre','c-email','c-telefono','c-empresa','c-notas'].forEach(x => document.getElementById(x).value = '');
    }
    document.getElementById('modal-contacto').style.display = 'flex';
    setTimeout(() => document.getElementById('c-nombre').focus(), 50);
}

function cerrarModal() {
    document.getElementById('modal-contacto').style.display = 'none';
    editandoId = null;
}

async function editarContacto(id) {
    const r = await apiPost(location.pathname, { accion: 'obtener', id });
    if (!r.ok) { showToast(r.error, 'err'); return; }
    const c = r;
    document.getElementById('c-id').value      = c.id;
    document.getElementById('c-nombre').value  = c.nombre   || '';
    document.getElementById('c-email').value   = c.email    || '';
    document.getElementById('c-telefono').value= c.telefono || '';
    document.getElementById('c-empresa').value = c.empresa  || '';
    document.getElementById('c-notas').value   = c.notas    || '';
    abrirModal(id);
}

async function guardarContacto() {
    const nombre = document.getElementById('c-nombre').value.trim();
    if (!nombre) { showToast('El nombre es requerido', 'err'); return; }

    const payload = {
        accion:   editandoId ? 'editar' : 'crear',
        nombre,
        email:    document.getElementById('c-email').value.trim(),
        telefono: document.getElementById('c-telefono').value.trim(),
        empresa:  document.getElementById('c-empresa').value.trim(),
        notas:    document.getElementById('c-notas').value.trim(),
    };
    if (editandoId) payload.id = editandoId;

    const r = await apiPost(location.pathname, payload);
    if (!r.ok) { showToast(r.error, 'err'); return; }

    showToast(editandoId ? 'Contacto actualizado' : 'Contacto creado', 'ok');
    cerrarModal();
    setTimeout(() => location.reload(), 700);
}

async function eliminarContacto(id, nombre) {
    if (!await confirmarAsync(`¿Eliminar a "${nombre}"?`)) return;
    const r = await apiPost(location.pathname, { accion: 'eliminar', id });
    if (r.ok) {
        const fila = document.getElementById('fila-' + id);
        if (fila) fila.remove();
        showToast('Contacto eliminado', 'ok');
    } else {
        showToast(r.error, 'err');
    }
}

// Cerrar modal con Esc
document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarModal(); });
</script>
</body>
</html>
