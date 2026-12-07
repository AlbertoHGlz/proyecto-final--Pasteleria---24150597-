<?php
/**
 * modules/ventas/nueva.php
 * MÓDULO TRANSACCIONAL: registra una venta con varias líneas.
 *
 * Flujo:
 *   1. BEGIN  (transacción PDO)
 *   2. INSERT en `ventas` (cabecera, total = 0)
 *   3. Por cada línea: valida stock (SELECT ... FOR UPDATE) e INSERT en `detalle_ventas`
 *   4. Los TRIGGERS de MySQL descuentan el stock y recalculan el total
 *      (trg_detalle_venta_descuento_stock, trg_detalle_actualiza_total)
 *   5. COMMIT; si algo falla (incluido un SIGNAL de un trigger) -> ROLLBACK
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirRol(['admin', 'vendedor']);

$titulo    = 'Nueva venta - Pasteles';
$clientes  = db_fetch_all('SELECT id_cliente, nombre FROM clientes WHERE activo = 1 ORDER BY nombre');
$productos = db_fetch_all('SELECT id_producto, nombre, precio, stock FROM productos WHERE activo = 1 AND stock > 0 ORDER BY nombre');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();

    $id_cliente    = !empty($_POST['id_cliente']) ? (int)$_POST['id_cliente'] : null;
    $observaciones = trim($_POST['observaciones'] ?? '');
    $items         = $_POST['items'] ?? [];

    if (!is_array($items) || empty($items)) {
        $error = 'Debes agregar al menos un producto.';
    } else {
        try {
            $pdo = db();   // misma conexión durante toda la petición (ver includes/auth.php)
            $pdo->beginTransaction();

            // 2. Cabecera de la venta
            $stmt = $pdo->prepare(
                "INSERT INTO ventas (id_cliente, id_empleado, observaciones, total, estado)
                 VALUES (?, ?, ?, 0, 'completada')"
            );
            $stmt->execute([$id_cliente, usuarioActual()['id_empleado'], $observaciones ?: null]);
            $id_venta = (int)$pdo->lastInsertId();

            $stmtDet = $pdo->prepare(
                'INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $lineas = 0;
            foreach ($items as $item) {
                $id_prod = (int)($item['id_producto'] ?? 0);
                $cant    = (int)($item['cantidad'] ?? 0);
                if ($id_prod <= 0 || $cant <= 0) {
                    continue;
                }

                // 3. Bloquea la fila del producto y toma el precio vigente desde la BD
                //    (nunca se confía en el precio que llega del navegador).
                $prod = db_fetch_one('SELECT precio, stock FROM productos WHERE id_producto = ? FOR UPDATE', [$id_prod]);
                if (!$prod || $prod['stock'] < $cant) {
                    throw new Exception("Stock insuficiente para el producto ID {$id_prod}");
                }

                $precio   = (float)$prod['precio'];
                $subtotal = $precio * $cant;
                $stmtDet->execute([$id_venta, $id_prod, $cant, $precio, $subtotal]);
                $lineas++;
            }

            if ($lineas === 0) {
                throw new Exception('Debes agregar al menos un producto con cantidad válida.');
            }

            $pdo->commit();
            flash('exito', "Venta #{$id_venta} registrada correctamente.");
            redirigir('/modules/ventas/ver.php?id=' . $id_venta);
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();   // deshace cabecera, detalles y efectos de los triggers
            }
            $error = ($e instanceof PDOException) ? db_mensaje_error($e) : $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold text-pasteles-900 mb-6">Nueva venta</h1>

    <?php if ($error): ?>
        <div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg border border-red-200 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="formVenta" class="bg-white shadow rounded-xl p-6 border border-pasteles-100 space-y-6">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-pasteles-800 mb-1">Cliente</label>
            <select name="id_cliente" class="w-full px-4 py-2 border border-pasteles-300 rounded-lg outline-none focus:ring-2 focus:ring-pasteles-500">
                <option value="">— Mostrador / Público general —</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int)$c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <div class="flex justify-between items-center mb-2">
                <label class="block text-sm font-medium text-pasteles-800">Productos</label>
                <button type="button" onclick="agregarItem()" class="text-sm text-pasteles-700 hover:underline">+ Agregar línea</button>
            </div>
            <div id="items" class="space-y-3">
                <!-- líneas dinámicas (JavaScript) -->
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-pasteles-800 mb-1">Observaciones</label>
            <input type="text" name="observaciones" class="w-full px-4 py-2 border border-pasteles-300 rounded-lg outline-none focus:ring-2 focus:ring-pasteles-500">
        </div>

        <div class="flex gap-3">
            <button type="submit" class="bg-pasteles-700 hover:bg-pasteles-800 text-white px-6 py-2 rounded-lg font-medium">
                Registrar venta
            </button>
            <a href="index.php" class="px-6 py-2 border border-pasteles-300 rounded-lg">Cancelar</a>
        </div>
    </form>
</div>

<script>
// Catálogo que PHP entrega al navegador (solo para mostrar opciones;
// el precio real se vuelve a leer de la base de datos al guardar).
const productos = <?= json_encode(array_map(function ($p) {
    return ['id' => (int)$p['id_producto'], 'nombre' => $p['nombre'], 'precio' => (float)$p['precio'], 'stock' => (int)$p['stock']];
}, $productos), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

let contador = 0;

// Escapa texto antes de ponerlo en innerHTML (evita XSS con nombres de producto)
function esc(texto) {
    const d = document.createElement('div');
    d.textContent = texto;
    return d.innerHTML;
}

function agregarItem() {
    const div = document.createElement('div');
    div.className = 'flex gap-3 items-end';
    div.innerHTML = `
        <div class="flex-1">
            <select name="items[${contador}][id_producto]" required class="w-full px-3 py-2 border border-pasteles-300 rounded-lg text-sm">
                <option value="">Seleccione producto...</option>
                ${productos.map(p => `<option value="${p.id}">${esc(p.nombre)} — $${p.precio.toFixed(2)} (stock: ${p.stock})</option>`).join('')}
            </select>
        </div>
        <div class="w-24">
            <input type="number" name="items[${contador}][cantidad]" min="1" value="1" required
                   class="w-full px-3 py-2 border border-pasteles-300 rounded-lg text-sm">
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-red-600 text-sm px-2">Quitar</button>
    `;
    document.getElementById('items').appendChild(div);
    contador++;
}

// Una línea inicial al cargar la página
agregarItem();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
