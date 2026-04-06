# LaunchPHP

Base de arranque para SaaS en PHP puro. Sin frameworks, sin composer, sin npm. Arrancá tu propio producto en horas, no en semanas.

---

## ¿Qué incluye?

- **Panel admin** — gestión de usuarios, planes, módulos, notificaciones, configuración del SaaS
- **Panel usuario** — dashboard, cuenta, suscripción, módulos dinámicos según plan
- **Sistema de módulos** — agregás un módulo en la BD y aparece en el menú automáticamente, sin tocar código existente
- **Autenticación completa** — registro, login, verificación de email, recuperación de contraseña
- **Notificaciones** — el admin envía alertas a todos los usuarios, a un plan o a uno específico
- **Configuración del SaaS desde el panel** — nombre, SMTP, días de trial, sin tocar archivos
- **3 módulos de ejemplo** — Contactos, Notas/Tareas, Reportes
- **Sin recarga de página** — todo CRUD via fetch + JSON, sin recargar

**Stack:** PHP 8.x · PDO · MySQL/MariaDB · Bootstrap Icons · Vanilla JS

---

## Cómo ejecutarlo

### Requisitos

- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.4+
- Servidor web (Apache/Nginx) — en desarrollo: XAMPP, Laragon, etc.

### Instalación

```bash
# 1. Clonar el repo
git clone https://github.com/gusandriuolo/launchphp.git mi-saas
cd mi-saas

# 2. Copiar en el directorio web
# XAMPP: mover/copiar a C:/xampp/htdocs/mi-saas
# Laragon: mover/copiar a C:/laragon/www/mi-saas
```

```php
// 3. Editar config.php con tus datos de entorno
define('BASE_URL', 'http://localhost/mi-saas');   // URL local
define('DB_HOST',   'localhost');
define('DB_NOMBRE', 'mi-saas');      // la BD se crea sola en el paso siguiente
define('DB_USUARIO', 'root');
define('DB_PASS',    '');
```

```
# 4. Abrir en el navegador:
http://localhost/mi-saas/install.php

→ Crea la BD, las tablas y el usuario admin
→ Credenciales: admin@launchphp.com / admin1234

# 5. Borrar install.php (importante en producción)
```

### Primer acceso

- **Admin:** `http://localhost/mi-saas/panel/admin/` → Credenciales del paso anterior
- **Landing:** `http://localhost/mi-saas/` → Página de marketing
- **Registro de usuario:** `http://localhost/mi-saas/registro.php`

### Configuración inicial (desde el panel admin)

1. Admin → **Configuración** → poner nombre del SaaS, SMTP, días de trial
2. Admin → **Planes** → ajustar los 3 planes de ejemplo o crear los propios
3. Admin → **Módulos** → activar/desactivar módulos del catálogo

---

## Cómo pedir a Claude que agregue módulos

LaunchPHP está diseñado para trabajar con Claude Code. El archivo `CLAUDE.md` (en la raíz) contiene toda la arquitectura, convenciones y patrones que Claude necesita para generar código coherente.

### Prompt de ejemplo para agregar un módulo

```
Agregá un módulo llamado "Proyectos" al panel de usuario.

Clave del módulo: proyectos
Ícono: bi-kanban
Ruta principal: proyectos.php

Tablas necesarias:
- proyectos: usuario_id, nombre, descripcion, estado (activo/pausado/terminado), creado_en

Funcionalidad:
- Listar proyectos con filtro por estado
- Crear y editar desde modal sin recargar página
- Eliminar con confirmación
- Si tiene múltiples archivos, usar la convención: proyectos.php (listado), proyectos_ficha.php (detalle)

Después de crear los archivos, dame el INSERT SQL para registrar el módulo en la BD.
```

Claude lee `CLAUDE.md` y genera código que sigue las mismas convenciones del proyecto: guards, CSRF, `apiPost()`, `json_ok()`/`json_error()`, sin recargas.

### Lo que hacés después de que Claude genere el código

1. Ejecutar el INSERT que te da Claude en tu BD
2. En Admin → **Módulos** → verificar que aparezca el módulo nuevo
3. En Admin → **Planes** → asignarlo a los planes que corresponda
4. El módulo aparece automáticamente en el menú del usuario sin tocar más archivos

---

## Módulos con múltiples archivos

Un módulo puede tener más de un archivo PHP. La convención es usar el **nombre de la clave como prefijo**:

| Clave del módulo | Archivos |
|-----------------|----------|
| `proyectos` | `proyectos.php` (listado), `proyectos_ficha.php` (detalle), `proyectos_nuevo.php` (formulario largo) |
| `facturas` | `facturas.php` (listado), `facturas_emitir.php` (emisión), `facturas_detalle.php` (ver) |
| `clientes` | `clientes.php` (listado), `clientes_ficha.php` (detalle + CC) |

**En la BD (`modulos.ruta`)** va solo el archivo principal: `proyectos.php`. El sidebar apunta ahí.

**Los sub-archivos** usan los mismos guards y el sidebar los detecta como parte del mismo módulo porque el nombre empieza con la clave:

```php
// proyectos_ficha.php
$usuario = usuario_guard();
modulo_guard('proyectos');  // misma clave que el módulo principal
// ... resto del código
```

El ítem "Proyectos" en el sidebar queda resaltado tanto en `proyectos.php` como en `proyectos_ficha.php` y `proyectos_nuevo.php`.

**Acceso bloqueado:** si un usuario sin el módulo `proyectos` en su plan intenta acceder directamente a `proyectos_ficha.php` por URL, el `modulo_guard('proyectos')` lo intercepta y muestra la pantalla de "módulo no disponible". La seguridad funciona porque ambas líneas (`usuario_guard()` + `modulo_guard()`) son obligatorias en **todos** los archivos del módulo, incluyendo las sub-páginas.

---

## Estructura de archivos

```
launchphp/
├── config.php              ← URL, DB, versión (editar antes de instalar)
├── install.php             ← ejecutar una vez, luego borrar
├── login.php / registro.php / verificar.php / recuperar.php / restablecer.php
├── includes/
│   ├── db.php              ← clase DB (PDO singleton)
│   ├── functions.php       ← helpers: h(), csrf, fmt_*, json_ok, config_valor...
│   ├── auth.php            ← guards y sesiones
│   └── mail.php            ← envío de emails vía SMTP
├── panel/
│   ├── admin/              ← dashboard, usuarios, planes, módulos, notificaciones, config
│   └── usuario/            ← dashboard, cuenta, suscripción + módulos dinámicos
├── public/
│   ├── css/                ← base.css, panel.css, app.css
│   └── js/app.js           ← toast, confirm, apiPost, sidebar mobile
└── sql/
    └── schema.sql           ← instalación completa desde cero
```

---

## Licencia

MIT — hacé lo que quieras, usalo en proyectos comerciales, adaptalo, vendelo.
