#!/bin/bash
# ============================================================
# 06_backup.sh
# Respaldo automático de la base de datos pasteles
# Incluye tablas, datos, TRIGGERS y PROCEDIMIENTOS (--triggers --routines).
# Uso: ./06_backup.sh   (desde la carpeta sql/, en Git Bash o Linux/Mac)
# Automatizar: cron (Linux)  0 2 * * * /ruta/sql/06_backup.sh
#              o Programador de tareas de Windows ejecutando Git Bash.
# ============================================================

# Configuración (ajustar según entorno)
DB_NAME="pasteles"
DB_USER="app_backup"
DB_PASS="BackupPasteles2025!"
BACKUP_DIR="$(dirname "$0")/../backups"
DATE=$(date +%Y%m%d_%H%M%S)
FILENAME="pasteles_backup_${DATE}.sql"
FULL_PATH="${BACKUP_DIR}/${FILENAME}"

# Crear carpeta de backups si no existe
mkdir -p "${BACKUP_DIR}"

# Archivo de configuración temporal para no exponer la contraseña en el proceso
CNF_FILE="$(dirname "$0")/../config/mysql-backup.cnf"

# Generar cnf temporal si no existe
if [ ! -f "${CNF_FILE}" ]; then
    cat > "${CNF_FILE}" <<EOF
[client]
user=${DB_USER}
password=${DB_PASS}
host=localhost
EOF
    chmod 600 "${CNF_FILE}"
fi

echo "Iniciando respaldo de la base de datos '${DB_NAME}'..."
mysqldump --defaults-extra-file="${CNF_FILE}" \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --no-tablespaces \
    --databases "${DB_NAME}" \
    > "${FULL_PATH}"

if [ $? -eq 0 ]; then
    # Comprimir
    gzip -f "${FULL_PATH}"
    echo "Respaldo exitoso: ${FULL_PATH}.gz"
    # Mantener solo los últimos 10 respaldos
    ls -t "${BACKUP_DIR}"/pasteles_backup_*.sql.gz 2>/dev/null | tail -n +11 | xargs -r rm --
    echo "Limpieza de respaldos antiguos completada."
else
    echo "ERROR: El respaldo falló."
    exit 1
fi
