# CLAUDE.md — LaunchPHP

Guía para Claude Code al trabajar en este repositorio.

---

## ¿Qué es LaunchPHP?

Base de arranque para SaaS en PHP puro. Sin frameworks, sin composer, sin npm.

**Stack:** PHP 8.x, PDO, Bootstrap Icons, Vanilla JS, MySQL/MariaDB.  
**Idioma:** Todo en español — archivos, variables, comentarios, UI. No mezclar inglés.  
**Repo:** https://github.com/gusandriuolo/launchphp

---

## Cómo correr el proyecto

1. Copiar en `htdocs/launchphp/` (XAMPP) o equivalente
2. Ajustar `config.php` (BASE_URL, DB_*)  
   — Las variables de mail y trial se configuran desde el panel admin → Configuración
3. Abrir `http://localhost/launchphp/install.php` — crea la BD y el admin
4. **Borrar `install.php` después de instalarlo**
5. Acceder a `http://localhost/launchphp/`

---

## Arquitectura

### Roles

| Rol | Guard | Panel |
|-----|-------|-------|
| Admin (dueño del SaaS) | `admin_guard()` | `/panel/admin/` |
| Usuario (cliente del SaaS) | `usuario_guard()` | `/panel/usuario/` |

### Entry points

| URL | Archivo |
|-----|---------|
| `/` | `index.php` (landing) |
| `/login.php` | login unificado (admin + usuario) |
| `/registro.php` | registro de nuevos usuarios |
| `/panel/admin/dashboard.php` | panel admin |
| `/panel/usuario/dashboard.php` | panel usuario |
| `/logout.php` | cierra sesión y redirige a login |

### Estructura de archivos

```
launchphp/
├── config.php              ← BASE_URL, DB_*, APP_VERSION, ROOT, SESION_NOMBRE
├── install.php             ← ejecutar una sola vez, luego borrar
├── login.php               ← login admin + usuario
├── registro.php            ← registro de usuarios
├── verificar.php           ← verificación de email
├── recuperar.php           ← solicitar reset de contraseña
├── restablecer.php         ← nueva contraseña con token
├── logout.php              ← cierra sesión
├── includes/
│   ├── db.php              ← clase DB (PDO singleton)
│   ├── functions.php       ← helpers globales + config_valor()
│   ├── auth.php            ← guards y sesiones
│   ├── mail.php            ← envío de emails (lee config de BD)
│   └── modulo_bloqueado.php ← pantalla "módulo no disponible"
├── panel/
│   ├── admin/
│   │   ├── includes/sidebar.php
│   │   ├── dashboard.php       ← KPIs + últimos registros
│   │   ├── usuarios.php        ← listado + alta de usuarios
│   │   ├── usuario_ficha.php   ← detalle/edición de usuario
│   │   ├── planes.php          ← CRUD planes + módulos del plan
│   │   ├── modulos.php         ← CRUD módulos del sistema
│   │   ├── notificaciones.php  ← envío de alertas a usuarios
│   │   ├── configuracion.php   ← config del SaaS (mail, trial, nombre)
│   │   └── auditoria.php       ← log de acciones
│   └── usuario/
│       ├── includes/sidebar.php ← nav dinámica desde BD + badge notifs
│       ├── dashboard.php        ← notificaciones admin + KPIs
│       ├── cuenta.php           ← datos personales + cambiar contraseña
│       ├── suscripcion.php      ← estado del plan + historial
│       ├── contactos.php        ← módulo: CRUD de contactos
│       ├── notas.php            ← módulo: notas/tareas con prioridad
│       └── reportes.php         ← módulo: KPIs de contactos + notas
├── public/
│   ├── css/
│   │   ├── base.css        ← variables, reset, utilidades
│   │   ├── panel.css       ← layout panel (sidebar + contenido)
│   │   └── app.css         ← componentes: botones, forms, alertas, toast, modal, badges
│   └── js/
│       └── app.js          ← toast, confirm, sidebar mobile, apiPost, flash
└── sql/
    ├── schema.sql          ← tablas + datos iniciales (v1.1)
    └── patch_v1.1.sql      ← parche para migrar BD existente
```

---

## Base de datos

### Tablas principales

| Tabla | Descripción |
|-------|-------------|
| `admins` | Administradores del SaaS |
| `configuracion` | Configuración editable del SaaS (mail, trial, etc.) |
| `planes` | Planes de suscripción |
| `modulos` | Módulos disponibles (catálogo global) |
| `plan_modulos` | Pivot: qué módulos tiene cada plan |
| `usuarios` | Clientes del SaaS |
| `suscripciones` | Historial de cobros por usuario |
| `recuperaciones` | Tokens de reset de contraseña |
| `auditoria` | Log de acciones críticas |
| `notificaciones` | Alertas enviadas por el admin a usuarios |
| `contactos` | Módulo: contactos por usuario |
| `notas` | Módulo: notas/tareas por usuario |

### Clase DB — métodos disponibles

```php
DB::uno($sql, $params)      // ?array — primera fila
DB::todos($sql, $params)    // array  — todas las filas
DB::valor($sql, $params)    // mixed  — primer campo de la primera fila
DB::insertar($sql, $params) // string — lastInsertId
DB::consulta($sql, $params) // PDOStatement
DB::get()                   // PDO — para transacciones manuales
```

Siempre usar métodos de DB::, nunca instanciar PDO directo.

---

## Helpers globales (`includes/functions.php`)

```php
h($str)                              // htmlspecialchars — SIEMPRE para output HTML
csrf_token()                         // genera/devuelve token CSRF de sesión
csrf_campo()                         // <input type="hidden" name="_csrf">
csrf_verificar($token)               // verifica CSRF (formularios + JSON)
auditar($origen, $actor_tipo, $actor_id, $accion, $desc) // log en auditoria
redirigir($url)                      // header Location + exit
flash_set($tipo, $mensaje)           // guarda flash en sesión
flash_get()                          // lee y borra flash de sesión
modulo_activo($clave, $usuario_id)   // bool — ¿tiene el usuario ese módulo?
modulo_guard($clave)                 // exit a modulo_bloqueado.php si no tiene acceso
usuario_con_acceso($usuario)         // bool — ¿puede operar? (trial/activo)
fmt_fecha($str)                      // 'DD/MM/YYYY'
fmt_fecha_hora($str)                 // 'DD/MM/YYYY HH:MM'
fmt_dinero($float)                   // '$X.XXX,XX'
fmt_nombre($str)                     // Title Case para nombres
json_ok($data)                       // JSON {"ok":true,...} + exit
json_error($msg)                     // JSON {"ok":false,"error":...} + exit
generar_token()                      // token hexadecimal seguro (32 bytes)
dias_trial($fecha_hasta)             // int — días restantes de trial
config_valor($clave, $default='')   // lee configuracion de BD (con cache estático)
```

### config_valor()

Lee de la tabla `configuracion` con cache en memoria. Úsalo para leer cualquier valor configurable del SaaS en lugar de constantes hardcodeadas.

```php
config_valor('app_nombre', APP_NOMBRE)     // nombre del SaaS
config_valor('mail_from')                  // email remitente SMTP
config_valor('trial_dias', '14')           // días de período trial
config_valor('mail_host')                  // servidor SMTP
```

Claves disponibles: `app_nombre`, `app_descripcion`, `trial_dias`, `mail_host`, `mail_port`, `mail_usuario`, `mail_pass`, `mail_from`, `mail_from_nombre`, `mail_encryption`.

---

## Auth (`includes/auth.php`)

```php
admin_guard()       // redirige a login si no autenticado — devuelve array admin
usuario_guard()     // redirige a login + verifica email + verifica acceso — devuelve array usuario
sesion_admin()      // ?array — datos del admin en sesión (o null)
sesion_usuario()    // ?array — datos del usuario en sesión (o null)
login_admin($admin)     // inicia sesión admin (session_regenerate_id)
login_usuario($usuario) // inicia sesión usuario (session_regenerate_id)
logout()            // destruye sesión + redirige a login
```

**Sesión del usuario:** `$_SESSION['usuario']` (no `$_SESSION['tenant']`)  
**Auditoría `actor_tipo`:** `'admin'` o `'usuario'` (no `'tenant'`)

---

## Sistema de módulos

La potencia de esta base es que agregar un módulo **no requiere ALTER TABLE ni tocar código existente**.

### Cómo agregar un módulo nuevo:

1. En `/panel/admin/modulos.php` → crear el módulo con su clave única (ej: `proyectos`)
2. En `/panel/admin/planes.php` → asignarlo a los planes que corresponda
3. Crear el archivo PHP principal en `panel/usuario/proyectos.php`
4. Al inicio del archivo, las dos líneas obligatorias: `$usuario = usuario_guard();` + `modulo_guard('proyectos');`

El sidebar del usuario lo muestra automáticamente — no hay que tocar `sidebar.php`.

### Módulos con múltiples archivos

Un módulo puede tener más de un archivo. Convención: **prefijo = clave del módulo**.

| Clave | Archivos permitidos |
|-------|-------------------|
| `proyectos` | `proyectos.php`, `proyectos_ficha.php`, `proyectos_nuevo.php` |
| `facturas` | `facturas.php`, `facturas_emitir.php`, `facturas_detalle.php` |

En la BD (`modulos.ruta`) va solo el archivo principal. El sidebar detecta las sub-páginas como parte del mismo módulo porque el nombre empieza con la clave (`str_starts_with`).

**Regla de seguridad obligatoria:** todas las sub-páginas deben tener las dos líneas de guard al inicio:

```php
// proyectos_ficha.php — sub-página del módulo
$usuario = usuario_guard();
modulo_guard('proyectos');  // misma clave que el módulo principal
```

Si falta cualquiera de las dos, la página queda desprotegida. No hay excepciones.

### Módulos de ejemplo incluidos

| Clave | Archivo | Descripción |
|-------|---------|-------------|
| `contactos` | `panel/usuario/contactos.php` | CRUD de contactos |
| `notas` | `panel/usuario/notas.php` | Notas/tareas con prioridad |
| `reportes` | `panel/usuario/reportes.php` | KPIs de contactos + notas |

### Flujo de `modulo_guard('clave')`:

```
usuario_guard() → verifica sesión + email + acceso
modulo_guard('clave') → busca en modulos + plan_modulos para el usuario actual
  → si no tiene acceso: include modulo_bloqueado.php + exit
  → si tiene acceso: continúa
```

---

## Sistema de notificaciones

El admin puede enviar notificaciones a todos los usuarios, a un plan o a un usuario específico.

**Panel admin:** `panel/admin/notificaciones.php` — crear, listar, desactivar.

**Tipos:** `info` | `advertencia` | `urgente`  
**Destino:** `todos` | `plan` (destino_id = plan_id) | `usuario` (destino_id = usuario_id)

Las notificaciones activas aparecen:
- Badge numérico en el sidebar del usuario (junto a Dashboard)
- Banners en el dashboard del usuario (coloreados según tipo)

---

## CSRF

**IMPORTANTE:** `apiPost()` envía `Content-Type: application/json`. Los datos NO llegan en `$_POST` — llegan en `php://input`. Siempre usar:

```php
$body = json_decode(file_get_contents('php://input'), true) ?? [];
if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');
$accion = $body['accion'] ?? '';
// usar $body['campo'] en lugar de $_POST['campo']
```

- Formularios HTML (casos raros): `<?= csrf_campo() ?>` dentro del `<form>`
- APIs JSON (todos los endpoints): incluir `_csrf: CSRF_TOKEN` en el body

---

## Auditoría

Registrar toda acción crítica. `auditar()` nunca rompe el flujo principal (captura excepciones internamente).

```php
auditar('cuenta', 'usuario', (int)$usuario['id'], 'password_cambiada', '');
auditar('planes', 'admin', (int)$admin['id'], 'plan_guardado', "Plan #{$id}: {$nombre}");
auditar('usuarios', 'admin', (int)$admin['id'], 'usuario_creado', "Email: {$email}");
```

Campos: `origen` (módulo), `actor_tipo` ('admin'|'usuario'), `actor_id`, `accion`, `descripcion`.

---

## CSS

### Archivos y responsabilidades

| Archivo | Contenido |
|---------|-----------|
| `public/css/base.css` | Variables CSS, reset, tipografía, utilidades |
| `public/css/panel.css` | Layout del panel: sidebar, contenido, header, cards, tablas, KPIs |
| `public/css/app.css` | Componentes compartidos: botones, forms, alertas, badges, toast, modal, paginación |

**Regla:** no usar `<style>` embebidos en páginas. Todo CSS va en los archivos de public/css/.

### Variables CSS principales (en base.css)

```css
--primario       /* color de acento principal */
--primario-soft  /* fondo suave del primario */
--fondo          /* fondo del body */
--fondo-2        /* fondo de cards/sidebar */
--texto-1        /* texto principal */
--texto-2        /* texto secundario */
--texto-3        /* texto terciario/placeholder */
--borde          /* color de bordes */
--exito / --exito-soft
--error  / --error-soft
--advertencia / --advertencia-soft
--info    / --info-soft
```

### Clases de componentes (app.css)

**Botones:**
```html
<button class="btn-primario">Guardar</button>
<button class="btn-primario btn-sm">Guardar</button>
<button class="btn-secundario">Cancelar</button>
<button class="btn-peligro">Eliminar</button>
<button class="btn-icono" title="Editar"><i class="bi bi-pencil"></i></button>
```

**Alertas:**
```html
<div class="alerta alerta-info">...</div>
<div class="alerta alerta-exito">...</div>
<div class="alerta alerta-advertencia">...</div>
<div class="alerta alerta-error">...</div>
```

**Badges:**
```html
<span class="badge badge-exito">Activo</span>
<span class="badge badge-error">Error</span>
<span class="badge badge-advertencia">Pendiente</span>
<span class="badge badge-info">Info</span>
<span class="badge badge-neutral">Inactivo</span>
```

**Formularios:**
```html
<div class="campo-grupo">
    <label class="campo-label">Nombre *</label>
    <input type="text" name="nombre" class="campo-input" required>
    <div class="campo-ayuda">Texto de ayuda opcional</div>
</div>
```

**Cards:**
```html
<div class="card">
    <div class="card-header">
        <div class="card-titulo">Título</div>
        <button class="btn-primario btn-sm">Acción</button>
    </div>
    <div class="card-body">...</div>
</div>
```

**Tablas:**
```html
<div class="tabla-wrap">
    <table>
        <thead><tr><th>Col</th></tr></thead>
        <tbody><tr><td>valor</td></tr></tbody>
    </table>
</div>
```

**Estado vacío:**
```html
<div class="estado-vacio">
    <div class="estado-vacio-icono"><i class="bi bi-inbox"></i></div>
    <h4>Sin registros</h4>
    <p>Descripción de qué hacer.</p>
</div>
```

---

## JavaScript (`public/js/app.js`)

```js
showToast(mensaje, tipo, duracion)      // tipos: 'ok', 'err', 'warn', 'info'
confirmar(mensaje, onSi, onNo)          // callback-based
confirmarAsync(mensaje)                 // Promise<boolean> — usar con await
apiPost(url, datos)                     // fetch POST con CSRF + JSON
```

**Constante CSRF (agregar en cada página antes de `</body>`):**
```php
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
```

**Nunca usar** `alert()`, `confirm()`, `prompt()` — usar las funciones del sistema.

---

## Flash messages

```php
// Servidor: guardar flash (solo para post-login / post-registro)
flash_set('exito', 'Bienvenido.');
redirigir(BASE_URL . '/panel/usuario/dashboard.php');

// HTML: renderizar (app.js lo lee automáticamente)
<?php if ($flash): ?>
<div id="flash-msg"
     data-tipo="<?= h($flash['tipo']) ?>"
     data-mensaje="<?= h($flash['mensaje']) ?>"></div>
<?php endif; ?>
```

`app.js` lee el `#flash-msg` al cargar y muestra el toast correspondiente.  
**Nota:** para operaciones CRUD, usar `json_ok()`/`json_error()` + `showToast()` en JS. Flash solo para recargas reales (login/registro).

---

## Regla de UX: sin recarga de página

**Todas** las operaciones CRUD se hacen via `fetch()` / `apiPost()` + toast. Nunca `<form method="POST">` con recarga para datos.

```php
// Al inicio de cada página con POST:
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');

    $accion = $body['accion'] ?? '';

    if ($accion === 'crear') {
        // validar + insertar
        json_ok(['id' => $id]);
    }
    if ($accion === 'editar') {
        // validar + actualizar
        json_ok([]);
    }
    if ($accion === 'eliminar') {
        // eliminar
        json_ok([]);
    }
    json_error('Acción desconocida');
}
```

```js
// En el JS de la página:
async function guardar() {
    const r = await apiPost(location.pathname, { accion: 'crear', nombre, ... });
    if (r.ok) {
        showToast('Creado', 'ok');
        // actualizar DOM o location.reload() después de un breve delay
    } else {
        showToast(r.error, 'err');
    }
}
```

**Excepción:** login y registro recargan por redirect post-auth.

---

## Patrón estándar de una página del panel

```php
<?php
require_once __DIR__ . '/../../config.php';
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/functions.php';
require_once ROOT . '/includes/auth.php';

$usuario = usuario_guard();        // o admin_guard()
modulo_guard('mi-modulo');         // si es módulo opcional
$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!csrf_verificar($body['_csrf'] ?? null)) json_error('Token inválido');
    $accion = $body['accion'] ?? '';
    // procesar accion...
    json_error('Acción desconocida');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi página · <?= APP_NOMBRE ?></title>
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
            <div class="panel-titulo">Mi página</div>
        </header>
        <main class="panel-cuerpo">
            <?php if ($flash): ?>
            <div id="flash-msg" data-tipo="<?= h($flash['tipo']) ?>" data-mensaje="<?= h($flash['mensaje']) ?>"></div>
            <?php endif; ?>

            <!-- contenido -->

        </main>
    </div>
</div>
<script>const CSRF_TOKEN = '<?= csrf_token() ?>';</script>
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
```

---

## Seguridad — reglas no negociables

1. **Siempre `h()` para output HTML** — sin excepción
2. **Siempre verificar CSRF en POST** — leer de `$body` (JSON), no de `$_POST`
3. **Siempre `usuario_guard()` o `admin_guard()`** al inicio de cada página protegida
4. **Siempre filtrar por `usuario_id`** — en cada query que accede a datos del usuario
5. **Nunca mostrar errores PHP en producción** — configurar en `php.ini` o `.htaccess`
6. **Nunca guardar contraseñas en texto plano** — siempre `password_hash()` / `password_verify()`
7. **Nunca hacer datos directos en SQL** — siempre parámetros preparados vía DB::

---

## Suscripciones / Trial

Al registrarse, el usuario queda en `estado = 'trial'` con `trial_hasta = NOW() + config_valor('trial_dias', 14)`.

Estados válidos en `usuarios.estado`:
- `trial` — período de prueba activo
- `activo` — suscripción al día
- `suspendido` — deuda, acceso limitado
- `cancelado` — dado de baja

`usuario_guard()` llama internamente a `usuario_con_acceso()` que bloquea si el usuario está suspendido, cancelado o con trial vencido.

Los días de trial se configuran en **Admin → Configuración → Datos del SaaS → Días de trial** (tabla `configuracion`, clave `trial_dias`).

---

## Versionado

Incrementar `APP_VERSION` en `config.php` en cada deploy que:
- Modifique CSS o JS (cache-busting via `?v=`)
- Agregue/quite elementos de UI
- Cambie comportamiento de formularios
- Agregue migración de BD

Formato: `X.Y.Z` (mayor.menor.parche).

### Cache-busting — regla obligatoria

**Todos** los `<link>` de CSS y `<script>` de JS deben incluir `?v=<?= APP_VERSION ?>`.
Sin excepción, en todas las páginas (panel, auth, landing, includes).

```html
<!-- ✓ Correcto -->
<link href="<?= BASE_URL ?>/public/css/base.css?v=<?= APP_VERSION ?>" rel="stylesheet">
<link href="<?= BASE_URL ?>/public/css/panel.css?v=<?= APP_VERSION ?>" rel="stylesheet">
<link href="<?= BASE_URL ?>/public/css/app.css?v=<?= APP_VERSION ?>" rel="stylesheet">
<script src="<?= BASE_URL ?>/public/js/app.js?v=<?= APP_VERSION ?>"></script>

<!-- ✗ Incorrecto — sin versión -->
<link href="<?= BASE_URL ?>/public/css/base.css" rel="stylesheet">
```

---

## Convenciones de desarrollo

- **Nombres en español:** variables, funciones, columnas, comentarios
- **Sin jQuery:** Vanilla JS puro
- **Sin frameworks PHP:** PHP puro con PDO
- **Sin build steps:** no npm, no composer
- **Un `require_once` al inicio de cada página** — no autoload
- **CSS en archivos externos** — no `<style>` embebidos en páginas
- **CRUD sin recarga** — `apiPost()` + `json_ok()`/`json_error()` + `showToast()`
- **Flash solo para post-auth** — login, registro, verificación email

---

## Qué NO hacer

- No usar `alert()`, `confirm()`, `prompt()` — usar `showToast()` y `confirmarAsync()`
- No mezclar inglés en la UI ni en variables PHP
- No instanciar PDO directo — siempre `DB::*`
- No hardcodear IDs de planes o módulos — consultar siempre la BD
- No modificar `schema.sql` para cambios post-instalación — crear `sql/migration_XX.sql`
- No omitir `h()` en output — es XSS directo
- No omitir verificación CSRF — es CSRF directo
- No omitir filtro por `usuario_id` en queries — es data leak entre usuarios
- No leer `$_POST['_csrf']` para APIs JSON — leer de `$body` parseado de `php://input`
- No usar la palabra "tenant" en UI ni en código — el término correcto es "usuario"
- No hardcodear constantes MAIL_* ni TRIAL_DIAS — usar `config_valor()`
