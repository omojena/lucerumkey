#!/bin/bash

echo "🔐 Generador de certificados SSL para lucerumkey.com"
echo "=================================================="
echo ""
echo "IMPORTANTE: Antes de ejecutar este script, asegúrate de que:"
echo "1. El DNS de lucerumkey.com apunte a la IP de este servidor: $(curl -s ifconfig.me)"
echo "2. Los puertos 80 y 443 estén abiertos en el firewall"
echo ""
read -p "¿Has verificado que el DNS apunte correctamente? (y/N): " confirm

if [[ $confirm == [yY] || $confirm == [yY][eE][sS] ]]; then
    echo "🚀 Generando certificado SSL con Let's Encrypt..."
    
    # Detener nginx temporalmente
    sudo systemctl stop nginx
    
    # Generar certificado usando standalone
    sudo certbot certonly --standalone -d lucerumkey.com --non-interactive --agree-tos --email admin@lucerumkey.com
    
    if [ $? -eq 0 ]; then
        echo "✅ Certificado generado exitosamente!"
        
        # Actualizar configuración de Nginx con certificados reales
        sudo sed -i 's|ssl_certificate /etc/ssl/certs/lucerumkey.com.crt;|ssl_certificate /etc/letsencrypt/live/lucerumkey.com/fullchain.pem;|g' /etc/nginx/sites-available/lucerumkey.com
        sudo sed -i 's|ssl_certificate_key /etc/ssl/private/lucerumkey.com.key;|ssl_certificate_key /etc/letsencrypt/live/lucerumkey.com/privkey.pem;|g' /etc/nginx/sites-available/lucerumkey.com
        
        # Reiniciar nginx
        sudo systemctl start nginx
        sudo systemctl reload nginx
        
        echo "✅ Nginx configurado con certificados de Let's Encrypt!"
        echo ""
        echo "🎉 ¡SSL configurado exitosamente!"
        echo "Tu sitio ahora está disponible en: https://lucerumkey.com"
        
        # Configurar renovación automática
        echo "📅 Configurando renovación automática..."
        (sudo crontab -l 2>/dev/null; echo "0 12 * * * /usr/bin/certbot renew --quiet --reload-hook 'systemctl reload nginx'") | sudo crontab -
        echo "✅ Renovación automática configurada!"
        
    else
        echo "❌ Error al generar el certificado. Verifica:"
        echo "1. Que el DNS apunte correctamente"
        echo "2. Que los puertos 80 y 443 estén abiertos"
        echo "3. Que no haya otro servicio usando el puerto 80"
        
        # Reiniciar nginx con configuración anterior
        sudo systemctl start nginx
    fi
else
    echo "❌ Por favor, actualiza el DNS primero y luego ejecuta este script."
    echo ""
    echo "Configuración actual:"
    echo "- IP del servidor: $(curl -s ifconfig.me)"
    echo "- DNS de lucerumkey.com: $(nslookup lucerumkey.com | grep 'Address:' | tail -1 | cut -d' ' -f2)"
fi
