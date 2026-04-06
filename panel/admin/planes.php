<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

// Acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'guardar') {
        $id          = (int)($body['id'] ?? 0);
        $nombre      = trim($body['nombre'] ?? '');
        $descripcion = trim($body['descripcion'] ?? '');
        $precio      = (float)($body['precio'] ?? 0);
        $modulos_sel = $body['modulos'] ?? [];

        if (!$nombre) json_error('El nombre es requerido');

        if ($id) {
            DB::consulta('UPDATE planes SET nombre=?, descripcion=?, precio=? WHERE id=?',
                [$nombre, $descripcion, $precio, $id]);
            DB::consulta('DELETE FROM plan_modulos WHERE plan_id = ?', [$id]);
        } else {
            $id = (int)DB::insertar('INSERT INTO planes (nombre, descripcion, precio) VALUES (?,?,?)',
                [$nombre, $descripcion, $precio]);
        }

        foreach ($modulos_sel as $mid) {
            DB::consulta('INSERT IGNORE INTO plan_modulos (plan_id, modulo_id) VALUES (?,?)', [$id, (int)$mid]);
        }

        auditar('planes', 'admin', (int)$admin['id'], 'plan_guardado', "Plan #{$id}: {$nombre}");
        json_ok(['mensaje' => 'Plan guardado correctamente']);

    } elseif ($accion === 'toggle_activo') {
        $id = (int)($body['id'] ?? 0);
        DB::consulta('UPDATE planes SET activo = NOT activo WHERE id = ?', [$id]);
        json_ok();
    }
}

$planes  = DB::todos('SELECT * FROM planes ORDER BY precio');
$modulos = DB::todos('SELECT * FROM modulos WHERE activo = 1 ORDER BY orden, nombre');

// Módulos por plan
$plan_modulos = [];
foreach (DB::todos('SELECT plan_id, modulo_id FROM plan_modulos') as $pm) {
    $plan_modulos[$pm['plan_id']][] = $pm['modulo_id'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planes · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Planes</div>
            <button class="btn-primario btn-sm" onclick="abrirModal()">
                <i class="bi bi-plus-lg"></i> Nuevo plan
            </button>
        </header>

        <main class="panel-cuerpo">
            <div class="card tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Módulos</th>
                            <th>Estado</th>
                            <th class="th-c">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($planes as $pl): ?>
                    <tr>
                        <td>
                            <strong><?= h($pl['nombre']) ?></strong>
                            <?php if ($pl['descripcion']): ?>
                            <div style="font-size:.78rem;color:var(--texto-3)"><?= h($pl['descripcion']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= fmt_dinero($pl['precio']) ?>/mes</td>
                        <td>
                            <?php $mids = $plan_modulos[$pl['id']] ?? []; ?>
                            <span class="badge badge-info"><?= count($mids) ?> módulo<?= count($mids) !== 1 ? 's' : '' ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $pl['activo'] ? 'badge-exito' : 'badge-neutral' ?>">
                                <?= $pl['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </td>
                        <td class="td-c">
                            <div class="tabla-acciones">
                                <button class="btn-icono" title="Editar" onclick="editarPlan(<?= htmlspecialchars(json_encode($pl), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($plan_modulos[$pl['id']] ?? []), ENT_QUOTES) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modal-plan">
    <div class="modal-box" style="max-width:520px">
        <div class="modal-titulo" id="modal-plan-titulo">Nuevo plan</div>
        <form id="form-plan" style="margin-top:1rem">
            <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" id="plan-id" value="0">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                <div class="campo-grupo" style="grid-column:1/-1">
                    <label class="campo-label">Nombre del plan *</label>
                    <input type="text" name="nombre" id="plan-nombre" class="campo-input" placeholder="Ej: Profesional" required>
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Precio mensual ($)</label>
                    <input type="number" name="precio" id="plan-precio" class="campo-input" min="0" step="0.01" placeholder="0.00">
                </div>
                <div class="campo-grupo">
                    <label class="campo-label">Días de trial</label>
                    <input type="number" name="trial_dias" id="plan-trial" class="campo-input" min="0" value="14">
                </div>
                <div class="campo-grupo" style="grid-column:1/-1">
                    <label class="campo-label">Descripción</label>
                    <input type="text" name="descripcion" id="plan-desc" class="campo-input" placeholder="Descripción breve">
                </div>
            </div>

            <div class="campo-grupo">
                <label class="campo-label">Módulos incluidos</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-top:.25rem">
                    <?php foreach ($modulos as $m): ?>
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.85rem;cursor:pointer;padding:.3rem;border-radius:6px;border:1px solid var(--borde)" class="modulo-check-label">
                        <input type="checkbox" name="modulos[]" value="<?= $m['id'] ?>" class="modulo-check" style="accent-color:var(--primario)">
                        <i class="bi <?= h($m['icono']) ?>" style="color:var(--primario)"></i>
                        <?= h($m['nombre']) ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="modal-acciones" style="margin-top:1.5rem">
                <button type="button" class="btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar plan</button>
            </div>
        </form>
    </div>
</div>

<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
function abrirModal() {
    document.getElementById('modal-plan-titulo').textContent = 'Nuevo plan';
    document.getElementById('plan-id').value    = '0';
    document.getElementById('plan-nombre').value = '';
    document.getElementById('plan-precio').value = '';
    document.getElementById('plan-trial').value  = '14';
    document.getElementById('plan-desc').value   = '';
    document.querySelectorAll('.modulo-check').forEach(c => c.checked = false);
    document.getElementById('modal-plan').classList.add('visible');
}

function editarPlan(plan, modIds) {
    document.getElementById('modal-plan-titulo').textContent = 'Editar plan';
    document.getElementById('plan-id').value     = plan.id;
    document.getElementById('plan-nombre').value = plan.nombre;
    document.getElementById('plan-precio').value = plan.precio;
    document.getElementById('plan-trial').value  = plan.trial_dias;
    document.getElementById('plan-desc').value   = plan.descripcion || '';
    document.querySelectorAll('.modulo-check').forEach(c => {
        c.checked = modIds.includes(parseInt(c.value));
    });
    document.getElementById('modal-plan').classList.add('visible');
}

function cerrarModal() {
    document.getElementById('modal-plan').classList.remove('visible');
}

document.getElementById('form-plan').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    // Los checkboxes múltiples necesitan tratamiento especial
    data.modulos = fd.getAll('modulos[]');
    try {
        const r = await apiPost('<?= BASE_URL ?>/panel/admin/planes.php', data);
        if (r.ok) {
            showToast(r.mensaje || 'Guardado', 'ok');
            cerrarModal();
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(r.error || 'Error', 'err');
        }
    } catch(e) {
        showToast('Error de conexión', 'err');
    }
});

document.getElementById('modal-plan').addEventListener('click', (e) => {
    if (e.target === document.getElementById('modal-plan')) cerrarModal();
});
</script>
</body>
</html>
