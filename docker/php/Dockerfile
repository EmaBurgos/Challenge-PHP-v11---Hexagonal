# Imagen de la aplicación: PHP 8.3 FPM sobre Alpine.
# Nginx (otro contenedor) recibe las peticiones HTTP y le pasa a este
# contenedor la ejecución de PHP por FastCGI (puerto 9000).
FROM php:8.3-fpm-alpine

# Herramientas de uso diario:
#   bash         -> shell más cómodo para entrar al contenedor
#   git          -> Composer lo usa para algunos paquetes
#   mysql-client -> para consultar la base desde el contenedor
# Librerías que necesitan las extensiones de PHP:
#   icu-dev (intl), libzip-dev (zip)
RUN apk add --no-cache bash git mysql-client icu-dev libzip-dev \
    # Herramientas de compilación (temporales, se borran al final)
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    # Extensiones de PHP:
    #   pdo_mysql -> conexión a MySQL
    #   bcmath    -> matemática de precisión (la usan varias librerías)
    #   intl      -> internacionalización
    #   zip       -> Composer descomprime paquetes más rápido
    #   opcache   -> cachea el código compilado de PHP
    && docker-php-ext-install pdo_mysql bcmath intl zip opcache \
    && apk del .build-deps

# Composer 2, copiado desde su imagen oficial (no hace falta instalarlo a mano)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configuración propia de PHP. El prefijo "zz-" hace que se cargue última
# y pise los valores por defecto.
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# php-fpm escucha en el puerto 9000 (CMD heredado de la imagen base)
EXPOSE 9000
