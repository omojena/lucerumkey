#!/bin/bash

# Script de Renovación de Certificados SSL de Let's Encrypt
# Ejecutar: chmod +x renew-ssl.sh && ./renew-ssl.sh

set -e

echo "🔄 Renovando certificados SSL de Let's Encrypt..."

# Variables
DOMAIN="lucerumkey.com"
LOG_FILE="/var/log/ssl-renewal.log"

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Función para logging
log() {
    echo -e "${GREEN}[$(date +'%Y-%m-%d %H:%M:%S')] $1${NC}"
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] $1" >> "$LOG_FILE"
}

warn() {
    echo -e "${YELLOW}[$(date +'%Y-%m-%d %H:%M:%S')] WARNING: $1${NC}"
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] WARNING: $1" >> "$LOG_FILE"
}

error() {
    echo -e "${RED}[$(date +'%Y-%m-%d %H:%M:%S')] ERROR: $1${NC}"
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] ERROR: $1" >> "$LOG_FILE"
    exit 1
}

info() {
    echo -e "${BLUE}[$(date +'%Y-%m-%d %H:%M:%S')] INFO: $1${NC}"
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] INFO: $1" >> "$LOG_FILE"
}

# Verificar que estamos ejecutando como root
if [ "$EUID" -ne 0 ]; then
    error "Este script debe ejecutarse como root (sudo)"
fi

# Verificar que Certbot esté instalado
if ! command -v certbot &> /dev/null; then
    error "Certbot no está instalado. Ejecuta setup-letsencrypt.sh primero."
fi

# Verificar que Nginx esté instalado
if ! command -v nginx &> /dev/null; then
    error "Nginx no está instalado."
fi

# Crear archivo de log si no existe
touch "$LOG_FILE"
chmod 644 "$LOG_FILE"

log "Iniciando proceso de renovación de certificados SSL..."

# Verificar estado actual de los certificados
log "Verificando estado actual de los certificados..."
certbot certificates

# Verificar si hay certificados que necesiten renovación
log "Verificando certificados que necesiten renovación..."
if certbot renew --dry-run; then
    log "✅ Certificados verificados correctamente"
else
    warn "⚠️ Algunos certificados pueden tener problemas"
fi

# Intentar renovación
log "Intentando renovar certificados..."
if certbot renew --quiet; then
    log "✅ Certificados renovados exitosamente!"
    
    # Verificar configuración de Nginx
    log "Verificando configuración de Nginx..."
    if nginx -t; then
        log "✅ Configuración de Nginx válida"
        
        # Recargar Nginx para aplicar nuevos certificados
        log "Recargando Nginx..."
        if systemctl reload nginx; then
            log "✅ Nginx recargado exitosamente"
        else
            error "Error al recargar Nginx"
        fi
        
        # Verificar que el sitio funcione con HTTPS
        log "Verificando HTTPS..."
        if curl -s -o /dev/null -w "%{http_code}" "https://$DOMAIN" | grep -q "200\|301\|302"; then
            log "✅ HTTPS funcionando correctamente"
        else
            warn "⚠️ HTTPS puede tener problemas. Revisa los logs."
        fi
        
    else
        error "Error en la configuración de Nginx después de la renovación"
    fi
    
else
    error "Error al renovar los certificados"
fi

# Mostrar información actualizada
log "Información actualizada de los certificados:"
certbot certificates

# Verificar renovación automática
log "Verificando renovación automática..."
if crontab -l 2>/dev/null | grep -q "certbot renew"; then
    log "✅ Renovación automática configurada en crontab"
else
    warn "⚠️ Renovación automática no está configurada"
    log "Configurando renovación automática..."
    (crontab -l 2>/dev/null; echo "0 12 * * * /usr/bin/certbot renew --quiet") | crontab -
    log "✅ Renovación automática configurada"
fi

log "🎉 Proceso de renovación completado exitosamente!"

# Mostrar comandos útiles
echo ""
echo "🔧 Comandos útiles:"
echo "  Ver certificados: certbot certificates"
echo "  Renovar manualmente: certbot renew"
echo "  Ver logs de renovación: tail -f $LOG_FILE"
echo "  Ver logs de Let's Encrypt: tail -f /var/log/letsencrypt/letsencrypt.log"
echo "  Ver estado de Nginx: systemctl status nginx"
echo "  Verificar SSL: curl -I https://$DOMAIN"
echo "  Probar renovación: certbot renew --dry-run"
