<?php
// ============================================================
// db.php — Singleton PDO
// ============================================================
// Uso:
//   DB::uno($sql, $params)     → ?array  (primera fila)
//   DB::todos($sql, $params)   → array   (todas las filas)
//   DB::valor($sql, $params)   → mixed   (primera columna de primera fila)
//   DB::insertar($sql, $params)→ string  (lastInsertId)
//   DB::consulta($sql, $params)→ PDOStatement
//   DB::get()                  → PDO     (instancia directa, para transacciones)
// ============================================================

class DB
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NOMBRE, DB_CHARSET
            );
            try {
                self::$pdo = new PDO($dsn, DB_USUARIO, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // En producción no exponer el mensaje de error
                error_log('[LaunchPHP] DB error: ' . $e->getMessage());
                die('No se pudo conectar a la base de datos. Verificá la configuración en config.php');
            }
        }
        return self::$pdo;
    }

    public static function uno(string $sql, array $p = []): ?array
    {
        $st = self::get()->prepare($sql);
        $st->execute($p);
        $r = $st->fetch();
        return $r ?: null;
    }

    public static function todos(string $sql, array $p = []): array
    {
        $st = self::get()->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function valor(string $sql, array $p = [])
    {
        $st = self::get()->prepare($sql);
        $st->execute($p);
        $v = $st->fetchColumn();
        return $v !== false ? $v : null;
    }

    public static function insertar(string $sql, array $p = []): string
    {
        $st = self::get()->prepare($sql);
        $st->execute($p);
        return self::get()->lastInsertId();
    }

    public static function consulta(string $sql, array $p = []): PDOStatement
    {
        $st = self::get()->prepare($sql);
        $st->execute($p);
        return $st;
    }
}
