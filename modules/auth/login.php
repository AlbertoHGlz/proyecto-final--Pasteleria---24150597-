<?php
/**
 * modules/auth/login.php
 * Pantalla de inicio de sesión.
 * Valida CSRF, delega la verificación de credenciales en login() (includes/auth.php)
 * y redirige al dashboard si todo es correcto.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/forms/campos.php';

// Si ya hay sesión, no tiene sentido ver el login.
if (estaAutenticado()) {
    redirigir('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();

    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = 'Usuario y contraseña son obligatorios.';
    } else {
        try {
            if (login($usuario, $password)) {
                redirigir('/index.php');
            }
            // Mensaje genérico: no revela si falló el usuario o la contraseña.
            $error = 'Credenciales incorrectas o usuario inactivo.';
        } catch (PDOException $e) {
            // Normalmente: no se ejecutaron los scripts SQL o MySQL está apagado.
            $error = 'No se pudo conectar a la base de datos. Verifica que MySQL esté encendido '
                   . 'y que hayas ejecutado los scripts de /sql (ver README). Detalle: ' . $e->getMessage();
        }
    }
}

$titulo = 'Iniciar sesión - Pasteles';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-md mx-auto mt-12">
    <div class="bg-white shadow-xl rounded-2xl p-8 border border-pasteles-200">
        <h1 class="text-2xl font-bold text-pasteles-900 mb-2 text-center">🧁 Pasteles</h1>
        <p class="text-center text-pasteles-600 mb-6 text-sm">Sistema de Gestión</p>

        <?php form_alertas($error); ?>

        <form method="POST" class="space-y-5">
            <?= csrf_field() ?>
            <?php
            campo_input('usuario', 'Usuario', $_POST['usuario'] ?? '', 'text', false, 'required autofocus');
            campo_input('password', 'Contraseña', '', 'password', false, 'required');
            ?>
            <button type="submit"
                    class="w-full bg-pasteles-700 hover:bg-pasteles-800 text-white font-semibold py-2.5 rounded-lg transition">
                Entrar
            </button>
        </form>

        <div class="mt-6 text-xs text-pasteles-500 text-center space-y-1">
            <p><strong>Demo:</strong> admin / password</p>
            <p>laura / password &nbsp;|&nbsp; auditor / password</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
