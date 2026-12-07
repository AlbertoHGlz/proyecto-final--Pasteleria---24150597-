<?php
/**
 * modules/productos/eliminar.php
 * DELETE del CRUD (solo admin, solo POST con token CSRF).
 * La FK detalle_ventas -> productos es ON DELETE RESTRICT: un producto que ya se
 * vendió no puede borrarse. En ese caso se desactiva (baja lógica).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/imagenes.php';
requerirRol(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('/modules/productos/index.php');
}
csrf_validar();

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $foto = db_fetch_one('SELECT imagen FROM productos WHERE id_producto = ?', [$id])['imagen'] ?? null;
        db_execute('DELETE FROM productos WHERE id_producto = ?', [$id]);
        borrar_imagen_producto($foto);      // se elimina también la foto del disco
        flash('exito', 'Producto eliminado.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {            // violación de llave foránea (RESTRICT)
            db_execute('UPDATE productos SET activo = 0 WHERE id_producto = ?', [$id]);
            flash('exito', 'El producto tiene ventas registradas, por eso se desactivó en lugar de eliminarse.');
        } else {
            flash('error', 'No se pudo eliminar: ' . db_mensaje_error($e));
        }
    }
}

redirigir('/modules/productos/index.php');
