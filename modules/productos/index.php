<?php
/**
 * modules/productos/index.php
 * Listado del catálogo de productos (todos los roles pueden consultar).
 * Alta/edición: admin y vendedor. Eliminación: solo admin.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/imagenes.php';
requerirAuth();

$titulo        = 'Productos - Pasteles';
$puedeEditar   = in_array(rolActual(), ['admin', 'vendedor'], true);
$puedeEliminar = rolActual() === 'admin';

// JOIN con categorías para mostrar el nombre de la categoría
$productos = db_fetch_all(
    'SELECT p.*, c.nombre AS categoria
     FROM productos p
     INNER JOIN categorias c ON c.id_categoria = p.id_categoria
     ORDER BY p.nombre'
);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-pasteles-900">Productos</h1>
    <?php if ($puedeEditar): ?>
        <a href="form.php" class="bg-pasteles-700 hover:bg-pasteles-800 text-white px-4 py-2 rounded-lg text-sm">
            + Nuevo producto
        </a>
    <?php endif; ?>
</div>

<div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100">
    <table class="min-w-full divide-y divide-pasteles-100">
        <thead class="bg-pasteles-100">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Foto</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Nombre</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Categoría</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Precio</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Stock</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-pasteles-700 uppercase">Estado</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-pasteles-50">
            <?php foreach ($productos as $p): ?>
                <tr class="hover:bg-pasteles-50">
                    <td class="px-4 py-3">
                        <img src="<?= htmlspecialchars(imagen_producto($p['imagen'])) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>"
                             loading="lazy" class="w-12 h-12 object-cover rounded-lg border border-pasteles-100">
                    </td>
                    <td class="px-4 py-3 text-sm"><?= (int)$p['id_producto'] ?></td>
                    <td class="px-4 py-3 text-sm font-medium"><?= htmlspecialchars($p['nombre']) ?></td>
                    <td class="px-4 py-3 text-sm text-pasteles-600"><?= htmlspecialchars($p['categoria']) ?></td>
                    <td class="px-4 py-3 text-sm text-right">$<?= number_format((float)$p['precio'], 2) ?></td>
                    <!-- Stock en rojo cuando está por debajo del mínimo -->
                    <td class="px-4 py-3 text-sm text-right <?= $p['stock'] <= $p['stock_minimo'] ? 'text-red-600 font-semibold' : '' ?>">
                        <?= (int)$p['stock'] ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $p['activo'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= $p['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right text-sm">
                        <div class="flex justify-end items-center gap-3">
                            <?php if ($puedeEditar): ?>
                                <a href="form.php?id=<?= (int)$p['id_producto'] ?>" class="text-pasteles-700 hover:underline">Editar</a>
                            <?php endif; ?>
                            <?php if ($puedeEliminar): ?>
                                <form method="POST" action="eliminar.php" class="inline"
                                      onsubmit="return confirm('¿Eliminar este producto? Si ya se vendió solo se desactivará.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$p['id_producto'] ?>">
                                    <button type="submit" class="text-red-600 hover:underline">Eliminar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
