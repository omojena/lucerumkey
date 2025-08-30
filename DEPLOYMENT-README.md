# 🚀 LucerumRx API - Configuración de Despliegue

## 📋 Resumen de Configuraciones Incluidas

### ✅ Archivos Docker
- **Dockerfile**: Configuración para imagen PHP 8.2 con servidor built-in
- **docker-compose.prod.yml**: Orquestación de contenedores (app, redis, queue)

### ✅ Configuraciones de Entorno
- **.env.production**: Configuración de producción con Redis configurado para Docker
- **.env.example**: Plantilla de configuración
- **.env.testing**: Configuración para testing

### ✅ Scripts de Despliegue
- **deploy.sh**: Script principal de despliegue
- **generate-ssl.sh**: Generador de certificados SSL con Let's Encrypt
- **push-to-github.sh**: Script para subir código a GitHub
- **setup-letsencrypt.sh**: Configuración inicial de SSL
- **renew-ssl.sh**: Renovación automática de certificados

### ✅ Configuraciones de Servicios
- **docker/php/php.ini**: Configuración personalizada de PHP
- **docker/supervisor/supervisord.conf**: Configuración de Supervisor para procesos
- **nginx-lucerumrx.conf**: Configuración de Nginx (referencia)
- **nginx-current-config.conf**: Configuración actual de Nginx en uso

### ✅ Configuraciones Clave

#### Redis (Docker)
```env
REDIS_HOST=lucerumrx_redis
REDIS_PASSWORD=null
REDIS_PORT=6379
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

#### Contenedores Docker
- **lucerumrx_app**: Aplicación principal (puerto 9000)
- **lucerumrx_redis**: Base de datos Redis
- **lucerumrx_queue**: Worker para colas de Laravel

## 🌐 Estado Actual del Sistema

### URLs Disponibles
- **HTTP**: http://44.210.193.158 (funcionando ✅)
- **Aplicación directa**: http://44.210.193.158:9000 (funcionando ✅)

### Servicios Activos
- ✅ Nginx (proxy reverso con SSL)
- ✅ Docker containers (app, redis, queue)
- ✅ Laravel API (respondiendo HTTP 200)

## 🔧 Comandos de Despliegue

### Iniciar Contenedores
```bash
docker-compose -f docker-compose.prod.yml up -d
```

### Rebuild Contenedores
```bash
docker-compose -f docker-compose.prod.yml build --no-cache
docker-compose -f docker-compose.prod.yml up -d
```

### Generar SSL (cuando DNS esté configurado)
```bash
./generate-ssl.sh
```

### Push a GitHub
```bash
./push-to-github.sh
```

## 🔑 Configuración SSH para GitHub
```
Host: github.com
Repo: git@github.com:Yansel93/LucerumRx_API.git
Branch: release
Key: ~/.ssh/id_ed25519_lucerumrx
```

## 📝 Notas Importantes

1. **Redis está correctamente configurado** para usar el nombre del servicio Docker
2. **Nginx está configurado** como proxy reverso sin SSL (HTTP)
3. **Todos los scripts de despliegue** están incluidos en el proyecto
4. **Las configuraciones PHP y Supervisor** están en el directorio docker/
5. **El proyecto está listo** para ser desplegado en cualquier servidor

## 🚨 Para Desplegar en Otro Servidor

1. Clonar repositorio: `git clone git@github.com:Yansel93/LucerumRx_API.git`
2. Cambiar a rama release: `git checkout release`
3. Ejecutar: `./deploy.sh`
4. Configurar Nginx según `nginx-current-config.conf`
5. Opcional: Configurar SSL con `./generate-ssl.sh`

---
**Fecha de última actualización**: 2025-08-30
**Servidor**: 44.210.193.158
**Estado**: ✅ Funcionando
