<?php
/**
 * modules/ventas/ver.php
 * Detalle (ticket) de una venta: cabecera + líneas de detalle.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirAuth();

$id = (int)($_GET['id'] ?? 0);

// Cabecera de la venta
$venta = db_fetch_one(
    "SELECT v.*, COALESCE(c.nombre, 'Mostrador') AS cliente, e.nombre AS vendedor
     FROM ventas v
     LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
     INNER JOIN empleados e ON e.id_empleado = v.id_empleado
     WHERE v.id_venta = ?",
    [$id]
);

if (!$venta) {
    flash('error', 'La venta no existe.');
    redirigir('/modules/ventas/index.php');
}

// Líneas del ticket
$detalles = db_fetch_all(
    'SELECT d.*, p.nombre AS producto
     FROM detalle_ventas d
     INNER JOIN productos p ON p.id_producto = d.id_producto
     WHERE d.id_venta = ?',
    [$id]
);

$titulo = "Venta #{$id}";
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h1 class="text-2xl font-bold text-pasteles-900">Ticket #<?= (int)$venta['id_venta'] ?></h1>
            <p class="text-pasteles-600 text-sm mt-1"><?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></p>
        </div>
        <span class="px-3 py-1 rounded-full text-sm <?= $venta['estado'] === 'completada' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
            <?= htmlspecialchars($venta['estado']) ?>
        </span>
    </div>

    <div class="bg-white shadow rounded-xl border border-pasteles-100 p-6 mb-6">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-pasteles-500">Cliente</p>
                <p class="font-medium"><?= htmlspecialchars($venta['cliente']) ?></p>
            </div>
            <div>
                <p class="text-pasteles-500">Vendedor</p>
                <p class="font-medium"><?= htmlspecialchars($venta['vendedor']) ?></p>
            </div>
            <?php if ($venta['observaciones']): ?>
                <div class="col-span-2">
                    <p class="text-pasteles-500">Observaciones</p>
                    <p><?= htmlspecialchars($venta['observaciones']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100">
        <table class="min-w-full">
            <thead class="bg-pasteles-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700">Producto</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700">Cant.</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700">P. Unit.</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-pasteles-50">
                <?php foreach ($detalles as $d): ?>
                    <tr>
                        <td class="px-4 py-3 text-sm"><?= htmlspecialchars($d['producto']) ?></td>
                        <td class="px-4 py-3 text-sm text-right"><?= (int)$d['cantidad'] ?></td>
                        <td class="px-4 py-3 text-sm text-right">$<?= number_format((float)$d['precio_unitario'], 2) ?></td>
                        <td class="px-4 py-3 text-sm text-right">$<?= number_format((float)$d['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-pasteles-50 font-bold">
                    <td colspan="3" class="px-4 py-3 text-right">Total</td>
                    <td class="px-4 py-3 text-right text-lg">$<?= number_format((float)$venta['total'], 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="mt-6">
        <a href="index.php" class="text-pasteles-700 hover:underline text-sm">← Volver al listado</a>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
