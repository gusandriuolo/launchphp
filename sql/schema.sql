-- ============================================================
-- LaunchPHP — Schema v1.1
-- ============================================================
-- Crear la base de datos antes de importar:
--   CREATE DATABASE launchphp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Luego correr install.php para crear el admin inicial.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── Administradores del SaaS ──────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    creado_en    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Configuración global del SaaS ─────────────────────────────
-- Clave-valor editable desde panel/admin/configuracion.php.
-- Las constantes de entorno (DB_*, BASE_URL) quedan en config.php.
CREATE TABLE IF NOT EXISTS configuracion (
    clave        VARCHAR(100) PRIMARY KEY,
    valor        TEXT,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Planes de suscripción ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS planes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  TEXT,
    precio       DECIMAL(10,2) DEFAULT 0.00,
    activo       TINYINT(1) DEFAULT 1,
    creado_en    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Módulos disponibles (sistema de plugins) ──────────────────
-- Agregar un módulo = 1 INSERT acá + crear sus archivos.
-- Sin ALTER TABLE, sin tocar sidebar ni guards.
CREATE TABLE IF NOT EXISTS modulos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave        VARCHAR(50)  NOT NULL UNIQUE,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  TEXT,
    icono        VARCHAR(50)  DEFAULT 'bi-puzzle',
    ruta         VARCHAR(200),
    activo       TINYINT(1)   DEFAULT 1,
    orden        INT          DEFAULT 0,
    creado_en    DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Módulos por plan (pivot) ──────────────────────────────────
CREATE TABLE IF NOT EXISTS plan_modulos (
    plan_id      INT UNSIGNED NOT NULL,
    modulo_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (plan_id, modulo_id),
    FOREIGN KEY (plan_id)   REFERENCES planes(id)  ON DELETE CASCADE,
    FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Usuarios (clientes del SaaS) ─────────────────────────────
-- rol: 'propietario' es el dueño de la cuenta.
-- 'operador' es un nivel inferior con permisos reducidos (estructura lista,
--  lógica de permisos a implementar según el proyecto).
CREATE TABLE IF NOT EXISTS usuarios (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre              VARCHAR(150) NOT NULL,
    email               VARCHAR(150) NOT NULL UNIQUE,
    password            VARCHAR(255) NOT NULL,
    rol                 ENUM('propietario','operador') DEFAULT 'propietario',
    plan_id             INT UNSIGNED NULL,
    trial_hasta         DATE NULL,
    estado              ENUM('trial','activo','suspendido','cancelado') DEFAULT 'trial',
    email_verificado    TINYINT(1)   DEFAULT 0,
    token_verificacion  VARCHAR(64)  NULL,
    creado_en           DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES planes(id) ON DELETE SET NULL,
    INDEX idx_email   (email),
    INDEX idx_estado  (estado),
    INDEX idx_plan    (plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Suscripciones (historial de cobros) ───────────────────────
CREATE TABLE IF NOT EXISTS suscripciones (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id   INT UNSIGNED NOT NULL,
    plan_id      INT UNSIGNED NULL,
    estado       ENUM('pendiente','pagado','vencido','cancelado') DEFAULT 'pendiente',
    monto        DECIMAL(10,2) DEFAULT 0.00,
    fecha_desde  DATE NULL,
    fecha_hasta  DATE NULL,
    notas        TEXT,
    creado_en    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id)    REFERENCES planes(id)   ON DELETE SET NULL,
    INDEX idx_usuario (usuario_id),
    INDEX idx_estado  (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Recuperación de contraseña ────────────────────────────────
CREATE TABLE IF NOT EXISTS recuperaciones (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(150) NOT NULL,
    token        VARCHAR(64)  NOT NULL UNIQUE,
    expira_en    DATETIME     NOT NULL,
    usado        TINYINT(1)   DEFAULT 0,
    creado_en    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Auditoría ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS auditoria (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    origen       VARCHAR(50)  NOT NULL,
    actor_tipo   ENUM('admin','usuario') NOT NULL,
    actor_id     INT UNSIGNED NOT NULL,
    accion       VARCHAR(100) NOT NULL,
    descripcion  TEXT,
    ip           VARCHAR(45),
    creado_en    DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_actor  (actor_tipo, actor_id),
    INDEX idx_origen (origen),
    INDEX idx_fecha  (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Notificaciones (admin → usuarios) ─────────────────────────
CREATE TABLE IF NOT EXISTS notificaciones (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo      VARCHAR(200) NOT NULL,
    mensaje     TEXT NOT NULL,
    tipo        ENUM('info','advertencia','urgente') DEFAULT 'info',
    destino     ENUM('todos','plan','usuario') DEFAULT 'todos',
    destino_id  INT UNSIGNED NULL,
    activa      TINYINT(1) DEFAULT 1,
    creado_en   DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activa (activa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Contactos (módulo ejemplo del usuario) ────────────────────
CREATE TABLE IF NOT EXISTS contactos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT UNSIGNED NOT NULL,
    nombre      VARCHAR(150) NOT NULL,
    email       VARCHAR(150),
    telefono    VARCHAR(50),
    empresa     VARCHAR(150),
    notas       TEXT,
    creado_en   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Notas / Tareas (módulo ejemplo del usuario) ───────────────
CREATE TABLE IF NOT EXISTS notas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT UNSIGNED NOT NULL,
    titulo      VARCHAR(200) NOT NULL,
    contenido   TEXT,
    completada  TINYINT(1) DEFAULT 0,
    prioridad   ENUM('baja','media','alta') DEFAULT 'media',
    creado_en   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_completada (completada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ── Datos iniciales ───────────────────────────────────────────

-- Planes
INSERT INTO planes (nombre, descripcion, precio) VALUES
('Gratis',       'Plan de prueba gratuito con funciones básicas',   0.00),
('Profesional',  'Acceso completo a todos los módulos del sistema', 29.00),
('Empresarial',  'Para equipos grandes con soporte prioritario',    79.00);

-- Módulos de ejemplo
INSERT INTO modulos (clave, nombre, descripcion, icono, ruta, orden) VALUES
('contactos', 'Contactos',    'Gestión de contactos y agenda',       'bi-person-lines-fill', 'contactos.php', 10),
('notas',     'Notas/Tareas', 'Notas y lista de tareas pendientes',  'bi-journal-check',    'notas.php',     20),
('reportes',  'Reportes',     'Resumen y métricas de tu actividad',  'bi-bar-chart-line',   'reportes.php',  30);

-- Plan Profesional: todos los módulos
INSERT INTO plan_modulos (plan_id, modulo_id)
SELECT 2, id FROM modulos;

-- Plan Empresarial: todos los módulos
INSERT INTO plan_modulos (plan_id, modulo_id)
SELECT 3, id FROM modulos;

-- Configuración inicial
INSERT INTO configuracion (clave, valor) VALUES
('app_nombre',      'LaunchPHP'),
('app_descripcion', 'Tu plataforma SaaS'),
('mail_host',       ''),
('mail_port',       '587'),
('mail_usuario',    ''),
('mail_pass',       ''),
('mail_from',       ''),
('mail_from_nombre',''),
('mail_encryption', 'tls'),
('trial_dias',      '14');

-- El admin se crea desde install.php (password hasheado con password_hash)
