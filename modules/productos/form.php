<?php
/**
 * modules/productos/form.php
 * Alta y edición de productos (CREATE / UPDATE del CRUD del catálogo).
 * Roles: admin y vendedor. El HTML vive en includes/forms/producto.php.
 * Además guarda la FOTO del producto (ver includes/imagenes.php).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/imagenes.php';
requerirRol(['admin', 'vendedor']);

$id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$producto = null;
$titulo   = $id ? 'Editar producto' : 'Nuevo producto';

if ($id) {
    $producto = db_fetch_one('SELECT * FROM productos WHERE id_producto = ?', [$id]);
    if (!$producto) {
        flash('error', 'El producto no existe.');
        redirigir('/modules/productos/index.php');
    }
}

$categorias = db_fetch_all('SELECT id_categoria, nombre FROM categorias WHERE activo = 1 ORDER BY nombre');
$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();

    $nombre       = trim($_POST['nombre'] ?? '');
    $id_categoria = (int)($_POST['id_categoria'] ?? 0);
    $precio       = (float)($_POST['precio'] ?? 0);
    $stock        = (int)($_POST['stock'] ?? 0);
    $stock_minimo = (int)($_POST['stock_minimo'] ?? 5);
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $activo       = isset($_POST['activo']) ? 1 : 0;
    $quitarImagen = isset($_POST['quitar_imagen']);

    if ($nombre === '' || $id_categoria <= 0 || $precio < 0 || $stock < 0 || $stock_minimo < 0) {
        $error = 'Nombre, categoría y valores numéricos válidos (no negativos) son obligatorios.';
    } else {
        $imagenActual = $producto['imagen'] ?? null;   // foto que tiene hoy (si existe)
        $imagenNueva  = null;                          // foto recién subida (si el usuario eligió una)

        try {
            // 1) Si el usuario eligió un archivo, se valida y se guarda en disco.
            if (!empty($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagenNueva = guardar_imagen_producto($_FILES['imagen']);
            }

            // 2) Foto final: la nueva, o la actual, o ninguna si marcó "Quitar".
            $imagenFinal = $imagenNueva ?? ($quitarImagen ? null : $imagenActual);

            // 3) Guarda en la base de datos (consulta preparada).
            if ($id) {
                db_execute(
                    'UPDATE productos
                     SET id_categoria=?, nombre=?, descripcion=?, imagen=?, precio=?, stock=?, stock_minimo=?, activo=?
                     WHERE id_producto=?',
                    [$id_categoria, $nombre, $descripcion, $imagenFinal, $precio, $stock, $stock_minimo, $activo, $id]
                );
                $exito = 'Producto actualizado correctamente.';   // el trigger de auditoría registra el cambio
            } else {
                db_execute(
                    'INSERT INTO productos (id_categoria, nombre, descripcion, imagen, precio, stock, stock_minimo, activo)
                     VALUES (?,?,?,?,?,?,?,?)',
                    [$id_categoria, $nombre, $descripcion, $imagenFinal, $precio, $stock, $stock_minimo, $activo]
                );
                $exito = 'Producto creado correctamente.';
                $id = (int)db_last_id();
            }

            // 4) Ya guardado: si la foto cambió, se borra del disco la anterior.
            if ($imagenActual && $imagenFinal !== $imagenActual) {
                borrar_imagen_producto($imagenActual);
            }

            $producto = db_fetch_one('SELECT * FROM productos WHERE id_producto = ?', [$id]);
        } catch (PDOException $e) {                       // (PDOException es un RuntimeException: va primero)
            borrar_imagen_producto($imagenNueva);         // la BD falló: no dejar la foto huérfana
            $error = 'Error al guardar: ' . db_mensaje_error($e);   // CHECK / UNIQUE / FK
        } catch (RuntimeException $e) {
            $error = $e->getMessage();                    // errores de validación de la imagen
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/forms/producto.php';   // formulario reutilizable
require_once __DIR__ . '/../../includes/footer.php';
