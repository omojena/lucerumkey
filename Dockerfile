# Usa una imagen oficial de PHP con Apache
FROM php:8.3-apache

# 1. Habilita mod_rewrite de Apache (crucial para Laravel)
RUN a2enmod rewrite

# 2. Instala dependencias del sistema y extensiones de PHP
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# 3. Copia PRIMERO solo los archivos del compositor para instalar dependencias
# Esto permite aprovechar la cache de Docker si estos archivos no cambian
COPY composer.json composer.lock* /var/www/html/

# 4. Establece el directorio de trabajo
WORKDIR /var/www/html

# 5. Instala Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 6. Instala las dependencias de Composer (¡NO copia el vendor al final!)
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# 7. Copia el RESTO del código de la aplicación al contenedor
COPY . /var/www/html/

# 8. Ajusta los permisos de los directorios de Laravel
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# 9. >>> EL COMANDO DE INICIO SE DEFINE AQUÍ <<<
# Usar el servidor built-in de PHP (artisan serve)
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=80"]

# O usar Apache:
# CMD ["apache2-foreground"]
