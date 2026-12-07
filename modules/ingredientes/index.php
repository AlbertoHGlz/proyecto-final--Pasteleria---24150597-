<?php
/**
 * modules/ingredientes/index.php
 * Consulta del inventario de ingredientes (materias primas).
 * Las filas con stock <= mínimo se resaltan en rojo.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirAuth();

$titulo = 'Ingredientes - Pasteles';
$ings   = db_fetch_all('SELECT * FROM ingredientes ORDER BY nombre');

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-pasteles-900">Inventario de Ingredientes</h1>
    <p class="text-pasteles-600 text-sm mt-1">Control de materias primas</p>
</div>

<div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100">
    <table class="min-w-full divide-y divide-pasteles-100">
        <thead class="bg-pasteles-100">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Nombre</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Unidad</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Stock</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Mínimo</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Costo unit.</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-pasteles-700 uppercase">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-pasteles-50">
            <?php foreach ($ings as $i): ?>
                <tr class="hover:bg-pasteles-50 <?= $i['stock'] <= $i['stock_minimo'] ? 'bg-red-50' : '' ?>">
                    <td class="px-4 py-3 text-sm font-medium"><?= htmlspecialchars($i['nombre']) ?></td>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($i['unidad']) ?></td>
                    <td class="px-4 py-3 text-sm text-right <?= $i['stock'] <= $i['stock_minimo'] ? 'text-red-600 font-semibold' : '' ?>">
                        <?= number_format((float)$i['stock'], 3) ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-right"><?= number_format((float)$i['stock_minimo'], 3) ?></td>
                    <td class="px-4 py-3 text-sm text-right">$<?= number_format((float)$i['costo_unitario'], 4) ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $i['activo'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= $i['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
