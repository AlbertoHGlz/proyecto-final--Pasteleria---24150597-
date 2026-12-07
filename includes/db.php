<?php
/**
 * includes/db.php
 * ---------------------------------------------------------------
 * Helpers de consultas. TODAS usan sentencias preparadas (PDO), por lo
 * que los valores del usuario viajan como parámetros y no como SQL.
 * Usan db() (includes/auth.php): la conexión depende del rol de la sesión.
 */

require_once __DIR__ . '/auth.php';

/** SELECT que devuelve todas las filas. */
function db_fetch_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** SELECT que devuelve una sola fila (o null). */
function db_fetch_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $fila = $stmt->fetch();
    return $fila ?: null;
}

/** INSERT / UPDATE / DELETE: devuelve las filas afectadas. */
function db_execute(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** Último ID autoincrementado (misma conexión que el INSERT). */
function db_last_id(): string
{
    return db()->lastInsertId();
}

/**
 * Ejecuta un procedimiento almacenado con CALL.
 *
 * @param string $procedure nombre del procedimiento (se valida: solo letras, números y _)
 * @param array  $params    valores para los parámetros IN
 * @param array  $outVars   nombres de las variables de sesión que recibirán los parámetros OUT
 * @return array ['sets' => [resultset1, resultset2...], 'out' => ['variable' => valor]]
 *
 * Ejemplo con OUT:
 *   db_call_multi('sp_valor_inventario', [], ['valor_prod', 'valor_ing']);
 *   -> CALL sp_valor_inventario(@valor_prod, @valor_ing); SELECT @valor_prod, @valor_ing;
 */
function db_call_multi(string $procedure, array $params = [], array $outVars = []): array
{
    $identificador = '/^[A-Za-z_][A-Za-z0-9_]*$/';
    if (!preg_match($identificador, $procedure)) {
        throw new InvalidArgumentException('Nombre de procedimiento inválido.');
    }
    foreach ($outVars as $nombre) {
        if (!preg_match($identificador, $nombre)) {
            throw new InvalidArgumentException('Nombre de variable OUT inválido.');
        }
    }

    $pdo = db();

    // ?, ?, @salida1, @salida2
    $args = array_merge(
        array_fill(0, count($params), '?'),
        array_map(fn($v) => '@' . $v, $outVars)
    );

    $stmt = $pdo->prepare('CALL ' . $procedure . '(' . implode(', ', $args) . ')');
    $stmt->execute(array_values($params));

    // Un procedimiento puede devolver varios result sets: se leen todos.
    // (Si no se consumen, la siguiente consulta en esta conexión fallaría.)
    $sets = [];
    do {
        if ($stmt->columnCount() > 0) {
            $sets[] = $stmt->fetchAll();
        }
    } while ($stmt->nextRowset());
    $stmt->closeCursor();

    // Lee los parámetros OUT desde las variables de sesión de MySQL.
    $out = [];
    if ($outVars) {
        $cols = implode(', ', array_map(fn($v) => "@{$v} AS {$v}", $outVars));
        $lectura = $pdo->prepare('SELECT ' . $cols);
        $lectura->execute();
        $out = $lectura->fetch() ?: [];
    }

    return ['sets' => $sets, 'out' => $out];
}

/** Atajo: ejecuta CALL y devuelve solo el primer result set. */
function db_call(string $procedure, array $params = []): array
{
    return db_call_multi($procedure, $params)['sets'][0] ?? [];
}

/**
 * Texto legible de un error de MySQL.
 * Para los SIGNAL de los procedimientos/triggers devuelve solo el mensaje
 * que escribió el programador (sin "SQLSTATE[45000]...").
 */
function db_mensaje_error(Throwable $e): string
{
    $m = $e->getMessage();
    if (preg_match('/SQLSTATE\[[^\]]+\]:[^:]*:\s*\d+\s*(.*)$/s', $m, $coincide)) {
        return trim($coincide[1]);
    }
    return $m;
}
