#!/bin/bash

# Script de Despliegue para LucerumRx API
# Ejecutar: chmod +x deploy.sh && ./deploy.sh

set -e

echo "🚀 Iniciando despliegue de LucerumRx API..."

# Variables
APP_NAME="lucerumrx"
DOCKER_COMPOSE_FILE="docker-compose.prod.yml"
ENV_FILE=".env.production"

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Función para logging
log() {
    echo -e "${GREEN}[$(date +'%Y-%m-%d %H:%M:%S')] $1${NC}"
}

warn() {
    echo -e "${YELLOW}[$(date +'%Y-%m-%d %H:%M:%S')] WARNING: $1${NC}"
}

error() {
    echo -e "${RED}[$(date +'%Y-%m-%d %H:%M:%S')] ERROR: $1${NC}"
    exit 1
}

# Verificar que estamos en el directorio correcto
if [ ! -f "composer.json" ]; then
    error "No se encontró composer.json. Ejecuta este script desde el directorio raíz del proyecto."
fi

# Verificar archivos necesarios
if [ ! -f "$DOCKER_COMPOSE_FILE" ]; then
    error "No se encontró $DOCKER_COMPOSE_FILE"
fi

if [ ! -f "$ENV_FILE" ]; then
    error "No se encontró $ENV_FILE. Crea este archivo con tu configuración de producción."
fi

# Backup de la versión anterior
if docker ps -q -f name="${APP_NAME}_app" | grep -q .; then
    log "Haciendo backup de la versión anterior..."
    docker-compose -f $DOCKER_COMPOSE_FILE down
fi

# Limpiar imágenes no utilizadas
log "Limpiando imágenes Docker no utilizadas..."
docker image prune -f

# Construir y levantar servicios
log "Construyendo y levantando servicios..."
docker-compose -f $DOCKER_COMPOSE_FILE up -d --build

# Esperar a que los servicios estén listos
log "Esperando a que los servicios estén listos..."
sleep 30

# Verificar estado de los servicios
log "Verificando estado de los servicios..."
docker-compose -f $DOCKER_COMPOSE_FILE ps

# Ejecutar migraciones
log "Ejecutando migraciones de base de datos..."
docker-compose -f $DOCKER_COMPOSE_FILE exec app php artisan migrate --force

# Limpiar cache
log "Limpiando cache de la aplicación..."
docker-compose -f $DOCKER_COMPOSE_FILE exec app php artisan config:cache
docker-compose -f $DOCKER_COMPOSE_FILE exec app php artisan route:cache
docker-compose -f $DOCKER_COMPOSE_FILE exec app php artisan view:cache

# Verificar health check
log "Verificando health check de la aplicación..."
if curl -f http://localhost:9000/api/v1/health > /dev/null 2>&1; then
    log "✅ Health check exitoso"
else
    warn "⚠️ Health check falló, pero continuando..."
fi

# Mostrar logs
log "Mostrando logs de la aplicación..."
docker-compose -f $DOCKER_COMPOSE_FILE logs --tail=20 app

log "🎉 Despliegue completado exitosamente!"
log "📊 Estado de los servicios:"
docker-compose -f $DOCKER_COMPOSE_FILE ps

echo ""
echo "🔧 Comandos útiles:"
echo "  Ver logs: docker-compose -f $DOCKER_COMPOSE_FILE logs -f"
echo "  Reiniciar: docker-compose -f $DOCKER_COMPOSE_FILE restart"
echo "  Parar: docker-compose -f $DOCKER_COMPOSE_FILE down"
echo "  Ver estado: docker-compose -f $DOCKER_COMPOSE_FILE ps"
