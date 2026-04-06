<?php
// ============================================================
// functions.php — Helpers globales
// ============================================================

// ── Seguridad ─────────────────────────────────────────────────

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_verificar(?string $token): bool
{
    return !empty($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], (string)$token);
}

// ── Auditoría ─────────────────────────────────────────────────

function auditar(string $origen, string $actor_tipo, int $actor_id, string $accion, string $desc = ''): void
{
    try {
        DB::insertar(
            'INSERT INTO auditoria (origen, actor_tipo, actor_id, accion, descripcion, ip) VALUES (?,?,?,?,?,?)',
            [$origen, $actor_tipo, $actor_id, $accion, $desc, $_SERVER['REMOTE_ADDR'] ?? '']
        );
    } catch (\Throwable $e) {
        // Nunca romper el flujo principal por un error de auditoría
    }
}

// ── Configuración desde BD ────────────────────────────────────

/**
 * Leer un valor de la tabla `configuracion`.
 * Cache en memoria: solo 1 query por request sin importar cuántas veces se llame.
 */
function config_valor(string $clave, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = DB::todos('SELECT clave, valor FROM configuracion');
            foreach ($rows as $r) {
                $cache[$r['clave']] = $r['valor'] ?? '';
            }
        } catch (\Throwable $e) {
            // Si la tabla no existe todavía, devolver defaults
        }
    }
    return $cache[$clave] ?? $default;
}

// ── Navegación ────────────────────────────────────────────────

/** @return never */
function redirigir(string $url): never
{
    header("Location: $url");
    exit;
}

// ── Flash messages ────────────────────────────────────────────

function flash_set(string $tipo, string $mensaje): void
{
    $_SESSION['_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_get(): ?array
{
    $f = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $f;
}

// ── Módulos ───────────────────────────────────────────────────

function modulo_activo(string $clave, int $usuario_id): bool
{
    static $cache = [];
    $key = "{$usuario_id}:{$clave}";
    if (!isset($cache[$key])) {
        $cache[$key] = (bool)DB::valor(
            'SELECT 1 FROM modulos m
             JOIN plan_modulos pm ON pm.modulo_id = m.id
             JOIN usuarios u ON u.plan_id = pm.plan_id
             WHERE m.clave = ? AND u.id = ? AND m.activo = 1',
            [$clave, $usuario_id]
        );
    }
    return $cache[$key];
}

function modulo_guard(string $clave): void
{
    $usuario = $_SESSION['usuario'] ?? null;
    if (!$usuario || !modulo_activo($clave, (int)$usuario['id'])) {
        require ROOT . '/includes/modulo_bloqueado.php';
        exit;
    }
}

// ── Acceso del usuario ────────────────────────────────────────

function usuario_con_acceso(array $usuario): bool
{
    if ($usuario['estado'] === 'activo') return true;
    if ($usuario['estado'] === 'trial') {
        return !empty($usuario['trial_hasta']) && strtotime($usuario['trial_hasta']) >= strtotime('today');
    }
    return false;
}

// ── Formateo ──────────────────────────────────────────────────

function fmt_fecha(string $str): string
{
    $t = strtotime($str);
    return $t ? date('d/m/Y', $t) : $str;
}

function fmt_fecha_hora(string $str): string
{
    $t = strtotime($str);
    return $t ? date('d/m/Y H:i', $t) : $str;
}

function fmt_dinero(float $monto): string
{
    return '$' . number_format($monto, 2, ',', '.');
}

function fmt_nombre(string $str): string
{
    return mb_convert_case(mb_strtolower(trim($str)), MB_CASE_TITLE, 'UTF-8');
}

// ── JSON API ──────────────────────────────────────────────────

/** @return never */
function json_ok(array $data = []): never
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(['ok' => true], $data));
    exit;
}

/** @return never */
function json_error(string $msg): never
{
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

// ── Utilidades ────────────────────────────────────────────────

function generar_token(): string
{
    return bin2hex(random_bytes(32));
}

function dias_trial(string $fecha_hasta): int
{
    $diff = strtotime($fecha_hasta) - strtotime('today');
    return max(0, (int)floor($diff / 86400));
}
