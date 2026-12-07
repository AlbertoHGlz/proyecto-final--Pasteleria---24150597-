<?php
/**
 * modules/ventas/cancelar.php
 * Cancela una venta (solo admin, solo POST con token CSRF).
 * Solo cambia el estado; el trigger trg_venta_cancelada_restaura_stock
 * (sql/04_triggers.sql) devuelve las existencias al inventario.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirRol(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/modules/ventas/index.php');
}
csrf_validar();

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $filas = db_execute(
            "UPDATE ventas SET estado = 'cancelada' WHERE id_venta = ? AND estado = 'completada'",
            [$id]
        );
        flash($filas ? 'exito' : 'error', $filas ? "Venta #{$id} cancelada y stock restaurado." : 'La venta no existe o ya estaba cancelada.');
    } catch (PDOException $e) {
        flash('error', 'No se pudo cancelar: ' . db_mensaje_error($e));
    }
}

redirigir('/modules/ventas/index.php');
