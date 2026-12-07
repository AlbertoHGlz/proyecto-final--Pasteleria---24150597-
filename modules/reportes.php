<?php
/**
 * modules/reportes.php
 * DASHBOARD DE REPORTES: cada reporte ejecuta un procedimiento almacenado con CALL
 * (definidos en sql/05_procedures.sql) a través de db_call_multi() de includes/db.php.
 *
 *  r=ventas     -> sp_reporte_ventas_periodo(IN inicio, IN fin, OUT total, OUT tickets)
 *  r=top        -> sp_productos_mas_vendidos(IN limite)
 *  r=stock      -> sp_alertas_stock_bajo()
 *  r=inventario -> sp_valor_inventario(OUT valor_productos, OUT valor_ingredientes)
 *  r=cliente    -> sp_ventas_por_cliente(IN id_cliente)   (usa un CURSOR)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requerirAuth();

$titulo = 'Reportes - Pasteles';

$reporte   = $_GET['r'] ?? '';
$mensaje   = '';          // título del reporte mostrado
$error     = '';
$tarjetas  = [];          // [etiqueta => valor]  (parámetros OUT o resumen)
$tablas    = [];          // result sets a pintar como tabla
$clientes  = db_fetch_all('SELECT id_cliente, nombre FROM clientes ORDER BY nombre');

// Valores de los filtros (con valores por defecto)
$inicio     = $_GET['inicio'] ?? date('Y-m-01');
$fin        = $_GET['fin'] ?? date('Y-m-d');
$limite     = max(1, min(50, (int)($_GET['limite'] ?? 10)));
$id_cliente = (int)($_GET['cliente'] ?? 0);

$fechaValida = fn(string $f): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $f);

try {
    if ($reporte === 'ventas') {
        if (!$fechaValida($inicio) || !$fechaValida($fin)) {
            throw new InvalidArgumentException('Las fechas no tienen un formato válido.');
        }
        // 2 parámetros IN + 2 parámetros OUT (@total, @tickets)
        $r = db_call_multi('sp_reporte_ventas_periodo', [$inicio, $fin], ['total', 'tickets']);
        $tablas   = [$r['sets'][0] ?? []];
        $tarjetas = [
            'Total vendido'     => '$' . number_format((float)($r['out']['total'] ?? 0), 2),
            'Tickets (ventas)'  => (string)(int)($r['out']['tickets'] ?? 0),
        ];
        $mensaje = "Ventas del {$inicio} al {$fin}";

    } elseif ($reporte === 'top') {
        $r = db_call_multi('sp_productos_mas_vendidos', [$limite]);
        $tablas  = [$r['sets'][0] ?? []];
        $mensaje = "Top {$limite} productos más vendidos";

    } elseif ($reporte === 'stock') {
        $r = db_call_multi('sp_alertas_stock_bajo');
        $tablas  = [$r['sets'][0] ?? []];
        $mensaje = 'Alertas de stock bajo (productos e ingredientes)';

    } elseif ($reporte === 'inventario') {
        // 2 parámetros OUT
        $r = db_call_multi('sp_valor_inventario', [], ['valor_productos', 'valor_ingredientes']);
        $tablas   = [$r['sets'][0] ?? []];
        $tarjetas = [
            'Valor productos terminados' => '$' . number_format((float)($r['out']['valor_productos'] ?? 0), 2),
            'Valor ingredientes'         => '$' . number_format((float)($r['out']['valor_ingredientes'] ?? 0), 2),
        ];
        $mensaje = 'Valor actual del inventario';

    } elseif ($reporte === 'cliente') {
        if ($id_cliente > 0) {
            // El procedimiento devuelve 2 result sets: resumen (cursor) y detalle por venta
            $r = db_call_multi('sp_ventas_por_cliente', [$id_cliente]);
            $resumen = $r['sets'][0][0] ?? null;
            if ($resumen) {
                $tarjetas = [
                    'Cliente'          => (string)$resumen['cliente'],
                    'Número de compras' => (string)$resumen['numero_compras'],
                    'Total gastado'    => '$' . number_format((float)$resumen['total_gastado'], 2),
                ];
            }
            $tablas  = [$r['sets'][1] ?? []];
            $mensaje = 'Ventas por cliente';
        } else {
            $mensaje = 'Ventas por cliente';
        }
    }
} catch (Throwable $e) {
    // Aquí llegan también los SIGNAL de los procedimientos (fechas inválidas, cliente inexistente...)
    $error = ($e instanceof PDOException) ? db_mensaje_error($e) : $e->getMessage();
}

/** Pinta un result set como tabla HTML. */
function tabla_resultados(array $filas): void
{
    if (empty($filas)) {
        echo '<p class="text-pasteles-500 mb-6">No hay datos para este reporte.</p>';
        return;
    }
    echo '<div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100 mb-6">';
    echo '<div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-pasteles-100"><tr>';
    foreach (array_keys($filas[0]) as $col) {
        echo '<th class="px-4 py-2 text-left text-xs font-semibold text-pasteles-700 uppercase">'
           . htmlspecialchars(str_replace('_', ' ', $col)) . '</th>';
    }
    echo '</tr></thead><tbody class="divide-y divide-pasteles-50">';
    foreach ($filas as $fila) {
        echo '<tr class="hover:bg-pasteles-50">';
        foreach ($fila as $valor) {
            echo '<td class="px-4 py-2">' . htmlspecialchars((string)$valor) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
}

/** Clases de cada tarjeta del menú (resalta la activa). */
function clase_tarjeta(bool $activa): string
{
    return 'block bg-white border rounded-xl p-4 shadow hover:bg-pasteles-50 transition '
         . ($activa ? 'border-pasteles-700 ring-2 ring-pasteles-300' : 'border-pasteles-200');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-pasteles-900">Reportes</h1>
    <p class="text-pasteles-600 text-sm mt-1">Cada reporte ejecuta un procedimiento almacenado (CALL)</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <a href="?r=ventas" class="<?= clase_tarjeta($reporte === 'ventas') ?>">
        <h3 class="font-semibold text-pasteles-800">Ventas por periodo</h3>
        <p class="text-xs text-pasteles-500 mt-1">sp_reporte_ventas_periodo</p>
    </a>
    <a href="?r=top" class="<?= clase_tarjeta($reporte === 'top') ?>">
        <h3 class="font-semibold text-pasteles-800">Productos top</h3>
        <p class="text-xs text-pasteles-500 mt-1">sp_productos_mas_vendidos</p>
    </a>
    <a href="?r=stock" class="<?= clase_tarjeta($reporte === 'stock') ?>">
        <h3 class="font-semibold text-pasteles-800">Stock bajo</h3>
        <p class="text-xs text-pasteles-500 mt-1">sp_alertas_stock_bajo</p>
    </a>
    <a href="?r=inventario" class="<?= clase_tarjeta($reporte === 'inventario') ?>">
        <h3 class="font-semibold text-pasteles-800">Valor inventario</h3>
        <p class="text-xs text-pasteles-500 mt-1">sp_valor_inventario</p>
    </a>
    <a href="?r=cliente" class="<?= clase_tarjeta($reporte === 'cliente') ?>">
        <h3 class="font-semibold text-pasteles-800">Ventas por cliente</h3>
        <p class="text-xs text-pasteles-500 mt-1">sp_ventas_por_cliente (cursor)</p>
    </a>
</div>

<?php /* ---------- Filtros de cada reporte ---------- */ ?>
<?php if ($reporte === 'ventas'): ?>
    <form method="GET" class="mb-4 flex gap-3 items-end">
        <input type="hidden" name="r" value="ventas">
        <div>
            <label class="text-xs text-pasteles-600">Desde</label>
            <input type="date" name="inicio" value="<?= htmlspecialchars($inicio) ?>"
                   class="block px-3 py-1.5 border border-pasteles-300 rounded-lg text-sm">
        </div>
        <div>
            <label class="text-xs text-pasteles-600">Hasta</label>
            <input type="date" name="fin" value="<?= htmlspecialchars($fin) ?>"
                   class="block px-3 py-1.5 border border-pasteles-300 rounded-lg text-sm">
        </div>
        <button type="submit" class="bg-pasteles-700 text-white px-4 py-1.5 rounded-lg text-sm">Filtrar</button>
    </form>
<?php elseif ($reporte === 'top'): ?>
    <form method="GET" class="mb-4 flex gap-3 items-end">
        <input type="hidden" name="r" value="top">
        <div>
            <label class="text-xs text-pasteles-600">Cantidad de productos</label>
            <input type="number" name="limite" min="1" max="50" value="<?= (int)$limite ?>"
                   class="block px-3 py-1.5 border border-pasteles-300 rounded-lg text-sm w-28">
        </div>
        <button type="submit" class="bg-pasteles-700 text-white px-4 py-1.5 rounded-lg text-sm">Aplicar</button>
    </form>
<?php elseif ($reporte === 'cliente'): ?>
    <form method="GET" class="mb-4 flex gap-3 items-end">
        <input type="hidden" name="r" value="cliente">
        <div>
            <label class="text-xs text-pasteles-600">Cliente</label>
            <select name="cliente" required class="block px-3 py-1.5 border border-pasteles-300 rounded-lg text-sm">
                <option value="">Seleccione...</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id_cliente'] ?>" <?= $id_cliente === (int)$c['id_cliente'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-pasteles-700 text-white px-4 py-1.5 rounded-lg text-sm">Consultar</button>
    </form>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg border border-red-200 text-sm"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($mensaje && !$error): ?>
    <h2 class="text-lg font-semibold text-pasteles-800 mb-3"><?= htmlspecialchars($mensaje) ?></h2>
<?php endif; ?>

<?php if ($tarjetas && !$error): ?>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <?php foreach ($tarjetas as $etiqueta => $valor): ?>
            <div class="bg-white rounded-xl shadow border border-pasteles-100 p-4">
                <p class="text-xs text-pasteles-500"><?= htmlspecialchars($etiqueta) ?></p>
                <p class="text-xl font-bold text-pasteles-800 mt-1"><?= htmlspecialchars($valor) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!$error && $reporte !== '' && !($reporte === 'cliente' && $id_cliente === 0)): ?>
    <?php foreach ($tablas as $filas) { tabla_resultados($filas); } ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
