<?php
// Sidebar admin — incluido en todas las páginas del panel admin
$_admin_sb = sesion_admin();
$_p_sb = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="sidebar-overlay" id="sidebar-overlay"></div>
<aside class="sidebar">
    <a href="<?= BASE_URL ?>/panel/admin/dashboard.php" class="sidebar-logo">
        <div class="sidebar-logo-icono"><i class="bi bi-rocket-takeoff"></i></div>
        <?= APP_NOMBRE ?>
    </a>

    <div class="sidebar-cuenta">
        <div class="sidebar-cuenta-nombre"><?= h($_admin_sb['nombre'] ?? 'Admin') ?></div>
        <div class="sidebar-cuenta-rol">Administrador</div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-seccion">Principal</div>
        <a href="<?= BASE_URL ?>/panel/admin/dashboard.php" class="sidebar-link <?= $_p_sb === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/panel/admin/usuarios.php" class="sidebar-link <?= $_p_sb === 'usuarios' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Usuarios
        </a>

        <div class="sidebar-seccion">Configuración</div>
        <a href="<?= BASE_URL ?>/panel/admin/planes.php" class="sidebar-link <?= $_p_sb === 'planes' ? 'active' : '' ?>">
            <i class="bi bi-layers"></i> Planes
        </a>
        <a href="<?= BASE_URL ?>/panel/admin/modulos.php" class="sidebar-link <?= $_p_sb === 'modulos' ? 'active' : '' ?>">
            <i class="bi bi-puzzle"></i> Módulos
        </a>
        <a href="<?= BASE_URL ?>/panel/admin/configuracion.php" class="sidebar-link <?= $_p_sb === 'configuracion' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Configuración
        </a>
        <a href="<?= BASE_URL ?>/panel/admin/notificaciones.php" class="sidebar-link <?= $_p_sb === 'notificaciones' ? 'active' : '' ?>">
            <i class="bi bi-bell"></i> Notificaciones
        </a>

        <div class="sidebar-seccion">Sistema</div>
        <a href="<?= BASE_URL ?>/panel/admin/auditoria.php" class="sidebar-link <?= $_p_sb === 'auditoria' ? 'active' : '' ?>">
            <i class="bi bi-shield-check"></i> Auditoría
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/logout.php?tipo=admin">
            <i class="bi bi-box-arrow-left"></i> Cerrar sesión
        </a>
    </div>
</aside>

<!-- Toast + Modal globales -->
<div id="toast-contenedor"></div>
<div id="modal-confirmar" class="modal-overlay"></div>
