<?php
// Sidebar usuario — se auto-adapta según módulos activos del plan
$_u_sb = sesion_usuario();
$_p_sb = basename($_SERVER['PHP_SELF'], '.php');

// Módulos activos del plan del usuario
$_modulos_sb = [];
if ($_u_sb && $_u_sb['plan_id']) {
    $_modulos_sb = DB::todos(
        'SELECT m.clave, m.nombre, m.icono, m.ruta
         FROM modulos m
         JOIN plan_modulos pm ON pm.modulo_id = m.id
         WHERE pm.plan_id = ? AND m.activo = 1 AND m.ruta IS NOT NULL AND m.ruta != ""
         ORDER BY m.orden, m.nombre',
        [$_u_sb['plan_id']]
    );
}

// Trial badge
$_trial_dias_sb = 0;
$_trial_critico = false;
if (($_u_sb['estado'] ?? '') === 'trial' && !empty($_u_sb['trial_hasta'])) {
    $_trial_dias_sb = dias_trial($_u_sb['trial_hasta']);
    $_trial_critico = $_trial_dias_sb <= 3;
}

// Notificaciones activas para este usuario
$_u_id  = (int)($_u_sb['id'] ?? 0);
$_plan_id = (int)($_u_sb['plan_id'] ?? 0);
$_notif_count = (int)DB::valor(
    "SELECT COUNT(*) FROM notificaciones
     WHERE activa = 1
     AND (destino = 'todos'
          OR (destino = 'plan' AND destino_id = ?)
          OR (destino = 'usuario' AND destino_id = ?))",
    [$_plan_id, $_u_id]
);
?>
<div class="sidebar-overlay" id="sidebar-overlay"></div>
<aside class="sidebar">
    <a href="<?= BASE_URL ?>/panel/usuario/dashboard.php" class="sidebar-logo">
        <div class="sidebar-logo-icono"><i class="bi bi-rocket-takeoff"></i></div>
        <?= APP_NOMBRE ?>
    </a>

    <div class="sidebar-cuenta">
        <div class="sidebar-cuenta-nombre"><?= h($_u_sb['nombre'] ?? '') ?></div>
        <div class="sidebar-cuenta-rol">
            <?= ($_u_sb['rol'] ?? '') === 'propietario' ? 'Propietario' : 'Operador' ?>
        </div>
    </div>

    <!-- Badge trial -->
    <?php if (($_u_sb['estado'] ?? '') === 'trial'): ?>
    <div class="sidebar-trial-badge <?= $_trial_critico ? 'critico' : '' ?>">
        <?php if ($_trial_critico): ?>
            <i class="bi bi-exclamation-triangle"></i> Vence en <?= $_trial_dias_sb ?> día<?= $_trial_dias_sb !== 1 ? 's' : '' ?>
        <?php else: ?>
            Trial · <?= $_trial_dias_sb ?> días restantes
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <div class="sidebar-seccion">Principal</div>
        <a href="<?= BASE_URL ?>/panel/usuario/dashboard.php"
           class="sidebar-link <?= $_p_sb === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2"></i> Dashboard
            <?php if ($_notif_count > 0): ?>
            <span style="margin-left:auto;background:var(--error);color:#fff;font-size:.65rem;padding:.1rem .4rem;border-radius:10px;font-weight:600"><?= $_notif_count ?></span>
            <?php endif; ?>
        </a>

        <!-- Módulos del plan (dinámicos desde BD) -->
        <?php if (!empty($_modulos_sb)): ?>
        <div class="sidebar-seccion">Módulos</div>
        <?php foreach ($_modulos_sb as $_mod_sb): ?>
        <a href="<?= BASE_URL ?>/panel/usuario/<?= h($_mod_sb['ruta']) ?>"
           class="sidebar-link <?= str_starts_with($_p_sb, $_mod_sb['clave']) ? 'active' : '' ?>">
            <i class="bi <?= h($_mod_sb['icono']) ?>"></i>
            <?= h($_mod_sb['nombre']) ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <div class="sidebar-seccion">Cuenta</div>
        <a href="<?= BASE_URL ?>/panel/usuario/cuenta.php"
           class="sidebar-link <?= $_p_sb === 'cuenta' ? 'active' : '' ?>">
            <i class="bi bi-person"></i> Mi cuenta
        </a>
        <a href="<?= BASE_URL ?>/panel/usuario/suscripcion.php"
           class="sidebar-link <?= $_p_sb === 'suscripcion' ? 'active' : '' ?>">
            <i class="bi bi-credit-card"></i> Suscripción
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/logout.php">
            <i class="bi bi-box-arrow-left"></i> Cerrar sesión
        </a>
    </div>
</aside>

<!-- Toast + Modal globales -->
<div id="toast-contenedor"></div>
<div id="modal-confirmar" class="modal-overlay"></div>
