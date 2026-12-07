-- ============================================================
-- 03_users_roles.sql
-- Seguridad MySQL: roles, usuarios de conexión y privilegios
-- ============================================================

-- Crear roles (MySQL 8+)
CREATE ROLE IF NOT EXISTS 'rol_admin';
CREATE ROLE IF NOT EXISTS 'rol_vendedor';
CREATE ROLE IF NOT EXISTS 'rol_auditor';
CREATE ROLE IF NOT EXISTS 'rol_app_login';
CREATE ROLE IF NOT EXISTS 'rol_trigger_runner';

-- Privilegios para rol_admin (acceso total a la base)
GRANT ALL PRIVILEGES ON pasteles.* TO 'rol_admin';

-- Privilegios para rol_vendedor (operaciones de venta e inventario de lectura)
GRANT SELECT, INSERT, UPDATE ON pasteles.ventas TO 'rol_vendedor';
GRANT SELECT, INSERT, UPDATE ON pasteles.detalle_ventas TO 'rol_vendedor';
GRANT SELECT, INSERT, UPDATE ON pasteles.productos TO 'rol_vendedor';
GRANT SELECT, INSERT, UPDATE ON pasteles.clientes TO 'rol_vendedor';
GRANT SELECT ON pasteles.categorias TO 'rol_vendedor';
GRANT SELECT ON pasteles.empleados TO 'rol_vendedor';
GRANT SELECT ON pasteles.ingredientes TO 'rol_vendedor';
GRANT SELECT ON pasteles.recetas TO 'rol_vendedor';
GRANT EXECUTE ON pasteles.* TO 'rol_vendedor';

-- Privilegios para rol_auditor (solo lectura + reportes)
GRANT SELECT ON pasteles.* TO 'rol_auditor';
GRANT EXECUTE ON pasteles.* TO 'rol_auditor';

-- Usuario de login de la aplicación (mínimos privilegios)
GRANT SELECT ON pasteles.empleados TO 'rol_app_login';

-- Usuario que ejecuta los triggers (DEFINER)
GRANT SELECT, INSERT, UPDATE, DELETE ON pasteles.* TO 'rol_trigger_runner';

-- ============================================================
-- Usuarios de conexión (cambiar contraseñas en producción)
-- ============================================================

-- Usuario administrador de la aplicación
CREATE USER IF NOT EXISTS 'app_admin'@'localhost' IDENTIFIED BY 'AdminPasteles2025!';
GRANT 'rol_admin' TO 'app_admin'@'localhost';
SET DEFAULT ROLE 'rol_admin' TO 'app_admin'@'localhost';

-- Usuario vendedor
CREATE USER IF NOT EXISTS 'app_vendedor'@'localhost' IDENTIFIED BY 'VendedorPasteles2025!';
GRANT 'rol_vendedor' TO 'app_vendedor'@'localhost';
SET DEFAULT ROLE 'rol_vendedor' TO 'app_vendedor'@'localhost';

-- Usuario auditor
CREATE USER IF NOT EXISTS 'app_auditor'@'localhost' IDENTIFIED BY 'AuditorPasteles2025!';
GRANT 'rol_auditor' TO 'app_auditor'@'localhost';
SET DEFAULT ROLE 'rol_auditor' TO 'app_auditor'@'localhost';

-- Usuario especial para login inicial de la app
CREATE USER IF NOT EXISTS 'app_login'@'localhost' IDENTIFIED BY 'LoginPasteles2025!';
GRANT 'rol_app_login' TO 'app_login'@'localhost';
SET DEFAULT ROLE 'rol_app_login' TO 'app_login'@'localhost';

-- Usuario DEFINER de triggers
CREATE USER IF NOT EXISTS 'trigger_runner'@'localhost' IDENTIFIED BY 'TriggerPasteles2025!';
GRANT 'rol_trigger_runner' TO 'trigger_runner'@'localhost';
SET DEFAULT ROLE 'rol_trigger_runner' TO 'trigger_runner'@'localhost';
-- Los triggers se ejecutan con los privilegios del DEFINER. Para no depender de que
-- el rol esté activo en ese contexto, se conceden también de forma directa:
GRANT SELECT, INSERT, UPDATE, DELETE ON pasteles.* TO 'trigger_runner'@'localhost';

-- Usuario para respaldo y restauración (scripts 06_backup.sh / 07_restore.sh).
-- SET_ANY_DEFINER (MySQL 8.2+, incluido 8.4) permite restaurar triggers y procedimientos
-- que tienen otro DEFINER. En MySQL 8.0/8.1 el privilegio se llama SET_USER_ID.
CREATE USER IF NOT EXISTS 'app_backup'@'localhost' IDENTIFIED BY 'BackupPasteles2025!';
GRANT ALL PRIVILEGES ON pasteles.* TO 'app_backup'@'localhost';
GRANT SET_ANY_DEFINER ON *.* TO 'app_backup'@'localhost';

FLUSH PRIVILEGES;

-- Nota de seguridad:
-- En producción cambiar todas las contraseñas y restringir host ('%') solo si es necesario.
-- La aplicación PHP se conecta primero con app_login, valida el empleado y luego
-- usa conectarSegunRol() para cambiar al usuario correspondiente al rol del empleado.
