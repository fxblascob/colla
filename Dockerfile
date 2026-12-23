FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        default-mysql-client \
        jq \
        curl \
    && docker-php-ext-install pdo_mysql \
    && a2enmod env headers rewrite \
    && rm -rf /var/lib/apt/lists/*

# Pasar variables de entorno de BD a Apache/PHP sin escribir secretos en disco
RUN printf "PassEnv DB_HOST DB_PORT DB_NAME DB_USER DB_PASS API_URL\n" > /etc/apache2/conf-available/colla-env.conf \
    && a2enconf colla-env

WORKDIR /var/www/html

# Copiar únicamente el código y recursos de la aplicación
COPY .htaccess index.php restaurants_alta.php restaurants_cpanel_controller.php health.php ./
COPY clases/ ./clases/
COPY css/ ./css/
COPY documentos/ ./documentos/
COPY img/ ./img/
COPY include/ ./include/

# Guardar el volcado inicial fuera del DocumentRoot
COPY colla_servidor.sql /opt/colla/init.sql

# Script de arranque (compatible con Home Assistant Add-on y Docker estándar)
COPY run.sh /usr/local/bin/colla-run.sh
RUN chmod +x /usr/local/bin/colla-run.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1/health.php > /dev/null || exit 1

CMD ["/usr/local/bin/colla-run.sh"]
