<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$admin = admin_guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $campos = [
        'app_nombre', 'app_descripcion',
        'mail_host', 'mail_port', 'mail_usuario', 'mail_pass',
        'mail_from', 'mail_from_nombre', 'mail_encryption',
        'trial_dias',
    ];

    foreach ($campos as $clave) {
        if (array_key_exists($clave, $body)) {
            $valor = trim($body[$clave] ?? '');
            DB::consulta(
                'INSERT INTO configuracion (clave, valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor = ?',
                [$clave, $valor, $valor]
            );
        }
    }

    auditar('configuracion', 'admin', (int)$admin['id'], 'config_guardada', '');
    json_ok(['mensaje' => 'Configuración guardada']);
}

// Leer valores actuales
$cfg = [];
$rows = DB::todos('SELECT clave, valor FROM configuracion');
foreach ($rows as $r) $cfg[$r['clave']] = $r['valor'];

function cfgval(array $cfg, string $k, string $d = ''): string {
    return htmlspecialchars($cfg[$k] ?? $d, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración · Admin · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Configuración del SaaS</div>
        </header>

        <main class="panel-cuerpo">
            <div style="max-width:680px;display:flex;flex-direction:column;gap:1.25rem">

                <!-- Datos del SaaS -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Datos del SaaS</div></div>
                    <div class="card-body">
                        <div class="campo-grupo">
                            <label class="campo-label">Nombre de la plataforma</label>
                            <input type="text" id="app_nombre" class="campo-input" value="<?= cfgval($cfg,'app_nombre','LaunchPHP') ?>" placeholder="Mi SaaS">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Descripción corta</label>
                            <input type="text" id="app_descripcion" class="campo-input" value="<?= cfgval($cfg,'app_descripcion') ?>" placeholder="Descripción para emails y landing">
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Días de trial gratuito</label>
                            <input type="number" id="trial_dias" class="campo-input" value="<?= cfgval($cfg,'trial_dias','14') ?>" min="0" max="365" style="max-width:120px">
                            <div class="campo-ayuda">Días de prueba gratuita al registrarse. 0 = sin trial.</div>
                        </div>
                        <button class="btn-primario" onclick="guardar('saas')">
                            <i class="bi bi-check-lg"></i> Guardar datos del SaaS
                        </button>
                    </div>
                </div>

                <!-- Correo SMTP -->
                <div class="card">
                    <div class="card-header"><div class="card-titulo">Correo (SMTP)</div></div>
                    <div class="card-body">
                        <div class="alerta alerta-info" style="margin-bottom:1.25rem">
                            <i class="bi bi-info-circle"></i>
                            <div>Para desarrollo podés usar <strong>Mailtrap</strong> o <strong>MailHog</strong>. En producción configurá tu SMTP real (Gmail, SendGrid, etc.).</div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                            <div class="campo-grupo">
                                <label class="campo-label">Host SMTP</label>
                                <input type="text" id="mail_host" class="campo-input" value="<?= cfgval($cfg,'mail_host') ?>" placeholder="smtp.tudominio.com">
                            </div>
                            <div class="campo-grupo">
                                <label class="campo-label">Puerto</label>
                                <input type="number" id="mail_port" class="campo-input" value="<?= cfgval($cfg,'mail_port','587') ?>" placeholder="587">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                            <div class="campo-grupo">
                                <label class="campo-label">Usuario SMTP</label>
                                <input type="text" id="mail_usuario" class="campo-input" value="<?= cfgval($cfg,'mail_usuario') ?>" placeholder="usuario@tudominio.com">
                            </div>
                            <div class="campo-grupo">
                                <label class="campo-label">Contraseña SMTP</label>
                                <input type="password" id="mail_pass" class="campo-input" value="<?= cfgval($cfg,'mail_pass') ?>" placeholder="••••••••">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem">
                            <div class="campo-grupo" style="grid-column:span 2">
                                <label class="campo-label">Email remitente</label>
                                <input type="email" id="mail_from" class="campo-input" value="<?= cfgval($cfg,'mail_from') ?>" placeholder="no-reply@tudominio.com">
                            </div>
                            <div class="campo-grupo">
                                <label class="campo-label">Encriptación</label>
                                <select id="mail_encryption" class="campo-input">
                                    <option value="tls" <?= ($cfg['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                                    <option value="ssl" <?= ($cfg['mail_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                </select>
                            </div>
                        </div>
                        <div class="campo-grupo">
                            <label class="campo-label">Nombre del remitente</label>
                            <input type="text" id="mail_from_nombre" class="campo-input" value="<?= cfgval($cfg,'mail_from_nombre') ?>" placeholder="Mi SaaS">
                        </div>
                        <button class="btn-primario" onclick="guardar('smtp')">
                            <i class="bi bi-check-lg"></i> Guardar configuración SMTP
                        </button>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
<script>
async function guardar(seccion) {
    let datos = { accion: 'guardar' };
    if (seccion === 'saas') {
        datos.app_nombre       = document.getElementById('app_nombre').value;
        datos.app_descripcion  = document.getElementById('app_descripcion').value;
        datos.trial_dias       = document.getElementById('trial_dias').value;
    } else {
        datos.mail_host        = document.getElementById('mail_host').value;
        datos.mail_port        = document.getElementById('mail_port').value;
        datos.mail_usuario     = document.getElementById('mail_usuario').value;
        datos.mail_pass        = document.getElementById('mail_pass').value;
        datos.mail_from        = document.getElementById('mail_from').value;
        datos.mail_encryption  = document.getElementById('mail_encryption').value;
        datos.mail_from_nombre = document.getElementById('mail_from_nombre').value;
    }
    try {
        const r = await apiPost(location.href, datos);
        r.ok ? showToast(r.mensaje, 'ok') : showToast(r.error, 'err');
    } catch(e) { showToast('Error de conexión', 'err'); }
}
</script>
</body>
</html>
