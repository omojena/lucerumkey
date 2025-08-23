# Usa una imagen oficial de PHP con Apache
FROM php:8.2-apache-bookworm

# Habilita el módulo de reescritura de Apache (mod_rewrite) para Laravel
RUN a2enmod rewrite

# Instala dependencias del sistema y extensiones de PHP comunes
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Copia el contenido de tu proyecto al directorio del servidor web
COPY . /var/www/html/

# Establece el directorio de trabajo
WORKDIR /var/www/html

# Instala Composer (si no está incluido en la imagen)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 7. Instala las dependencias de Composer (¡AQUÍ SÍ usa --no-dev para producción!)
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# 8. Cambia el propietario de los archivos para que Apache pueda servirlos
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# 9. >>> EL COMANDO DE INICIO SE DEFINE AQUÍ <<<
# Elige UNO de los siguientes CMD:

# Opción A: Usar el servidor built-in de PHP (artisan serve)
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=80"]

# Opción B: Usar Apache (si decidiste configurarlo)
# CMD ["apache2-foreground"]
