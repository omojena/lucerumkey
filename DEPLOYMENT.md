# 🚀 Guía de Despliegue en AWS

## 📋 Prerrequisitos

- **EC2 Instance** con Ubuntu/Debian
- **RDS MySQL** configurado
- **Nginx** instalado en la instancia
- **Docker** y **Docker Compose** instalados
- **Dominio** configurado (lucerumkey.com)

## 🔧 Instalación de Dependencias

### 1. Instalar Docker
```bash
# Actualizar sistema
sudo apt update && sudo apt upgrade -y

# Instalar Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER

# Instalar Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Reiniciar sesión para aplicar cambios de grupo
newgrp docker
```

### 2. Configurar Nginx
```bash
# Copiar configuración de Nginx
sudo cp nginx-lucerumrx.conf /etc/nginx/sites-available/lucerumrx
sudo ln -s /etc/nginx/sites-available/lucerumrx /etc/nginx/sites-enabled/

# Verificar configuración
sudo nginx -t

# Reiniciar Nginx
sudo systemctl restart nginx
```

## 🐳 Configuración de Docker

### 1. Preparar Variables de Entorno
```bash
# Copiar archivo de ejemplo
cp env.production.example .env.production

# Editar configuración
nano .env.production
```

**Configurar en `.env.production`:**
- `DB_HOST`: Endpoint de tu RDS
- `DB_DATABASE`: Nombre de la base de datos
- `DB_USERNAME`: Usuario de RDS
- `DB_PASSWORD`: Contraseña de RDS
- `APP_KEY`: Generar con `php artisan key:generate`
- `JWT_SECRET`: Generar con `php artisan jwt:secret`

### 2. Generar Claves de Aplicación
```bash
# Generar APP_KEY
docker run --rm -v $(pwd):/var/www lucerumrx_app php artisan key:generate

# Generar JWT_SECRET
docker run --rm -v $(pwd):/var/www lucerumrx_app php artisan jwt:secret
```

## 🚀 Despliegue

### 1. Despliegue Automático
```bash
# Dar permisos de ejecución
chmod +x deploy.sh

# Ejecutar despliegue
./deploy.sh
```

### 2. Despliegue Manual
```bash
# Construir y levantar servicios
docker-compose -f docker-compose.prod.yml up -d --build

# Verificar estado
docker-compose -f docker-compose.prod.yml ps

# Ejecutar migraciones
docker-compose -f docker-compose.prod.yml exec app php artisan migrate --force

# Limpiar cache
docker-compose -f docker-compose.prod.yml exec app php artisan config:cache
docker-compose -f docker-compose.prod.yml exec app php artisan route:cache
docker-compose -f docker-compose.prod.yml exec app php artisan view:cache
```

## 🔐 SSL/TLS con Let's Encrypt (GRATUITO)

### **Configuración Automática (Recomendado)**
```bash
# Dar permisos de ejecución
chmod +x setup-letsencrypt.sh

# Ejecutar configuración automática
sudo ./setup-letsencrypt.sh
```

### **Configuración Manual**
```bash
# Instalar Certbot
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:certbot/certbot -y
sudo apt update
sudo apt install -y certbot python3-certbot-nginx

# Crear directorio para Let's Encrypt
sudo mkdir -p /var/www/html/.well-known/acme-challenge
sudo chown -R www-data:www-data /var/www/html/.well-known
sudo chmod -R 755 /var/www/html/.well-known

# Solicitar certificado
sudo certbot --nginx -d lucerumkey.com -d www.lucerumkey.com

# Configurar renovación automática
sudo crontab -e
# Agregar: 0 12 * * * /usr/bin/certbot renew --quiet
```

### **Renovación Manual**
```bash
# Renovar certificados
chmod +x renew-ssl.sh
sudo ./renew-ssl.sh

# O manualmente
sudo certbot renew
sudo nginx -t && sudo systemctl reload nginx
```

## 🔍 Verificación

### 1. Health Check
```bash
# Verificar que la API responde (Health Check Completo)
curl http://localhost:9000/api/v1/health

# Verificar que la API responde (Health Check Simple)
curl http://localhost:9000/api/v1/health/simple

# Verificar logs
docker-compose -f docker-compose.prod.yml logs -f
```

### 2. Verificar Servicios
```bash
# Estado de contenedores
docker-compose -f docker-compose.prod.yml ps

# Logs de la aplicación
docker-compose -f docker-compose.prod.yml logs app

# Logs de Redis
docker-compose -f docker-compose.prod.yml logs redis
```

## 📊 Monitoreo

### 1. Logs
```bash
# Logs de la aplicación
tail -f storage/logs/laravel.log

# Logs de Nginx
sudo tail -f /var/log/nginx/lucerumrx_access.log
sudo tail -f /var/log/nginx/lucerumrx_error.log

# Logs de Docker
docker-compose -f docker-compose.prod.yml logs -f
```

### 2. Métricas
```bash
# Uso de recursos
docker stats

# Espacio en disco
df -h

# Memoria
free -h
```

## 🔄 Actualizaciones

### 1. Actualización de Código
```bash
# Hacer pull del código actualizado
git pull origin main

# Reconstruir y reiniciar
docker-compose -f docker-compose.prod.yml down
docker-compose -f docker-compose.prod.yml up -d --build

# Ejecutar migraciones si es necesario
docker-compose -f docker-compose.prod.yml exec app php artisan migrate --force
```

### 2. Rollback
```bash
# Volver a versión anterior
git checkout <commit-hash>

# Reconstruir
docker-compose -f docker-compose.prod.yml down
docker-compose -f docker-compose.prod.yml up -d --build
```

## 🛠️ Comandos Útiles

```bash
# Ver estado de servicios
docker-compose -f docker-compose.prod.yml ps

# Ver logs en tiempo real
docker-compose -f docker-compose.prod.yml logs -f

# Reiniciar servicio específico
docker-compose -f docker-compose.prod.yml restart app

# Ejecutar comando en contenedor
docker-compose -f docker-compose.prod.yml exec app php artisan tinker

# Backup de base de datos
docker-compose -f docker-compose.prod.yml exec app php artisan db:backup

# Limpiar cache
docker-compose -f docker-compose.prod.yml exec app php artisan cache:clear
```

## 🔒 Seguridad

### 1. Firewall
```bash
# Configurar UFW
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### 2. SSL/TLS
```bash
# Instalar Certbot
sudo apt install certbot python3-certbot-nginx

# Obtener certificado
sudo certbot --nginx -d lucerumkey.com
```

## 📝 Troubleshooting

### Problemas Comunes

1. **Puerto 9000 ocupado**
   ```bash
   sudo netstat -tlnp | grep :9000
   sudo kill -9 <PID>
   ```

2. **Permisos de storage**
   ```bash
   sudo chown -R www-data:www-data storage/
   sudo chmod -R 755 storage/
   ```

3. **Base de datos no conecta**
   ```bash
   # Verificar endpoint RDS
   nslookup tu-rds-endpoint.region.rds.amazonaws.com
   
   # Verificar grupo de seguridad
   # Asegurar que EC2 puede conectarse a RDS
   ```

4. **Redis no conecta**
   ```bash
   # Verificar que Redis esté corriendo
   docker-compose -f docker-compose.prod.yml logs redis
   
   # Verificar conectividad
   docker-compose -f docker-compose.prod.yml exec app redis-cli ping
   ```

5. **Problemas con SSL/Let's Encrypt**
   ```bash
   # Verificar certificados
   sudo certbot certificates
   
   # Ver logs de Let's Encrypt
   sudo tail -f /var/log/letsencrypt/letsencrypt.log
   
   # Verificar configuración de Nginx
   sudo nginx -t
   
   # Renovar certificados manualmente
   sudo certbot renew --force-renewal
   
   # Verificar que el dominio apunte a la instancia
   nslookup lucerumkey.com
   
   # Verificar puertos abiertos
   sudo netstat -tlnp | grep :443
   sudo netstat -tlnp | grep :80
   ```

## 📞 Soporte

Para problemas técnicos:
1. Revisar logs: `docker-compose -f docker-compose.prod.yml logs`
2. Verificar estado: `docker-compose -f docker-compose.prod.yml ps`
3. Revisar configuración: `nginx -t`
4. Verificar conectividad de red y firewall
