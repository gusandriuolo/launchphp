<?php
// ============================================================
// config.php — Configuración de entorno
// ============================================================
// Solo valores que dependen del entorno (local vs producción).
// Los datos del negocio (nombre, mail, trial) se configuran
// desde el panel admin → Configuración.
// ============================================================

// ── App ───────────────────────────────────────────────────────
define('APP_NOMBRE',  'LaunchPHP');
define('APP_VERSION', '1.1.1');

// URL base sin barra final. En local: 'http://localhost/launchphp'
define('BASE_URL', 'http://localhost/launchphp');

// Ruta absoluta al raíz del proyecto (no modificar)
define('ROOT', __DIR__);

// ── Base de datos ─────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NOMBRE',  'launchphp');
define('DB_USUARIO', 'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Sesión ────────────────────────────────────────────────────
define('SESION_NOMBRE', 'launchphp_sess');
