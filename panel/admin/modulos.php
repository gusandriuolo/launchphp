<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'guardar') {
        $id          = (int)($body['id'] ?? 0);
        $clave       = trim($body['clave'] ?? '');
        $nombre      = trim($body['nombre'] ?? '');
        $descripcion = trim($body['descripcion'] ?? '');
        $icono       = trim($body['icono'] ?? 'bi-puzzle');
        $ruta        = trim($body['ruta'] ?? '');
        $orden       = (int)($body['orden'] ?? 0);

        if (!$clave || !$nombre) json_error('Clave y nombre son requeridos');
        // La clave solo puede tener letras minúsculas, números y guiones bajos
        if (!preg_match('/^[a-z0-9_]+$/', $clave)) json_error('La clave solo puede tener letras minúsculas, números y guiones bajos');

        if ($id) {
            DB::consulta('UPDATE modulos SET nombre=?, descripcion=?, icono=?, ruta=?, orden=? WHERE id=?',
                [$nombre, $descripcion, $icono, $ruta, $orden, $id]);
        } else {
            // Verificar clave única
            if (DB::valor('SELECT id FROM modulos WHERE clave = ?', [$clave])) {
                json_error('Ya existe un módulo con esa clave');
            }
            DB::insertar('INSERT INTO modulos (clave, nombre, descripcion, icono, ruta, orden) VALUES (?,?,?,?,?,?)',
                [$clave, $nombre, $descripcion, $icono, $ruta, $orden]);
        }

        auditar('modulos', 'admin', (int)$admin['id'], 'modulo_guardado', "Módulo: {$clave}");
        json_ok(['mensaje' => 'Módulo guardado']);

    } elseif ($accion === 'toggle_activo') {
        $id = (int)($body['id'] ?? 0);
        DB::consulta('UPDATE modulos SET activo = NOT activo WHERE id = ?', [$id]);
        json_ok();
    }
}

$modulos = DB::todos('SELECT * FROM modulos ORDER BY orden, nombre');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulos · Admin · <?= APP_NOMBRE ?></title>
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
                <div class="panel-titulo">Módulos</div>
                <div class="panel-subtitulo">Cada módulo = 1 INSERT acá + los archivos del feature</div>
            </div>
            <button class="btn-primario btn-sm" onclick="abrirModal()">
                <i class="bi bi-plus-lg"></i> Nuevo módulo
            </button>
        </header>

        <main class="panel-cuerpo">
            <div class="alerta alerta-info" style="margin-bottom:1rem">
                <i class="bi bi-info-circle"></i>
                <div>
                    <strong>¿Cómo agregar un módulo nuevo?</strong><br>
                    1. Crear el módulo acá con su clave única (ej: <code>facturacion</code>)<br>
                    2. Asignarlo a los planes que corresponda en <a href="planes.php">Planes</a><br>
                    3. Crear los archivos PHP del módulo en <code>panel/usuario/</code><br>
                    4. Usar <code>modulo_guard('facturacion')</code> al inicio de cada página
                </div>
            </div>

            <div class="card tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Clave</th>
                            <th>Nombre</th>
                            <th>Ícono</th>
                            <th>Ruta</th>
                            <th>Orden</th>
                            <th>Estado</th>
                            <th class="th-c">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($modulos)): ?>
                        <tr><td colspan="7">
                            <div class="estado-vacio">
                                <div class="estado-vacio-icono"><i class="bi bi-puzzle"></i></div>
                                <h4>Sin módulos</h4>
                                <p>Creá el primer módulo para empezar a agregar funcionalidades.</p>
                            </div>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($modulos as $m): ?>
                        <tr>
                            <td><code style="background:var(--primario-soft);color:var(--primario);padding:.1rem .4rem;border-radius:4px;font-size:.82rem"><?= h($m['clave']) ?></code></td>
                            <td><strong><?= h($m['nombre']) ?></strong>
                                <?php if ($m['descripcion']): ?>
                                <div style="font-size:.78rem;color:var(--texto-3)"><?= h($m['descripcion']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><i class="bi <?= h($m['icono']) ?>"></i> <span style="font-size:.78rem;color:var(--texto-3)"><?= h($m['icono']) ?></span></td>
                            <td style="font-size:.82rem;color:var(--texto-3)"><?= $m['ruta'] ? h($m['ruta']) : '—' ?></td>
                            <td><?= $m['orden'] ?></td>
                            <td><span class="badge <?= $m['activo'] ? 'badge-exito' : 'badge-neutral' ?>"><?= $m['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="td-c">
                                <div class="tabla-acciones">
                                    <button class="btn-icono" title="Editar" onclick="editarModulo(<?= htmlspecialchars(json_encode($m), ENT_QUOTES) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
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

<!-- Modal -->
<div class="modal-overlay" id="modal-modulo">
    <div class="modal-box" style="max-width:480px">
        <div class="modal-titulo" id="modal-mod-titulo">Nuevo módulo</div>
        <form id="form-modulo" style="margin-top:1rem">
            <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" id="mod-id" value="0">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                <div class="campo-grupo">
                    <label class="campo-label">Clave única *</label>
                    <input type="text" name="clave" id="mod-clave" class="campo-input" placeholder="ej: facturacion" required>
                    <div class="campo-ayuda">Solo minúsculas, números y _</div>
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Nombre *</label>
                    <input type="text" name="nombre" id="mod-nombre" class="campo-input" placeholder="Ej: Facturación" required>
                </div>
                <div class="campo-grupo" style="grid-column:1/-1">
                    <label class="campo-label">Descripción</label>
                    <input type="text" name="descripcion" id="mod-desc" class="campo-input" placeholder="Breve descripción del módulo">
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Ícono Bootstrap Icons</label>
                    <input type="text" name="icono" id="mod-icono" class="campo-input" placeholder="bi-puzzle">
                    <div class="campo-ayuda">Ver íconos en <a href="https://icons.getbootstrap.com" target="_blank">icons.getbootstrap.com</a></div>
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Orden en sidebar</label>
                    <input type="number" name="orden" id="mod-orden" class="campo-input" value="0" min="0">
                </div>
                <div class="campo-grupo" style="grid-column:1/-1">
                    <label class="campo-label">Ruta de la página principal</label>
                    <input type="text" name="ruta" id="mod-ruta" class="campo-input" placeholder="facturacion.php">
                    <div class="campo-ayuda">Relativa a <code>panel/usuario/</code>. Se usa para el link en el sidebar.</div>
                </div>
            </div>

            <div class="modal-acciones" style="margin-top:1rem">
                <button type="button" class="btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar módulo</button>
            </div>
        </form>
    </div>
</div>

<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
function abrirModal() {
    document.getElementById('modal-mod-titulo').textContent = 'Nuevo módulo';
    ['mod-id','mod-clave','mod-nombre','mod-desc','mod-ruta'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('mod-id').value    = '0';
    document.getElementById('mod-icono').value = 'bi-puzzle';
    document.getElementById('mod-orden').value = '0';
    document.getElementById('mod-clave').disabled = false;
    document.getElementById('modal-modulo').classList.add('visible');
}

function editarModulo(m) {
    document.getElementById('modal-mod-titulo').textContent = 'Editar módulo';
    document.getElementById('mod-id').value     = m.id;
    document.getElementById('mod-clave').value  = m.clave;
    document.getElementById('mod-nombre').value = m.nombre;
    document.getElementById('mod-desc').value   = m.descripcion || '';
    document.getElementById('mod-icono').value  = m.icono || 'bi-puzzle';
    document.getElementById('mod-orden').value  = m.orden || 0;
    document.getElementById('mod-ruta').value   = m.ruta || '';
    document.getElementById('mod-clave').disabled = true; // no editar clave existente
    document.getElementById('modal-modulo').classList.add('visible');
}

function cerrarModal() {
    document.getElementById('modal-modulo').classList.remove('visible');
}

document.getElementById('form-modulo').addEventListener('submit', async (e) => {
    e.preventDefault();
    // Habilitar clave para poder leerla
    document.getElementById('mod-clave').disabled = false;
    const fd = new FormData(e.target);
    try {
        const r = await apiPost('<?= BASE_URL ?>/panel/admin/modulos.php', Object.fromEntries(fd));
        if (r.ok) {
            showToast(r.mensaje || 'Guardado', 'ok');
            cerrarModal();
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(r.error || 'Error', 'err');
        }
    } catch(e) { showToast('Error de conexión', 'err'); }
});

document.getElementById('modal-modulo').addEventListener('click', e => {
    if (e.target === document.getElementById('modal-modulo')) cerrarModal();
});
</script>
</body>
</html>
