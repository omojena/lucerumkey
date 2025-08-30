#!/bin/bash

# Script de Configuración de Let's Encrypt para LucerumRx API
# Ejecutar: chmod +x setup-letsencrypt.sh && ./setup-letsencrypt.sh

set -e

echo "🔐 Configurando Let's Encrypt para lucerumkey.com..."

# Variables
DOMAIN="lucerumkey.com"
EMAIL="tu-email@lucerumkey.com"  # Cambiar por tu email real
NGINX_SITE="/etc/nginx/sites-available/lucerumrx"
NGINX_ENABLED="/etc/nginx/sites-enabled/lucerumrx"

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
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

info() {
    echo -e "${BLUE}[$(date +'%Y-%m-%d %H:%M:%S')] INFO: $1${NC}"
}

# Verificar que estamos ejecutando como root
if [ "$EUID" -ne 0 ]; then
    error "Este script debe ejecutarse como root (sudo)"
fi

# Verificar que Nginx esté instalado
if ! command -v nginx &> /dev/null; then
    error "Nginx no está instalado. Instálalo primero."
fi

# Verificar que el dominio esté configurado
if [ ! -f "$NGINX_SITE" ]; then
    error "No se encontró la configuración de Nginx en $NGINX_SITE"
fi

# Verificar conectividad del dominio
log "Verificando conectividad del dominio $DOMAIN..."
if ! nslookup $DOMAIN &> /dev/null; then
    warn "No se puede resolver $DOMAIN. Asegúrate de que el DNS esté configurado correctamente."
fi

# Actualizar sistema
log "Actualizando sistema..."
apt update && apt upgrade -y

# Instalar dependencias
log "Instalando dependencias..."
apt install -y software-properties-common

# Agregar repositorio de Certbot
log "Agregando repositorio de Certbot..."
add-apt-repository ppa:certbot/certbot -y

# Actualizar repositorios
apt update

# Instalar Certbot y plugin de Nginx
log "Instalando Certbot y plugin de Nginx..."
apt install -y certbot python3-certbot-nginx

# Verificar instalación
if ! command -v certbot &> /dev/null; then
    error "Certbot no se instaló correctamente"
fi

log "✅ Certbot instalado correctamente"

# Crear directorio para el challenge de Let's Encrypt
log "Creando directorio para Let's Encrypt challenge..."
mkdir -p /var/www/html/.well-known/acme-challenge
chown -R www-data:www-data /var/www/html/.well-known
chmod -R 755 /var/www/html/.well-known

# Verificar configuración de Nginx
log "Verificando configuración de Nginx..."
if ! nginx -t; then
    error "Configuración de Nginx inválida. Corrige los errores antes de continuar."
fi

# Reiniciar Nginx para aplicar cambios
log "Reiniciando Nginx..."
systemctl restart nginx

# Verificar que Nginx esté corriendo
if ! systemctl is-active --quiet nginx; then
    error "Nginx no está corriendo. Revisa los logs."
fi

log "✅ Nginx configurado y corriendo"

# Solicitar certificado SSL
log "Solicitando certificado SSL para $DOMAIN..."
info "Asegúrate de que el dominio $DOMAIN apunte a esta instancia antes de continuar"
read -p "¿El dominio $DOMAIN está configurado correctamente? (y/N): " -n 1 -r
echo

if [[ $REPLY =~ ^[Yy]$ ]]; then
    # Solicitar certificado
    log "Ejecutando Certbot..."
    certbot --nginx -d $DOMAIN -d www.$DOMAIN --email $EMAIL --agree-tos --non-interactive
    
    if [ $? -eq 0 ]; then
        log "✅ Certificado SSL obtenido exitosamente!"
        
        # Verificar renovación automática
        log "Configurando renovación automática..."
        if crontab -l 2>/dev/null | grep -q "certbot renew"; then
            log "Renovación automática ya está configurada"
        else
            log "Agregando renovación automática al crontab..."
            (crontab -l 2>/dev/null; echo "0 12 * * * /usr/bin/certbot renew --quiet") | crontab -
        fi
        
        # Mostrar información del certificado
        log "Información del certificado:"
        certbot certificates
        
        # Verificar configuración final de Nginx
        log "Verificando configuración final de Nginx..."
        if nginx -t; then
            log "✅ Configuración de Nginx válida"
            
            # Reiniciar Nginx para aplicar SSL
            log "Reiniciando Nginx con SSL..."
            systemctl reload nginx
            
            log "🎉 Configuración de Let's Encrypt completada exitosamente!"
            log "🌐 Tu sitio ahora está disponible en: https://$DOMAIN"
            
        else
            error "Error en la configuración final de Nginx"
        fi
        
    else
        error "Error al obtener el certificado SSL"
    fi
    
else
    warn "Dominio no configurado. Configura el DNS y ejecuta el script nuevamente."
    exit 1
fi

# Mostrar comandos útiles
echo ""
echo "🔧 Comandos útiles:"
echo "  Ver certificados: certbot certificates"
echo "  Renovar manualmente: certbot renew"
echo "  Ver logs: tail -f /var/log/letsencrypt/letsencrypt.log"
echo "  Ver estado de Nginx: systemctl status nginx"
echo "  Ver logs de Nginx: tail -f /var/log/nginx/error.log"
echo "  Verificar SSL: curl -I https://$DOMAIN"
