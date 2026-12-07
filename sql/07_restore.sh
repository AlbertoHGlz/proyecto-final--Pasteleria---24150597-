#!/bin/bash
# ============================================================
# 07_restore.sh
# Restauración de la base de datos pasteles desde un backup (.sql.gz)
# Usa las credenciales de config/mysql-backup.cnf (usuario app_backup).
# Uso: ./07_restore.sh /ruta/al/archivo_backup.sql.gz
# ============================================================

if [ -z "$1" ]; then
    echo "Uso: $0 <archivo_backup.sql.gz>"
    echo "Ejemplo: $0 ../backups/pasteles_backup_20251203_103000.sql.gz"
    exit 1
fi

BACKUP_FILE="$1"
DB_NAME="pasteles"
CNF_FILE="$(dirname "$0")/../config/mysql-backup.cnf"

if [ ! -f "${BACKUP_FILE}" ]; then
    echo "ERROR: El archivo ${BACKUP_FILE} no existe."
    exit 1
fi

if [ ! -f "${CNF_FILE}" ]; then
    echo "ERROR: No se encontró el archivo de credenciales ${CNF_FILE}"
    exit 1
fi

echo "ADVERTENCIA: Esto sobrescribirá la base de datos '${DB_NAME}'."
read -p "¿Desea continuar? (si/no): " CONFIRM
if [ "${CONFIRM}" != "si" ] && [ "${CONFIRM}" != "SI" ]; then
    echo "Restauración cancelada."
    exit 0
fi

# Descomprimir temporalmente
TMP_SQL="/tmp/pasteles_restore_$$.sql"
gunzip -c "${BACKUP_FILE}" > "${TMP_SQL}"

echo "Restaurando..."
mysql --defaults-extra-file="${CNF_FILE}" < "${TMP_SQL}"

if [ $? -eq 0 ]; then
    echo "Restauración completada con éxito."
else
    echo "ERROR durante la restauración."
    rm -f "${TMP_SQL}"
    exit 1
fi

rm -f "${TMP_SQL}"
echo "Archivo temporal eliminado."
