#!/bin/bash

# Script de despliegue para AWS
# Uso: ./deploy-aws.sh [dev|prod]

set -e

ENVIRONMENT=${1:-prod}
AWS_REGION=${AWS_REGION:-us-east-1}
ECR_REPOSITORY=${ECR_REPOSITORY:-lucerumrx-api}
ECR_TAG=${ECR_TAG:-latest}

echo "🚀 Iniciando despliegue en AWS para entorno: $ENVIRONMENT"

# Verificar que AWS CLI esté configurado
if ! command -v aws &> /dev/null; then
    echo "❌ AWS CLI no está instalado. Por favor instálalo primero."
    exit 1
fi

# Verificar que Docker esté ejecutándose
if ! docker info &> /dev/null; then
    echo "❌ Docker no está ejecutándose. Por favor inicia Docker."
    exit 1
fi

# Login a ECR
echo "🔐 Iniciando sesión en Amazon ECR..."
aws ecr get-login-password --region $AWS_REGION | docker login --username AWS --password-stdin $ECR_REPOSITORY

# Construir imagen Docker
echo "🏗️ Construyendo imagen Docker..."
if [ "$ENVIRONMENT" = "dev" ]; then
    docker build -f Dockerfile.dev -t $ECR_REPOSITORY:$ECR_TAG .
else
    docker build -f Dockerfile -t $ECR_REPOSITORY:$ECR_TAG .
fi

# Etiquetar imagen para ECR
docker tag $ECR_REPOSITORY:$ECR_TAG $ECR_REPOSITORY:$ECR_TAG

# Subir imagen a ECR
echo "📤 Subiendo imagen a Amazon ECR..."
docker push $ECR_REPOSITORY:$ECR_TAG

echo "✅ Imagen subida exitosamente a ECR"

# Desplegar en ECS (si tienes un cluster configurado)
if [ ! -z "$ECS_CLUSTER" ] && [ ! -z "$ECS_SERVICE" ]; then
    echo "🚀 Desplegando en ECS..."
    
    # Actualizar el servicio ECS
    aws ecs update-service \
        --cluster $ECS_CLUSTER \
        --service $ECS_SERVICE \
        --force-new-deployment \
        --region $AWS_REGION
    
    echo "✅ Servicio ECS actualizado. El despliegue está en progreso..."
    
    # Esperar a que el despliegue se complete
    echo "⏳ Esperando a que el despliegue se complete..."
    aws ecs wait services-stable \
        --cluster $ECS_CLUSTER \
        --services $ECS_SERVICE \
        --region $AWS_REGION
    
    echo "🎉 Despliegue completado exitosamente!"
else
    echo "ℹ️ Para desplegar en ECS, configura las variables ECS_CLUSTER y ECS_SERVICE"
fi

echo "🏁 Despliegue finalizado!" 