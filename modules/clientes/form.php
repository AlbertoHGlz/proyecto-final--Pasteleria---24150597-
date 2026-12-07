<?php
/**
 * modules/clientes/form.php
 * Alta y edición de clientes (CREATE / UPDATE del CRUD).
 * El HTML del formulario vive en includes/forms/cliente.php.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirRol(['admin', 'vendedor']);

$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cliente = $id ? db_fetch_one('SELECT * FROM clientes WHERE id_cliente = ?', [$id]) : null;

if ($id && !$cliente) {            // id inexistente
    flash('error', 'El cliente no existe.');
    redirigir('/modules/clientes/index.php');
}

$titulo = $id ? 'Editar cliente' : 'Nuevo cliente';
$error  = $exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();

    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $activo    = isset($_POST['activo']) ? 1 : 0;

    if ($nombre === '') {
        $error = 'El nombre es obligatorio.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } else {
        try {
            if ($id) {
                db_execute(
                    'UPDATE clientes SET nombre=?, telefono=?, email=?, direccion=?, activo=? WHERE id_cliente=?',
                    [$nombre, $telefono ?: null, $email ?: null, $direccion ?: null, $activo, $id]
                );
                $exito = 'Cliente actualizado.';
            } else {
                db_execute(
                    'INSERT INTO clientes (nombre, telefono, email, direccion, activo) VALUES (?,?,?,?,?)',
                    [$nombre, $telefono ?: null, $email ?: null, $direccion ?: null, $activo]
                );
                $exito = 'Cliente creado.';
                $id = (int)db_last_id();
            }
            $cliente = db_fetch_one('SELECT * FROM clientes WHERE id_cliente = ?', [$id]);
        } catch (PDOException $e) {
            $error = db_mensaje_error($e);   // p. ej. email duplicado (UNIQUE)
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/forms/cliente.php';   // formulario reutilizable
require_once __DIR__ . '/../../includes/footer.php';
