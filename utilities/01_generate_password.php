<?php
/**
 * utilities/01_generate_password.php
 * Genera un hash seguro (bcrypt) para la columna `password_hash` de la tabla empleados.
 * Copia el hash resultante en el INSERT/UPDATE de empleados (sql/02_seed.sql).
 * IMPORTANTE: es una herramienta de desarrollo; no la publiques en un servidor real.
 * Uso desde CLI: php 01_generate_password.php mi_password
 * O abrir en navegador y usar el formulario.
 */

if (PHP_SAPI === 'cli') {
    $pass = $argv[1] ?? null;
    if (!$pass) {
        echo "Uso: php 01_generate_password.php <contraseña>\n";
        exit(1);
    }
    echo password_hash($pass, PASSWORD_DEFAULT) . PHP_EOL;
    exit;
}

// Interfaz web simple
$hash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    if ($pass !== '') {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generar password hash</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-xl shadow max-w-md w-full">
        <h1 class="text-xl font-bold mb-4">Generar hash de contraseña</h1>
        <form method="POST" class="space-y-4">
            <input type="text" name="password" placeholder="Contraseña en claro"
                   class="w-full border rounded-lg px-4 py-2" required>
            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg">Generar</button>
        </form>
        <?php if ($hash): ?>
            <div class="mt-4 p-3 bg-gray-50 rounded text-sm break-all font-mono"><?= htmlspecialchars($hash) ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
