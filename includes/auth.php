<?php
/**
 * includes/auth.php
 * ---------------------------------------------------------------
 * Control de sesiones, roles y seguridad básica de la aplicación.
 *
 *  - Sesión PHP con cookie HttpOnly / SameSite.
 *  - login(): valida al empleado con password_verify() y guarda su rol.
 *  - requerirAuth() / requerirRol(): protegen cada página.
 *  - db(): devuelve la conexión PDO que corresponde al ROL de la sesión
 *          (mapeo rol de la aplicación -> usuario MySQL, ver conectarSegunRol()).
 *  - Protección CSRF para formularios POST.
 *  - BASE_URL / url(): rutas que funcionan tanto en un virtual host
 *    (proyecto.test) como en una subcarpeta (localhost/proyecto).
 *  - Mensajes "flash" (se muestran una sola vez tras una redirección).
 */

require_once __DIR__ . '/../config/database.php';

// ---------------------------------------------------------------
// Sesión segura
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // la cookie muere al cerrar el navegador
        'path'     => '/',
        'httponly' => true,       // JavaScript no puede leer la cookie
        'samesite' => 'Lax',      // mitiga CSRF desde otros sitios
    ]);
    ini_set('session.use_strict_mode', '1'); // rechaza IDs de sesión inventados
    session_start();
}

// ---------------------------------------------------------------
// Rutas: BASE_URL
// ---------------------------------------------------------------
// Calcula la ruta del proyecto respecto al DocumentRoot de Apache.
//   Virtual host de Laragon (proyecto.test)  -> BASE_URL = ''
//   http://localhost/proyecto-final-pasteles -> BASE_URL = '/proyecto-final-pasteles'
if (!defined('BASE_URL')) {
    $raiz = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = ($doc !== '' && stripos($raiz, $doc) === 0) ? substr($raiz, strlen($doc)) : '';
    define('BASE_URL', rtrim($base, '/'));
}

/** Construye una URL interna: url('/modules/ventas/index.php') */
function url(string $ruta = '/'): string
{
    return BASE_URL . '/' . ltrim($ruta, '/');
}

/** Redirige a una ruta interna y termina la ejecución. */
function redirigir(string $ruta): void
{
    header('Location: ' . url($ruta));
    exit;
}

// ---------------------------------------------------------------
// Autenticación
// ---------------------------------------------------------------

/**
 * Intenta autenticar un usuario.
 * Se conecta con el usuario MySQL "app_login" (solo puede leer `empleados`),
 * verifica el hash con password_verify() y guarda los datos en la sesión.
 */
function login(string $usuario, string $password): bool
{
    $pdo = conectarLogin();

    // Consulta preparada: el usuario NUNCA se concatena al SQL.
    $stmt = $pdo->prepare(
        'SELECT id_empleado, nombre, usuario, password_hash, rol, activo
         FROM empleados
         WHERE usuario = ? AND activo = 1
         LIMIT 1'
    );
    $stmt->execute([$usuario]);
    $empleado = $stmt->fetch();

    // Mismo mensaje y mismo tipo de comprobación exista o no el usuario.
    if (!$empleado || !password_verify($password, $empleado['password_hash'])) {
        return false;
    }

    // Evita "session fixation": nuevo ID de sesión tras autenticarse.
    session_regenerate_id(true);

    // Aquí se hace el MAPEO rol de BD -> sesión PHP.
    // db() usará este rol para elegir el usuario MySQL (app_admin, app_vendedor...).
    $_SESSION['usuario'] = [
        'id_empleado' => (int)$empleado['id_empleado'],
        'nombre'      => $empleado['nombre'],
        'usuario'     => $empleado['usuario'],
        'rol'         => $empleado['rol'],
    ];

    return true;
}

/** Cierra la sesión y borra la cookie. */
function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function estaAutenticado(): bool
{
    return isset($_SESSION['usuario']['id_empleado']);
}

/** Obliga a tener sesión iniciada; si no, manda al login. */
function requerirAuth(): void
{
    if (!estaAutenticado()) {
        redirigir('/modules/auth/login.php');
    }
}

/** Obliga a tener uno de los roles indicados; si no, responde 403. */
function requerirRol(array $rolesPermitidos): void
{
    requerirAuth();
    if (!in_array($_SESSION['usuario']['rol'], $rolesPermitidos, true)) {
        http_response_code(403);
        echo '<h1 style="font-family:sans-serif;color:#dc2626;padding:2rem">Acceso denegado</h1>';
        echo '<p style="font-family:sans-serif;padding:0 2rem">No tienes permisos para esta sección.</p>';
        echo '<a style="font-family:sans-serif;padding:0 2rem" href="' . htmlspecialchars(url('/index.php')) . '">Volver al inicio</a>';
        exit;
    }
}

function usuarioActual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function rolActual(): ?string
{
    return $_SESSION['usuario']['rol'] ?? null;
}

/**
 * Conexión PDO según el rol de la sesión.
 * Se guarda una conexión por rol durante la petición: así las transacciones,
 * lastInsertId() y las variables @OUT de los procedimientos viven en la
 * MISMA conexión (antes cada llamada abría una conexión nueva).
 */
function db(): PDO
{
    static $conexiones = [];
    $rol = rolActual() ?? 'login';
    return $conexiones[$rol] ??= conectarSegunRol($rol);
}

// ---------------------------------------------------------------
// CSRF (formularios POST)
// ---------------------------------------------------------------

/** Token de la sesión actual (se crea la primera vez que se pide). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto que va dentro de cada <form method="POST">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/** Valida el token recibido por POST; si no coincide, corta con 419. */
function csrf_validar(): void
{
    $recibido = $_POST['csrf_token'] ?? '';
    if (!is_string($recibido) || !hash_equals($_SESSION['csrf'] ?? '', $recibido)) {
        http_response_code(419);
        exit('La sesión del formulario expiró o el token es inválido. Regresa y vuelve a intentarlo.');
    }
}

// ---------------------------------------------------------------
// Mensajes flash (se muestran una vez, normalmente tras redirigir)
// ---------------------------------------------------------------

/** Guarda un mensaje. $tipo: 'exito' | 'error' */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** Devuelve y borra los mensajes pendientes. */
function flash_obtener(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}
