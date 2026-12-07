<?php
/**
 * modules/clientes/index.php
 * Listado de clientes (todos los roles pueden consultar).
 * Alta/edición: admin y vendedor. Eliminación: solo admin.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requerirAuth();

$titulo   = 'Clientes - Pasteles';
$puedeEditar   = in_array(rolActual(), ['admin', 'vendedor'], true);
$puedeEliminar = rolActual() === 'admin';

$clientes = db_fetch_all('SELECT * FROM clientes ORDER BY nombre');

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-pasteles-900">Clientes</h1>
    <?php if ($puedeEditar): ?>
        <a href="form.php" class="bg-pasteles-700 hover:bg-pasteles-800 text-white px-4 py-2 rounded-lg text-sm">+ Nuevo cliente</a>
    <?php endif; ?>
</div>

<div class="bg-white shadow rounded-xl overflow-hidden border border-pasteles-100">
    <table class="min-w-full divide-y divide-pasteles-100">
        <thead class="bg-pasteles-100">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Nombre</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Teléfono</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-pasteles-700 uppercase">Email</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-pasteles-700 uppercase">Estado</th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-pasteles-700 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-pasteles-50">
            <?php foreach ($clientes as $c): ?>
                <tr class="hover:bg-pasteles-50">
                    <td class="px-4 py-3 text-sm"><?= (int)$c['id_cliente'] ?></td>
                    <td class="px-4 py-3 text-sm font-medium"><?= htmlspecialchars($c['nombre']) ?></td>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($c['telefono'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($c['email'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $c['activo'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= $c['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right text-sm">
                        <div class="flex justify-end items-center gap-3">
                            <?php if ($puedeEditar): ?>
                                <a href="form.php?id=<?= (int)$c['id_cliente'] ?>" class="text-pasteles-700 hover:underline">Editar</a>
                            <?php endif; ?>
                            <?php if ($puedeEliminar): ?>
                                <!-- Eliminar usa POST + token CSRF (nunca un enlace GET) -->
                                <form method="POST" action="eliminar.php" class="inline"
                                      onsubmit="return confirm('¿Eliminar este cliente? Si tiene ventas solo se desactivará.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$c['id_cliente'] ?>">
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
