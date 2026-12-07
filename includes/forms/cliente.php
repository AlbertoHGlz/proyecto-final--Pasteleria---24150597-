<?php
/**
 * includes/forms/cliente.php
 * Formulario reutilizable de clientes (alta y edición).
 * Variables esperadas: $cliente (array|null), $error, $exito (strings).
 */
require_once __DIR__ . '/campos.php';
?>
<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold text-pasteles-900 mb-6"><?= htmlspecialchars($titulo) ?></h1>
    <?php form_alertas($error, $exito); ?>

    <form method="POST" class="bg-white shadow rounded-xl p-6 border border-pasteles-100 space-y-4">
        <?= csrf_field() ?>
        <?php
        campo_input('nombre',    'Nombre',    $cliente['nombre'] ?? ($_POST['nombre'] ?? ''), 'text', true);
        campo_input('telefono',  'Teléfono',  $cliente['telefono'] ?? ($_POST['telefono'] ?? ''));
        campo_input('email',     'Email',     $cliente['email'] ?? ($_POST['email'] ?? ''), 'email');
        campo_input('direccion', 'Dirección', $cliente['direccion'] ?? ($_POST['direccion'] ?? ''));
        campo_checkbox('activo', 'Cliente activo', !isset($cliente) || (bool)$cliente['activo']);
        form_botones(url('/modules/clientes/index.php'));
        ?>
    </form>
</div>
