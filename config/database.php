<?php
/**
 * config/database.php
 * ---------------------------------------------------------------
 * Conexión dinámica a MySQL según el ROL del usuario autenticado.
 *
 * Idea de seguridad (mínimo privilegio):
 *   - Antes de iniciar sesión la app usa "app_login", que solo puede LEER `empleados`.
 *   - Después del login, cada rol de la aplicación se conecta con SU PROPIO
 *     usuario MySQL; los privilegios los define sql/03_users_roles.sql.
 *
 *   rol de la app  ->  usuario MySQL   ->  rol MySQL
 *   admin          ->  app_admin       ->  rol_admin
 *   vendedor       ->  app_vendedor    ->  rol_vendedor
 *   auditor        ->  app_auditor     ->  rol_auditor
 *   (sin sesión)   ->  app_login       ->  rol_app_login
 *
 * Las contraseñas son de DEMOSTRACIÓN (deben coincidir con 03_users_roles.sql).
 * En un entorno real irían en variables de entorno, no en el código.
 */

function conectarSegunRol(?string $rol = null): PDO
{
    $host    = 'localhost';
    $dbname  = 'pasteles';
    $charset = 'utf8mb4';

    // Mapeo rol de la aplicación -> usuario MySQL
    $credenciales = [
        'admin'    => ['user' => 'app_admin',    'pass' => 'AdminPasteles2025!'],
        'vendedor' => ['user' => 'app_vendedor', 'pass' => 'VendedorPasteles2025!'],
        'auditor'  => ['user' => 'app_auditor',  'pass' => 'AuditorPasteles2025!'],
        'login'    => ['user' => 'app_login',    'pass' => 'LoginPasteles2025!'],
    ];

    // Si el rol no existe se usa el de menor privilegio (login).
    $rolUsar = $rol ?? 'login';
    if (!isset($credenciales[$rolUsar])) {
        $rolUsar = 'login';
    }

    $user = $credenciales[$rolUsar]['user'];
    $pass = $credenciales[$rolUsar]['pass'];

    $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errores como excepciones
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // filas como arreglos asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statements reales del servidor
    ];

    try {
        return new PDO($dsn, $user, $pass, $opciones);
    } catch (PDOException $e) {
        // En desarrollo se muestra la causa; en producción habría que registrarla en un log.
        throw new PDOException(
            'Error de conexión a la base de datos: ' . $e->getMessage(),
            (int)$e->getCode()
        );
    }
}

/** Conexión para la pantalla de login (solo lectura de `empleados`). */
function conectarLogin(): PDO
{
    return conectarSegunRol('login');
}
