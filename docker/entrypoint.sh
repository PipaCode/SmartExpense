#!/bin/sh
# =====================================================================
# SmartExpense — arranque no Railway (e em qualquer ambiente Docker)
#  1. Resolve as credenciais de base de dados (DB_* ou MYSQL* do Railway)
#  2. Gera o ficheiro .env
#  3. Garante o directório storage gravável (volume persistente)
#  4. Ajusta a porta do Apache a $PORT
#  5. Aguarda o MySQL e instala o esquema na primeira execução
#  6. Inicia o Apache (apache2-foreground)
# =====================================================================
set -e

APP_DIR=/var/www/html
cd "$APP_DIR"

# --- 1. Credenciais de base de dados ---------------------------------
: "${DB_HOST:=${MYSQLHOST:-127.0.0.1}}"
: "${DB_PORT:=${MYSQLPORT:-3306}}"
: "${DB_DATABASE:=${MYSQLDATABASE:-${MYSQL_DATABASE:-smart_expense}}}"
: "${DB_USERNAME:=${MYSQLUSER:-root}}"
: "${DB_PASSWORD:=${MYSQLPASSWORD:-}}"
export DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD

APP_URL="${APP_URL:-${RAILWAY_PUBLIC_DOMAIN:+https://${RAILWAY_PUBLIC_DOMAIN}}}"
APP_URL="${APP_URL:-http://localhost}"

# --- 2. Gerar o .env --------------------------------------------------
cat > "$APP_DIR/.env" <<EOF
APP_NAME=${APP_NAME:-SmartExpense}
APP_ENV=${APP_ENV:-production}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL}
APP_TIMEZONE=${APP_TIMEZONE:-Africa/Luanda}
APP_KEY=${APP_KEY:-smartexpense-railway-change-me}
SESSION_NAME=${SESSION_NAME:-smartexpense_session}
SESSION_SAVE_PATH=${APP_DIR}/storage/sessions
SESSION_SECURE=${SESSION_SECURE:-true}
SESSION_LIFETIME=${SESSION_LIFETIME:-1800}
DEFAULT_CURRENCY=${DEFAULT_CURRENCY:-AOA}
DB_HOST=${DB_HOST}
DB_PORT=${DB_PORT}
DB_DATABASE=${DB_DATABASE}
DB_USERNAME=${DB_USERNAME}
DB_PASSWORD=${DB_PASSWORD}
ADMIN_NAME=${ADMIN_NAME:-Administrador SmartExpense}
ADMIN_USERNAME=${ADMIN_USERNAME:-admin}
ADMIN_EMAIL=${ADMIN_EMAIL:-admin@smartexpense.local}
ADMIN_PASSWORD=${ADMIN_PASSWORD:-Admin@1234}
EOF

# --- 3. Storage gravável (persistência via volume em /var/www/html/storage)
mkdir -p "$APP_DIR/storage/sessions" "$APP_DIR/storage/uploads" "$APP_DIR/storage/logs"
chown -R www-data:www-data "$APP_DIR/storage" 2>/dev/null || true

# --- 4. Porta do Apache -------------------------------------------------
PORT="${PORT:-80}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf 2>/dev/null || true

# --- 5. Aguardar o MySQL ------------------------------------------------
echo "[SmartExpense] A aguardar MySQL em ${DB_HOST}:${DB_PORT} ..."
attempts=0
until mysqladmin ping -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" --silent >/dev/null 2>&1; do
    attempts=$((attempts + 1))
    if [ "$attempts" -ge 60 ]; then
        echo "[SmartExpense] Aviso: MySQL indisponível após 60 tentativas; a iniciar mesmo assim."
        break
    fi
    sleep 2
done

# --- 6. Instalar o esquema apenas na primeira execução ------------------ 
if mysql -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" \
        -e "SELECT 1 FROM roles LIMIT 1;" >/dev/null 2>&1; then
    echo "[SmartExpense] Base de dados já instalada; a saltar a instalação."
else
    echo "[SmartExpense] A instalar o esquema e os dados iniciais ..."
    if php "$APP_DIR/bin/install.php"; then
        echo "[SmartExpense] Instalação concluída."
    else
        echo "[SmartExpense] Aviso: a instalação falhou; verifique as credenciais DB_*."
    fi
fi

# --- 7. Iniciar o Apache ------------------------------------------------
echo "[SmartExpense] A iniciar o Apache na porta ${PORT} ..."
exec "$@"
