#!/bin/bash

# Script para configurar la base de datos PostgreSQL en AWS RDS
# Uso: ./setup-database.sh [dev|prod]

set -e

ENVIRONMENT=${1:-prod}
AWS_REGION=${AWS_REGION:-us-east-1}

echo "🗄️ Configurando base de datos PostgreSQL para entorno: $ENVIRONMENT"

# Verificar que AWS CLI esté configurado
if ! command -v aws &> /dev/null; then
    echo "❌ AWS CLI no está instalado. Por favor instálalo primero."
    exit 1
fi

# Verificar que psql esté instalado
if ! command -v psql &> /dev/null; then
    echo "❌ PostgreSQL client (psql) no está instalado. Por favor instálalo primero."
    exit 1
fi

# Configuración según el entorno
if [ "$ENVIRONMENT" = "dev" ]; then
    DB_INSTANCE_IDENTIFIER="lucerumrx-dev-db"
    DB_NAME="lucerumrx_dev"
    DB_USERNAME="lucerumrx_user"
    DB_PASSWORD="lucerumrx_password"
    DB_INSTANCE_CLASS="db.t3.micro"
    ALLOCATED_STORAGE=20
else
    DB_INSTANCE_IDENTIFIER="lucerumrx-prod-db"
    DB_NAME="lucerumrx_prod"
    DB_USERNAME="lucerumrx_user"
    DB_PASSWORD="lucerumrx_password"
    DB_INSTANCE_CLASS="db.t3.small"
    ALLOCATED_STORAGE=100
fi

echo "🔍 Verificando si la instancia RDS ya existe..."

# Verificar si la instancia ya existe
if aws rds describe-db-instances \
    --db-instance-identifier $DB_INSTANCE_IDENTIFIER \
    --region $AWS_REGION &> /dev/null; then
    
    echo "✅ La instancia RDS ya existe: $DB_INSTANCE_IDENTIFIER"
    
    # Obtener el endpoint
    DB_ENDPOINT=$(aws rds describe-db-instances \
        --db-instance-identifier $DB_INSTANCE_IDENTIFIER \
        --region $AWS_REGION \
        --query 'DBInstances[0].Endpoint.Address' \
        --output text)
    
    echo "📍 Endpoint de la base de datos: $DB_ENDPOINT"
    
else
    echo "🏗️ Creando nueva instancia RDS..."
    
    # Crear la instancia RDS
    aws rds create-db-instance \
        --db-instance-identifier $DB_INSTANCE_IDENTIFIER \
        --db-instance-class $DB_INSTANCE_CLASS \
        --engine postgres \
        --engine-version 15.4 \
        --master-username $DB_USERNAME \
        --master-user-password $DB_PASSWORD \
        --allocated-storage $ALLOCATED_STORAGE \
        --storage-type gp2 \
        --storage-encrypted \
        --vpc-security-group-ids sg-xxxxxxxxx \
        --db-subnet-group-name default \
        --backup-retention-period 7 \
        --preferred-backup-window "03:00-04:00" \
        --preferred-maintenance-window "sun:04:00-sun:05:00" \
        --region $AWS_REGION
    
    echo "⏳ Instancia RDS creada. Esperando a que esté disponible..."
    
    # Esperar a que la instancia esté disponible
    aws rds wait db-instance-available \
        --db-instance-identifier $DB_INSTANCE_IDENTIFIER \
        --region $AWS_REGION
    
    # Obtener el endpoint
    DB_ENDPOINT=$(aws rds describe-db-instances \
        --db-instance-identifier $DB_INSTANCE_IDENTIFIER \
        --region $AWS_REGION \
        --query 'DBInstances[0].Endpoint.Address' \
        --output text)
    
    echo "✅ Instancia RDS creada exitosamente"
    echo "📍 Endpoint de la base de datos: $DB_ENDPOINT"
fi

# Crear la base de datos si no existe
echo "🔍 Verificando si la base de datos existe..."

# Conectar y crear la base de datos
PGPASSWORD=$DB_PASSWORD psql -h $DB_ENDPOINT -U $DB_USERNAME -d postgres -c "
SELECT 'CREATE DATABASE $DB_NAME'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '$DB_NAME')\gexec
" 2>/dev/null || echo "⚠️ No se pudo conectar a la base de datos. Asegúrate de que el security group permita conexiones desde tu IP."

echo "✅ Configuración de base de datos completada!"
echo ""
echo "📋 Resumen de la configuración:"
echo "   Entorno: $ENVIRONMENT"
echo "   Instancia RDS: $DB_INSTANCE_IDENTIFIER"
echo "   Endpoint: $DB_ENDPOINT"
echo "   Base de datos: $DB_NAME"
echo "   Usuario: $DB_USERNAME"
echo ""
echo "🔧 Variables de entorno para tu aplicación:"
echo "   DB_HOST=$DB_ENDPOINT"
echo "   DB_PORT=5432"
echo "   DB_DATABASE=$DB_NAME"
echo "   DB_USERNAME=$DB_USERNAME"
echo "   DB_PASSWORD=$DB_PASSWORD" 