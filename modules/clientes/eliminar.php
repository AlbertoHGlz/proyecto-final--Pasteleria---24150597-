<?php
/**
 * modules/clientes/eliminar.php
 * DELETE del CRUD (solo admin, solo POST con token CSRF).
 * Regla de negocio: si el cliente tiene ventas NO se borra (se conserva el
 * historial); en su lugar se desactiva.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirRol(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/modules/clientes/index.php');
}
csrf_validar();

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $ventas = (int)(db_fetch_one('SELECT COUNT(*) AS c FROM ventas WHERE id_cliente = ?', [$id])['c'] ?? 0);

        if ($ventas > 0) {
            db_execute('UPDATE clientes SET activo = 0 WHERE id_cliente = ?', [$id]);
            flash('exito', "El cliente tiene {$ventas} venta(s) registradas, por eso se desactivó en lugar de eliminarse.");
        } else {
            db_execute('DELETE FROM clientes WHERE id_cliente = ?', [$id]);
            flash('exito', 'Cliente eliminado.');
        }
    } catch (PDOException $e) {
        flash('error', 'No se pudo eliminar: ' . db_mensaje_error($e));
    }
}

redirigir('/modules/clientes/index.php');
