<?php
/**
 * includes/header.php
 * Interfaz base superior: <head>, barra de navegación (Tailwind) y mensajes flash.
 * Cada página define $titulo antes de incluir este archivo.
 */
require_once __DIR__ . '/auth.php';

$usuario = usuarioActual();
$titulo  = $titulo ?? 'Pasteles - Sistema de Gestión';

// ¿Existe el CSS compilado de Tailwind (npm run build:css)?
// Un styles.css compilado pesa varios KB; el archivo "placeholder" es muy pequeño.
$rutaCss      = __DIR__ . '/../assets/css/styles.css';
$cssCompilado = is_file($rutaCss) && filesize($rutaCss) > 4096;

/** Enlace del menú; se resalta si la página actual pertenece a esa sección. */
function enlace_nav(string $ruta, string $texto, string $segmento): void
{
    $activo = str_contains($_SERVER['SCRIPT_NAME'] ?? '', $segmento);
    $clases = $activo ? 'text-white font-semibold underline underline-offset-8' : 'hover:text-pasteles-200';
    echo '<a href="' . htmlspecialchars(url($ruta)) . '" class="text-sm ' . $clases . '">'
       . htmlspecialchars($texto) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?></title>

    <?php if (!$cssCompilado): ?>
        <!-- Aún no se ha compilado Tailwind: se usa el CDN como respaldo (requiere internet).
             Para compilar:  npm install  y luego  npm run build:css  (ver README). -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: { extend: { colors: { pasteles: {
                    50: '#fdf8f6', 100: '#f2e8e5', 200: '#eaddd7', 300: '#e0cec7', 400: '#d2bab0',
                    500: '#bfa094', 600: '#a18072', 700: '#977669', 800: '#846358', 900: '#43302b'
                } } } }
            }
        </script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(url('/assets/css/styles.css')) ?>">
</head>
<body class="bg-pasteles-50 min-h-screen flex flex-col">
    <nav class="bg-pasteles-800 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-6">
                    <a href="<?= htmlspecialchars(url('/index.php')) ?>" class="font-bold text-xl tracking-tight">🧁 Pasteles</a>
                    <?php if ($usuario): ?>
                        <?php
                        enlace_nav('/modules/productos/index.php',     'Productos',    '/modules/productos/');
                        enlace_nav('/modules/clientes/index.php',      'Clientes',     '/modules/clientes/');
                        enlace_nav('/modules/ventas/index.php',        'Ventas',       '/modules/ventas/');
                        enlace_nav('/modules/ingredientes/index.php',  'Ingredientes', '/modules/ingredientes/');
                        enlace_nav('/modules/reportes.php',            'Reportes',     '/modules/reportes.php');
                        ?>
                    <?php endif; ?>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if ($usuario): ?>
                        <span class="text-sm text-pasteles-200">
                            <?= htmlspecialchars($usuario['nombre']) ?>
                            <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-pasteles-600">
                                <?= htmlspecialchars($usuario['rol']) ?>
                            </span>
                        </span>
                        <a href="<?= htmlspecialchars(url('/modules/auth/logout.php')) ?>"
                           class="bg-pasteles-600 hover:bg-pasteles-700 px-3 py-1.5 rounded text-sm">Salir</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(url('/modules/auth/login.php')) ?>"
                           class="bg-pasteles-600 hover:bg-pasteles-700 px-3 py-1.5 rounded text-sm">Ingresar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php foreach (flash_obtener() as $f): ?>
        <div class="mb-4 p-3 rounded-lg border text-sm <?= $f['tipo'] === 'exito' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
            <?= htmlspecialchars($f['mensaje']) ?>
        </div>
    <?php endforeach; ?>
