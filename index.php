<?php
/**
 * index.php — Dashboard
 * Resumen rápido del negocio (consultas preparadas con el rol de la sesión).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
requerirAuth();

$titulo = 'Dashboard - Pasteles';

// Indicadores del panel
$stats = [
    'productos'  => db_fetch_one('SELECT COUNT(*) AS c FROM productos WHERE activo = 1')['c'] ?? 0,
    'clientes'   => db_fetch_one('SELECT COUNT(*) AS c FROM clientes WHERE activo = 1')['c'] ?? 0,
    'ventas_hoy' => db_fetch_one(
        "SELECT COUNT(*) AS c, COALESCE(SUM(total),0) AS monto
         FROM ventas WHERE estado = 'completada' AND DATE(fecha) = CURDATE()"
    ) ?? ['c' => 0, 'monto' => 0],
    'stock_bajo' => db_fetch_one('SELECT COUNT(*) AS c FROM productos WHERE activo = 1 AND stock <= stock_minimo')['c'] ?? 0,
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-pasteles-900">Bienvenido, <?= htmlspecialchars(usuarioActual()['nombre']) ?></h1>
    <p class="text-pasteles-600 mt-1">Panel de control de la pastelería</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <div class="bg-white rounded-xl shadow border border-pasteles-100 p-6">
        <p class="text-sm text-pasteles-500">Productos activos</p>
        <p class="text-3xl font-bold text-pasteles-800 mt-1"><?= (int)$stats['productos'] ?></p>
    </div>
    <div class="bg-white rounded-xl shadow border border-pasteles-100 p-6">
        <p class="text-sm text-pasteles-500">Clientes</p>
        <p class="text-3xl font-bold text-pasteles-800 mt-1"><?= (int)$stats['clientes'] ?></p>
    </div>
    <div class="bg-white rounded-xl shadow border border-pasteles-100 p-6">
        <p class="text-sm text-pasteles-500">Ventas hoy</p>
        <p class="text-3xl font-bold text-pasteles-800 mt-1"><?= (int)$stats['ventas_hoy']['c'] ?></p>
        <p class="text-sm text-green-600">$<?= number_format((float)$stats['ventas_hoy']['monto'], 2) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow border border-pasteles-100 p-6">
        <p class="text-sm text-pasteles-500">Alertas de stock</p>
        <p class="text-3xl font-bold <?= $stats['stock_bajo'] > 0 ? 'text-red-600' : 'text-pasteles-800' ?> mt-1">
            <?= (int)$stats['stock_bajo'] ?>
        </p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <?php if (in_array(rolActual(), ['admin', 'vendedor'], true)): ?>
    <a href="<?= htmlspecialchars(url('/modules/ventas/nueva.php')) ?>"
       class="block bg-pasteles-700 hover:bg-pasteles-800 text-white rounded-xl p-6 shadow transition">
        <h2 class="text-xl font-semibold">+ Nueva venta</h2>
        <p class="text-pasteles-200 text-sm mt-1">Registrar venta de mostrador o a cliente</p>
    </a>
    <?php endif; ?>
    <a href="<?= htmlspecialchars(url('/modules/reportes.php')) ?>"
       class="block bg-white hover:bg-pasteles-50 border border-pasteles-200 rounded-xl p-6 shadow transition">
        <h2 class="text-xl font-semibold text-pasteles-800">Reportes</h2>
        <p class="text-pasteles-500 text-sm mt-1">Ventas, productos top, stock bajo, inventario y ventas por cliente</p>
    </a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
