<?php
/**
 * includes/forms/producto.php
 * Formulario reutilizable de productos (alta y edición).
 * Incluye la subida de la foto (enctype multipart/form-data).
 * Variables esperadas: $producto (array|null), $categorias (array),
 *                      $error, $exito (strings).
 */
require_once __DIR__ . '/campos.php';
require_once __DIR__ . '/../imagenes.php';

// [id_categoria => nombre] para el <select>
$opcionesCategoria = array_column($categorias, 'nombre', 'id_categoria');
?>
<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-pasteles-900 mb-6"><?= htmlspecialchars($titulo) ?></h1>
    <?php form_alertas($error, $exito); ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white shadow rounded-xl p-6 border border-pasteles-100 space-y-5">
        <?= csrf_field() ?>
        <?php
        campo_input('nombre', 'Nombre', $producto['nombre'] ?? ($_POST['nombre'] ?? ''), 'text', true);
        campo_select('id_categoria', 'Categoría', $opcionesCategoria, $producto['id_categoria'] ?? ($_POST['id_categoria'] ?? ''), true);
        ?>
        <div class="grid grid-cols-2 gap-4">
            <?php
            campo_input('precio', 'Precio', $producto['precio'] ?? ($_POST['precio'] ?? ''), 'number', true, 'step="0.01" min="0"');
            campo_input('stock',  'Stock',  $producto['stock'] ?? ($_POST['stock'] ?? '0'), 'number', false, 'min="0"');
            ?>
        </div>
        <?php
        campo_input('stock_minimo', 'Stock mínimo (alerta)', $producto['stock_minimo'] ?? ($_POST['stock_minimo'] ?? '5'), 'number', false, 'min="0"');
        campo_textarea('descripcion', 'Descripción', $producto['descripcion'] ?? ($_POST['descripcion'] ?? ''));
        ?>

        <!-- Foto del producto: vista previa + selector de archivo -->
        <div class="flex items-start gap-4">
            <img src="<?= htmlspecialchars(imagen_producto($producto['imagen'] ?? null)) ?>" alt="Foto del producto"
                 class="w-32 h-32 object-cover rounded-xl border border-pasteles-200">
            <div class="flex-1 space-y-3">
                <?php
                campo_archivo('imagen', 'Foto del producto', 'image/jpeg,image/png,image/webp', 'JPG, PNG o WebP. Máximo 2 MB.');
                if (!empty($producto['imagen'])) {
                    campo_checkbox('quitar_imagen', 'Quitar la foto actual', false);
                }
                ?>
            </div>
        </div>

        <?php
        campo_checkbox('activo', 'Producto activo', !isset($producto) || (bool)$producto['activo']);
        form_botones(url('/modules/productos/index.php'));
        ?>
    </form>
</div>
