<?php
// Pantalla que se muestra cuando el usuario intenta acceder a un módulo
// que no está incluido en su plan actual.
$plan_actual = DB::uno(
    'SELECT p.nombre FROM planes p JOIN usuarios u ON u.plan_id = p.id WHERE u.id = ?',
    [(int)($_SESSION['usuario']['id'] ?? 0)]
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulo no disponible · <?= APP_NOMBRE ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/panel.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
    <style>
        .bloqueo-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem; background: var(--bg); }
        .bloqueo-card { background: #fff; border: 1px solid var(--borde); border-radius: 20px; padding: 3rem 2.5rem; max-width: 440px; width: 100%; text-align: center; box-shadow: 0 4px 24px rgba(0,0,0,.06); }
        .bloqueo-icon { width: 72px; height: 72px; background: linear-gradient(135deg, #e0e7ff, #c7d2fe); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; }
        .bloqueo-icon i { font-size: 2rem; color: #6366f1; }
    </style>
</head>
<body>
<div class="bloqueo-wrap">
    <div class="bloqueo-card">
        <div class="bloqueo-icon"><i class="bi bi-lock"></i></div>
        <h4 style="font-weight:800;color:#0f172a;margin-bottom:.5rem">Módulo no disponible</h4>
        <p style="color:#64748b;font-size:.95rem;line-height:1.6;margin-bottom:2rem">
            Este módulo no está incluido en tu plan actual
            <?php if ($plan_actual): ?>
                (<strong><?= h($plan_actual['nombre']) ?></strong>)
            <?php endif; ?>.
            Para acceder, contactá al administrador o considerá actualizar tu plan.
        </p>
        <a href="<?= BASE_URL ?>/panel/usuario/suscripcion.php" class="btn-primario" style="text-decoration:none;display:inline-flex;align-items:center;gap:.5rem">
            <i class="bi bi-arrow-up-circle"></i> Ver mi suscripción
        </a>
        <br><br>
        <a href="<?= BASE_URL ?>/panel/usuario/dashboard.php" style="color:#94a3b8;font-size:.85rem;text-decoration:none">
            ← Volver al inicio
        </a>
    </div>
</div>
</body>
</html>
