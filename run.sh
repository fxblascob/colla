#!/usr/bin/env bash
set -euo pipefail

OPTIONS_FILE="/data/options.json"

if [ -f "$OPTIONS_FILE" ]; then
    echo "[colla] Cargando opciones desde Home Assistant ($OPTIONS_FILE)..."
    DB_HOST="$(jq -r '.db_host // "core-mariadb"' "$OPTIONS_FILE")"
    DB_PORT="$(jq -r '.db_port // 3306' "$OPTIONS_FILE")"
    DB_NAME="$(jq -r '.db_name // "colla"' "$OPTIONS_FILE")"
    DB_USER="$(jq -r '.db_user // "colla"' "$OPTIONS_FILE")"
    DB_PASS="$(jq -r '.db_pass // ""' "$OPTIONS_FILE")"
    AUTO_IMPORT_SQL="$(jq -r 'if .auto_import_sql == null then "true" else (.auto_import_sql | tostring) end' "$OPTIONS_FILE")"
else
    DB_HOST="${DB_HOST:-mariadb}"
    DB_PORT="${DB_PORT:-3306}"
    DB_NAME="${DB_NAME:-colla}"
    DB_USER="${DB_USER:-colla}"
    DB_PASS="${DB_PASS:-}"
    AUTO_IMPORT_SQL="${AUTO_IMPORT_SQL:-true}"
fi

export DB_HOST DB_PORT DB_NAME DB_USER DB_PASS

MYSQL_CMD="mariadb"
if ! command -v "$MYSQL_CMD" >/dev/null 2>&1; then
    MYSQL_CMD="mysql"
fi

if [ "$AUTO_IMPORT_SQL" = "true" ] && [ -f "/opt/colla/init.sql" ]; then
    echo "[colla] Esperando a MariaDB en ${DB_HOST}:${DB_PORT}..."
    READY=0
    MYSQL_EXTRA_ARGS=""
    for i in $(seq 1 30); do
        if MYSQL_PWD="$DB_PASS" "$MYSQL_CMD" -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -e "SELECT 1;" "$DB_NAME" >/dev/null 2>&1; then
            READY=1
            break
        elif MYSQL_PWD="$DB_PASS" "$MYSQL_CMD" --skip-ssl -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -e "SELECT 1;" "$DB_NAME" >/dev/null 2>&1; then
            MYSQL_EXTRA_ARGS="--skip-ssl"
            READY=1
            break
        fi
        sleep 2
    done

    if [ "$READY" -eq 1 ]; then
        EXISTS="$(MYSQL_PWD="$DB_PASS" "$MYSQL_CMD" $MYSQL_EXTRA_ARGS -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'restaurantes';" "$DB_NAME" || echo "0")"
        if [ "$EXISTS" = "0" ]; then
            echo "[colla] Base de datos '${DB_NAME}' vacía. Importando /opt/colla/init.sql..."
            sed -e '/^CREATE DATABASE /d' -e '/^USE /d' /opt/colla/init.sql \
                | MYSQL_PWD="$DB_PASS" "$MYSQL_CMD" $MYSQL_EXTRA_ARGS -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME"
            echo "[colla] Añadiendo índices recomendados..."
            MYSQL_PWD="$DB_PASS" "$MYSQL_CMD" $MYSQL_EXTRA_ARGS -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" <<'SQL' || true
ALTER TABLE `ccaa` ADD PRIMARY KEY (`id`);
ALTER TABLE `provincias` ADD PRIMARY KEY (`id`), ADD KEY `idx_provincias_ccaa` (`id_ccaa`);
ALTER TABLE `municipios` ADD PRIMARY KEY (`id`), ADD KEY `idx_municipios_provincia` (`id_provincia`), ADD KEY `idx_municipios_nombre` (`nombre`);
ALTER TABLE `restaurantes` ADD KEY `idx_restaurantes_municipio` (`id_municipio`), ADD KEY `idx_restaurantes_nombre` (`nombre`);
SQL
            echo "[colla] Importación inicial completada."
        else
            echo "[colla] Tabla 'restaurantes' ya existe en '${DB_NAME}', se omite la importación inicial."
        fi
    else
        echo "[colla] AVISO: No se pudo conectar a MariaDB (${DB_HOST}:${DB_PORT}/${DB_NAME}) tras 60s. Arrancando Apache igualmente..."
    fi
fi

echo "[colla] Iniciando Apache en puerto 80..."
exec apache2-foreground
