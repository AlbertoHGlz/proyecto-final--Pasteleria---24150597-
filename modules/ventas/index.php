<?php
/**
 * modules/ventas/index.php
 * Listado de las últimas 50 ventas. Desde aquí el admin puede cancelar una venta
 * (el trigger trg_venta_cancelada_restaura_stock devuelve el stock).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirAuth();

$titulo = 'Ventas - Pasteles';

// LEFT JOIN: una venta de mostrador no tiene cliente.
$ventas = db_fetch_all(
    "SELECT v.*, COALESCE(c.nombre, 'Mostrador') AS cliente, e.nombre AS vendedor
     FROM ventas v
     LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
     INNER JOIN empleados e ON e.id_empleado = v.id_empleado
     ORDER BY v.fecha DESC
     LIMIT 50"
);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-pasteles-900">Ventas</h1>
    <?php if (in_array(rolActual(), ['admin', 'vendedor'], true)): ?>
        <a href="nueva.php" class="bg-pasteles-700 hover:bg-pasteles-800 text-white px-4 py-2 rounded-lg text-sm">+ Nueva venta</a>
    <?php endif; ?>
</div>

<div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100">
    <table class="min-w-full divide-y divide-pasteles-100">
        <thead class="bg-pasteles-100">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Ticket</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Fecha</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Cliente</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Vendedor</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Total</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-pasteles-700 uppercase">Estado</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-pasteles-50">
            <?php foreach ($ventas as $v): ?>
                <tr class="hover:bg-pasteles-50">
                    <td class="px-4 py-3 text-sm font-medium">#<?= (int)$v['id_venta'] ?></td>
                    <td class="px-4 py-3 text-sm"><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></td>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($v['cliente']) ?></td>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($v['vendedor']) ?></td>
                    <td class="px-4 py-3 text-sm text-right font-medium">$<?= number_format((float)$v['total'], 2) ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $v['estado'] === 'completada' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= htmlspecialchars($v['estado']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right text-sm">
                        <div class="flex justify-end items-center gap-3">
                            <a href="ver.php?id=<?= (int)$v['id_venta'] ?>" class="text-pasteles-700 hover:underline">Ver</a>
                            <?php if ($v['estado'] === 'completada' && rolActual() === 'admin'): ?>
                                <!-- Cancelar cambia datos: se hace con POST + token CSRF -->
                                <form method="POST" action="cancelar.php" class="inline"
                                      onsubmit="return confirm('¿Cancelar esta venta? Se restaurará el stock.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$v['id_venta'] ?>">
                                    <button type="submit" class="text-red-600 hover:underline">Cancelar</button>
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
