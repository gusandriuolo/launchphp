<?php
// ============================================================
// install.php — Instalador de LaunchPHP
// ============================================================
// IMPORTANTE: Borrar este archivo después de la instalación.
// No dejar accesible en producción.
// ============================================================

$paso = $_POST['paso'] ?? 'inicio';
$errores = [];
$exito = false;

// Cargar config si existe
$config_ok = file_exists(__DIR__ . '/config.php');
if ($config_ok) {
    require_once __DIR__ . '/config.php';
}

// ── Procesamiento ─────────────────────────────────────────────
if ($paso === 'instalar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_nombre = trim($_POST['admin_nombre'] ?? '');
    $admin_email  = trim($_POST['admin_email'] ?? '');
    $admin_pass   = $_POST['admin_pass'] ?? '';
    $admin_pass2  = $_POST['admin_pass2'] ?? '';

    if (!$admin_nombre) $errores[] = 'El nombre del administrador es requerido.';
    if (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) $errores[] = 'Email inválido.';
    if (strlen($admin_pass) < 8) $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($admin_pass !== $admin_pass2) $errores[] = 'Las contraseñas no coinciden.';

    if (empty($errores)) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET),
                DB_USUARIO, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            // Crear base de datos si no existe
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NOMBRE . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `" . DB_NOMBRE . "`");

            // Importar schema
            $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
            // Ejecutar sentencia por sentencia
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $sentencia) {
                if ($sentencia) $pdo->exec($sentencia);
            }

            // Verificar si ya existe un admin
            $existe = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
            if ($existe > 0) {
                $errores[] = 'Ya existe un administrador. La instalación ya fue realizada.';
            } else {
                // Crear admin con password hasheado CORRECTAMENTE
                // password_hash usa bcrypt con salt aleatorio — compatible con password_verify()
                $hash = password_hash($admin_pass, PASSWORD_DEFAULT);

                $st = $pdo->prepare("INSERT INTO admins (nombre, email, password) VALUES (?, ?, ?)");
                $st->execute([$admin_nombre, $admin_email, $hash]);

                $exito = true;
            }
        } catch (PDOException $e) {
            $errores[] = 'Error de base de datos: ' . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador · LaunchPHP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .install-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .install-card { background: #fff; border-radius: 16px; padding: 2.5rem; max-width: 520px; width: 100%; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .install-logo { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: .25rem; }
        .install-logo span { color: #6366f1; }
        .step-badge { display: inline-flex; align-items: center; gap: .4rem; background: #f0f9ff; color: #0284c7; border-radius: 20px; padding: .2rem .75rem; font-size: .78rem; font-weight: 700; margin-bottom: 1.5rem; }
        .form-label { font-weight: 600; font-size: .875rem; color: #374151; }
        .form-control { border-radius: 8px; border: 1.5px solid #e2e8f0; padding: .65rem .9rem; }
        .form-control:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.12); outline: none; }
        .btn-instalar { background: #6366f1; color: #fff; border: none; border-radius: 10px; padding: .8rem 2rem; font-weight: 700; font-size: 1rem; width: 100%; cursor: pointer; transition: background .15s; }
        .btn-instalar:hover { background: #4f46e5; }
        .alerta { border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; font-size: .9rem; }
        .alerta-error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
        .alerta-exito { background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; }
        .checklist { list-style: none; padding: 0; margin: 1.5rem 0 0; }
        .checklist li { display: flex; align-items: center; gap: .6rem; padding: .4rem 0; font-size: .9rem; color: #475569; }
        .checklist li i { font-size: 1rem; }
        .ok { color: #22c55e; }
        .warn { color: #f59e0b; }
        .err { color: #ef4444; }
        code { background: #f1f5f9; border-radius: 4px; padding: .1rem .4rem; font-size: .85rem; color: #6366f1; }
    </style>
</head>
<body>
<div class="install-wrap">
<div class="install-card">

    <div class="install-logo">Launch<span>PHP</span></div>
    <p style="color:#64748b;font-size:.9rem;margin-bottom:1.5rem">Instalador · v<?= defined('APP_VERSION') ? APP_VERSION : '1.0.0' ?></p>

    <?php if ($exito): ?>
    <!-- ── Éxito ── -->
    <div class="alerta alerta-exito">
        <strong><i class="bi bi-check-circle-fill"></i> ¡Instalación completada!</strong>
    </div>
    <p style="color:#475569;font-size:.9rem;line-height:1.7">
        La base de datos fue creada y el administrador fue configurado correctamente.
    </p>
    <ul class="checklist">
        <li><i class="bi bi-check-circle-fill ok"></i> Base de datos creada</li>
        <li><i class="bi bi-check-circle-fill ok"></i> Tablas importadas</li>
        <li><i class="bi bi-check-circle-fill ok"></i> Administrador creado</li>
    </ul>
    <hr style="margin:1.5rem 0;border-color:#e2e8f0">
    <div style="background:#fef9c3;border:1px solid #fde047;border-radius:10px;padding:1rem;font-size:.875rem;color:#713f12;margin-bottom:1.5rem">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>Paso obligatorio:</strong> Borrá el archivo <code>install.php</code> del servidor ahora. No debe quedar accesible en producción.
    </div>
    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/login.php?tipo=admin" class="btn-instalar" style="text-decoration:none;display:block;text-align:center">
        Ir al login de administrador →
    </a>

    <?php elseif (!$config_ok): ?>
    <!-- ── Config no encontrada ── -->
    <div class="alerta alerta-error">
        <i class="bi bi-x-circle-fill"></i> No se encontró <code>config.php</code>
    </div>
    <p style="color:#475569;font-size:.9rem;line-height:1.7">
        Antes de instalar, configurá el archivo <code>config.php</code> con los datos de tu base de datos y tu servidor de mail.
    </p>

    <?php else: ?>
    <!-- ── Formulario ── -->
    <div class="step-badge"><i class="bi bi-gear"></i> Configuración inicial</div>

    <?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        <?php foreach ($errores as $e): ?>
            <div><i class="bi bi-x-circle"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Verificaciones previas -->
    <ul class="checklist" style="margin-bottom:1.5rem">
        <li>
            <i class="bi bi-<?= $config_ok ? 'check-circle-fill ok' : 'x-circle-fill err' ?>"></i>
            config.php <?= $config_ok ? 'encontrado' : 'no encontrado' ?>
        </li>
        <li>
            <i class="bi bi-<?= file_exists(__DIR__.'/sql/schema.sql') ? 'check-circle-fill ok' : 'x-circle-fill err' ?>"></i>
            sql/schema.sql <?= file_exists(__DIR__.'/sql/schema.sql') ? 'encontrado' : 'no encontrado' ?>
        </li>
        <li>
            <i class="bi bi-<?= extension_loaded('pdo_mysql') ? 'check-circle-fill ok' : 'x-circle-fill err' ?>"></i>
            Extensión PDO MySQL <?= extension_loaded('pdo_mysql') ? 'disponible' : 'no disponible' ?>
        </li>
        <li>
            <i class="bi bi-<?= PHP_MAJOR_VERSION >= 8 ? 'check-circle-fill ok' : 'exclamation-triangle-fill warn' ?>"></i>
            PHP <?= PHP_VERSION ?> <?= PHP_MAJOR_VERSION >= 8 ? '(OK)' : '(se recomienda PHP 8+)' ?>
        </li>
    </ul>

    <form method="POST">
        <input type="hidden" name="paso" value="instalar">

        <div class="mb-3">
            <label class="form-label">Nombre del administrador</label>
            <input type="text" name="admin_nombre" class="form-control" value="<?= htmlspecialchars($_POST['admin_nombre'] ?? '') ?>" placeholder="Ej: Admin" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email del administrador</label>
            <input type="email" name="admin_email" class="form-control" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" placeholder="admin@tudominio.com" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" name="admin_pass" class="form-control" placeholder="Mínimo 8 caracteres" required>
        </div>
        <div class="mb-4">
            <label class="form-label">Confirmar contraseña</label>
            <input type="password" name="admin_pass2" class="form-control" placeholder="Repetir contraseña" required>
        </div>
        <button type="submit" class="btn-instalar">
            <i class="bi bi-rocket-takeoff"></i> Instalar LaunchPHP
        </button>
    </form>
    <?php endif; ?>

</div>
</div>
</body>
</html>
