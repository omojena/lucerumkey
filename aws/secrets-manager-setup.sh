#!/bin/bash

# Script para configurar AWS Secrets Manager
# Uso: ./secrets-manager-setup.sh

set -e

AWS_REGION=${AWS_REGION:-us-east-1}
ACCOUNT_ID=$(aws sts get-caller-identity --query Account --output text)

echo "🔐 Configurando AWS Secrets Manager para LucerumRx API..."

# Verificar que AWS CLI esté configurado
if ! command -v aws &> /dev/null; then
    echo "❌ AWS CLI no está instalado. Por favor instálalo primero."
    exit 1
fi

# Función para crear un secreto
create_secret() {
    local secret_name=$1
    local secret_value=$2
    local description=$3
    
    echo "📝 Creando secreto: $secret_name"
    
    # Verificar si el secreto ya existe
    if aws secretsmanager describe-secret --secret-id $secret_name --region $AWS_REGION &> /dev/null; then
        echo "✅ El secreto $secret_name ya existe"
    else
        # Crear el secreto
        aws secretsmanager create-secret \
            --name $secret_name \
            --description "$description" \
            --secret-string "$secret_value" \
            --region $AWS_REGION
        
        echo "✅ Secreto $secret_name creado exitosamente"
    fi
}

# Generar claves secretas
echo "🔑 Generando claves secretas..."

# Generar APP_KEY para Laravel
APP_KEY=$(openssl rand -base64 32)
APP_KEY="base64:$APP_KEY"

# Generar JWT_SECRET
JWT_SECRET=$(openssl rand -base64 64)

# Generar contraseña de base de datos
DB_PASSWORD=$(openssl rand -base64 32)

echo "📋 Creando secretos en AWS Secrets Manager..."

# Crear secretos para la base de datos
create_secret "lucerumrx/db-host" "lucerumrx-prod-db.xxxxxxxxx.REGION.rds.amazonaws.com" "Host de la base de datos PostgreSQL"
create_secret "lucerumrx/db-name" "lucerumrx_prod" "Nombre de la base de datos"
create_secret "lucerumrx/db-user" "lucerumrx_user" "Usuario de la base de datos"
create_secret "lucerumrx/db-password" "$DB_PASSWORD" "Contraseña de la base de datos"

# Crear secretos para la aplicación
create_secret "lucerumrx/app-key" "$APP_KEY" "Clave de aplicación Laravel"
create_secret "lucerumrx/jwt-secret" "$JWT_SECRET" "Clave secreta para JWT"

# Crear secreto para Redis
create_secret "lucerumrx/redis-password" "$(openssl rand -base64 32)" "Contraseña de Redis"

echo ""
echo "✅ Todos los secretos han sido creados exitosamente!"
echo ""
echo "📋 Resumen de secretos creados:"
echo "   Base de datos:"
echo "     - lucerumrx/db-host"
echo "     - lucerumrx/db-name"
echo "     - lucerumrx/db-user"
echo "     - lucerumrx/db-password"
echo "   Aplicación:"
echo "     - lucerumrx/app-key"
echo "     - lucerumrx/jwt-secret"
echo "   Redis:"
echo "     - lucerumrx/redis-password"
echo ""
echo "🔧 Para usar estos secretos en ECS, asegúrate de que tu task definition"
echo "   tenga la configuración correcta en la sección 'secrets'."
echo ""
echo "⚠️ IMPORTANTE: Guarda estas credenciales en un lugar seguro!"
echo "   APP_KEY: $APP_KEY"
echo "   JWT_SECRET: $JWT_SECRET"
echo "   DB_PASSWORD: $DB_PASSWORD" 