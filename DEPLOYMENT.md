# 🚀 Guía de Despliegue - LucerumRx API

Esta guía te ayudará a desplegar la API de LucerumRx en AWS usando Docker, con PostgreSQL en RDS.

## 📋 Prerrequisitos

- [Docker](https://docs.docker.com/get-docker/) instalado y ejecutándose
- [AWS CLI](https://docs.aws.amazon.com/cli/latest/userguide/getting-started-install.html) configurado
- [PostgreSQL client](https://www.postgresql.org/download/) instalado (para configuración de RDS)
- Cuenta de AWS con permisos para:
  - RDS (PostgreSQL)
  - ECS (Fargate)
  - ECR (Container Registry)
  - Secrets Manager
  - Application Load Balancer
  - VPC y Security Groups

## 🏗️ Arquitectura

```
Internet → ALB → ECS Service → Fargate Tasks → Laravel API
                    ↓
              RDS PostgreSQL
                    ↓
              ElastiCache Redis
```

## 🚀 Despliegue Rápido

### 1. Desarrollo Local

```bash
# Clonar el repositorio
git clone <tu-repositorio>
cd LucerumRx_API

# Configurar variables de entorno
cp .env.docker.dev .env

# Iniciar servicios con Docker Compose
docker-compose up -d

# Ejecutar migraciones
docker-compose exec app php artisan migrate

# Verificar que todo esté funcionando
curl http://localhost/health
```

### 2. Producción en AWS

```bash
# Configurar AWS CLI
aws configure

# Configurar base de datos RDS
./setup-database.sh prod

# Configurar Secrets Manager
./aws/secrets-manager-setup.sh

# Construir y subir imagen a ECR
./deploy-aws.sh prod
```

## 📁 Estructura de Archivos

```
├── Dockerfile                 # Imagen de producción
├── Dockerfile.dev            # Imagen de desarrollo
├── docker-compose.yml        # Desarrollo local
├── docker-compose.prod.yml   # Producción
├── docker/                   # Configuraciones de Docker
│   ├── nginx/               # Configuración de Nginx
│   ├── php/                 # Configuración de PHP
│   ├── supervisor/          # Configuración de Supervisor
│   └── postgres/            # Scripts de PostgreSQL
├── aws/                     # Configuraciones de AWS
│   ├── ecs-task-definition.json
│   ├── ecs-service.json
│   ├── alb-target-group.json
│   └── secrets-manager-setup.sh
├── deploy-aws.sh            # Script de despliegue
├── setup-database.sh        # Configuración de RDS
└── DEPLOYMENT.md            # Esta guía
```

## 🔧 Configuración Detallada

### Variables de Entorno

#### Desarrollo (.env.docker.dev)
```bash
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=lucerumrx_dev
DB_USERNAME=lucerumrx_user
DB_PASSWORD=lucerumrx_password
```

#### Producción (.env.docker.prod)
```bash
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=pgsql
DB_HOST=${DB_HOST}
DB_DATABASE=${DB_DATABASE}
DB_USERNAME=${DB_USERNAME}
DB_PASSWORD=${DB_PASSWORD}
```

### Base de Datos PostgreSQL

#### Configuración RDS
- **Engine**: PostgreSQL 15.4
- **Instance Class**: 
  - Desarrollo: `db.t3.micro`
  - Producción: `db.t3.small`
- **Storage**: 
  - Desarrollo: 20 GB
  - Producción: 100 GB
- **Backup**: 7 días
- **Encryption**: Habilitada

#### Extensiones Instaladas
- `uuid-ossp`: Para generación de UUIDs
- `pg_trgm`: Para búsquedas de texto
- `pg_stat_statements`: Para monitoreo de rendimiento

### Docker

#### Imagen de Desarrollo
- PHP 8.2 con extensiones necesarias
- Hot-reload habilitado
- Debugging habilitado
- Volúmenes montados para desarrollo

#### Imagen de Producción
- PHP 8.2 optimizado
- Nginx + PHP-FPM
- Supervisor para gestión de procesos
- OpCache habilitado
- Optimizaciones de Laravel

### Nginx

#### Configuración de Desarrollo
- Proxy reverso a Laravel
- Headers de seguridad básicos
- Logging detallado

#### Configuración de Producción
- SSL/TLS configurado
- Rate limiting
- Headers de seguridad avanzados
- Compresión Gzip
- Cache de archivos estáticos

## 🚀 Pasos de Despliegue en AWS

### 1. Configurar VPC y Security Groups

```bash
# Crear VPC (si no existe)
aws ec2 create-vpc --cidr-block 10.0.0.0/16

# Crear Security Group para RDS
aws ec2 create-security-group \
    --group-name lucerumrx-rds-sg \
    --description "Security group for RDS PostgreSQL"

# Permitir acceso desde ECS
aws ec2 authorize-security-group-ingress \
    --group-id sg-xxxxxxxxx \
    --protocol tcp \
    --port 5432 \
    --source-group sg-yyyyyyyyy
```

### 2. Crear Cluster ECS

```bash
aws ecs create-cluster \
    --cluster-name lucerumrx-cluster \
    --capacity-providers FARGATE \
    --default-capacity-provider-strategy capacityProvider=FARGATE,weight=1
```

### 3. Crear Repositorio ECR

```bash
aws ecr create-repository \
    --repository-name lucerumrx-api \
    --image-scanning-configuration scanOnPush=true
```

### 4. Configurar Secrets Manager

```bash
# Ejecutar el script de configuración
./aws/secrets-manager-setup.sh
```

### 5. Desplegar Aplicación

```bash
# Configurar variables de entorno
export ECR_REPOSITORY=ACCOUNT_ID.dkr.ecr.REGION.amazonaws.com/lucerumrx-api
export ECS_CLUSTER=lucerumrx-cluster
export ECS_SERVICE=lucerumrx-api-service

# Ejecutar despliegue
./deploy-aws.sh prod
```

## 📊 Monitoreo y Logs

### CloudWatch Logs
- Logs de aplicación: `/ecs/lucerumrx-api`
- Logs de Nginx: `/var/log/nginx/`
- Logs de PHP: `/var/log/php_errors.log`

### Métricas de RDS
- CPU Utilization
- Database Connections
- Read/Write IOPS
- Storage Space

### Health Checks
- Endpoint: `/health`
- Intervalo: 30 segundos
- Timeout: 5 segundos
- Retries: 3

## 🔒 Seguridad

### Headers de Seguridad
- `X-Frame-Options: SAMEORIGIN`
- `X-XSS-Protection: 1; mode=block`
- `X-Content-Type-Options: nosniff`
- `Strict-Transport-Security: max-age=31536000`

### Rate Limiting
- Login: 1 request/segundo
- API: 10 requests/segundo
- Burst: 20 requests

### SSL/TLS
- Protocolos: TLS 1.2, TLS 1.3
- Cipher suites: ECDHE-RSA-AES128-GCM-SHA256, ECDHE-RSA-AES256-GCM-SHA384

## 🚨 Troubleshooting

### Problemas Comunes

#### La aplicación no responde
```bash
# Verificar logs de ECS
aws logs get-log-events \
    --log-group-name /ecs/lucerumrx-api \
    --log-stream-name ecs/lucerumrx-app/ID

# Verificar health check
curl -f https://tu-dominio.com/health
```

#### Error de conexión a la base de datos
```bash
# Verificar security groups
aws ec2 describe-security-groups --group-ids sg-xxxxxxxxx

# Verificar que RDS esté disponible
aws rds describe-db-instances --db-instance-identifier lucerumrx-prod-db
```

#### Imagen no se puede descargar
```bash
# Verificar permisos de ECR
aws ecr get-login-password --region REGION

# Verificar que la imagen existe
aws ecr describe-images --repository-name lucerumrx-api
```

### Comandos Útiles

```bash
# Ver tareas ECS ejecutándose
aws ecs list-tasks --cluster lucerumrx-cluster

# Ver logs de una tarea específica
aws logs tail /ecs/lucerumrx-api --follow

# Reiniciar servicio
aws ecs update-service \
    --cluster lucerumrx-cluster \
    --service lucerumrx-api-service \
    --force-new-deployment
```

## 📈 Escalabilidad

### Auto Scaling
- **CPU Target**: 70%
- **Memory Target**: 80%
- **Min Tasks**: 2
- **Max Tasks**: 10

### Load Balancer
- **Health Check Path**: `/health`
- **Health Check Interval**: 30 segundos
- **Unhealthy Threshold**: 2
- **Healthy Threshold**: 2

## 💰 Costos Estimados

### RDS PostgreSQL
- `db.t3.micro`: ~$15/mes
- `db.t3.small`: ~$30/mes
- Storage: $0.10/GB-mes

### ECS Fargate
- CPU: $0.04048/vCPU-hora
- Memory: $0.004445/GB-hora
- 2 tasks: ~$60-80/mes

### ECR
- Storage: $0.10/GB-mes
- Data Transfer: $0.09/GB

### Total Estimado: $100-150/mes

## 🔄 CI/CD

### GitHub Actions
```yaml
name: Deploy to AWS
on:
  push:
    branches: [main]
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Configure AWS credentials
        uses: aws-actions/configure-aws-credentials@v1
      - name: Deploy to AWS
        run: ./deploy-aws.sh prod
```

## 📞 Soporte

Para problemas o preguntas:
1. Revisar logs en CloudWatch
2. Verificar configuración de security groups
3. Comprobar permisos de IAM
4. Revisar documentación de AWS

## 📚 Recursos Adicionales

- [AWS ECS Documentation](https://docs.aws.amazon.com/ecs/)
- [AWS RDS Documentation](https://docs.aws.amazon.com/rds/)
- [Laravel Deployment Guide](https://laravel.com/docs/deployment)
- [Docker Best Practices](https://docs.docker.com/develop/dev-best-practices/) 