# Makefile para LucerumRx API
# Uso: make <comando>

.PHONY: help install dev prod build clean test migrate seed logs shell

# Variables
DOCKER_COMPOSE_DEV = docker-compose -f docker-compose.yml
DOCKER_COMPOSE_PROD = docker-compose -f docker-compose.prod.yml
PHP_ARTISAN = docker-compose exec app php artisan

# Comando por defecto
help:
	@echo "🚀 Comandos disponibles para LucerumRx API:"
	@echo ""
	@echo "📦 Desarrollo:"
	@echo "  make install    - Instalar dependencias de Composer"
	@echo "  make dev        - Iniciar entorno de desarrollo"
	@echo "  make dev-stop   - Detener entorno de desarrollo"
	@echo "  make dev-restart- Restart entorno de desarrollo"
	@echo ""
	@echo "🏭 Producción:"
	@echo "  make prod       - Iniciar entorno de producción"
	@echo "  make prod-stop  - Detener entorno de producción"
	@echo "  make build      - Construir imagen de producción"
	@echo ""
	@echo "🗄️ Base de datos:"
	@echo "  make migrate    - Ejecutar migraciones"
	@echo "  make seed       - Ejecutar seeders"
	@echo "  make db-fresh   - Recrear base de datos"
	@echo ""
	@echo "🔧 Utilidades:"
	@echo "  make logs       - Ver logs de la aplicación"
	@echo "  make shell      - Acceder al shell del contenedor"
	@echo "  make test       - Ejecutar tests"
	@echo "  make clean      - Limpiar contenedores e imágenes"
	@echo "  make cache      - Limpiar cache de Laravel"
	@echo ""
	@echo "☁️ AWS:"
	@echo "  make aws-setup  - Configurar infraestructura en AWS"
	@echo "  make aws-deploy - Desplegar en AWS"
	@echo "  make aws-destroy- Destruir infraestructura en AWS"

# Instalación de dependencias
install:
	@echo "📦 Instalando dependencias de Composer..."
	composer install

# Desarrollo
dev:
	@echo "🚀 Iniciando entorno de desarrollo..."
	$(DOCKER_COMPOSE_DEV) up -d
	@echo "✅ Entorno de desarrollo iniciado en http://localhost:8000"

dev-stop:
	@echo "🛑 Deteniendo entorno de desarrollo..."
	$(DOCKER_COMPOSE_DEV) down

dev-restart:
	@echo "🔄 Reiniciando entorno de desarrollo..."
	$(DOCKER_COMPOSE_DEV) restart

# Producción
prod:
	@echo "🏭 Iniciando entorno de producción..."
	$(DOCKER_COMPOSE_PROD) up -d
	@echo "✅ Entorno de producción iniciado"

prod-stop:
	@echo "🛑 Deteniendo entorno de producción..."
	$(DOCKER_COMPOSE_PROD) down

build:
	@echo "🏗️ Construyendo imagen de producción..."
	docker build -f Dockerfile -t lucerumrx-api:latest .

# Base de datos
migrate:
	@echo "🗄️ Ejecutando migraciones..."
	$(PHP_ARTISAN) migrate

seed:
	@echo "🌱 Ejecutando seeders..."
	$(PHP_ARTISAN) db:seed

db-fresh:
	@echo "🗑️ Recreando base de datos..."
	$(PHP_ARTISAN) migrate:fresh --seed

# Utilidades
logs:
	@echo "📋 Mostrando logs de la aplicación..."
	$(DOCKER_COMPOSE_DEV) logs -f app

shell:
	@echo "🐚 Accediendo al shell del contenedor..."
	$(DOCKER_COMPOSE_DEV) exec app sh

test:
	@echo "🧪 Ejecutando tests..."
	$(PHP_ARTISAN) test

clean:
	@echo "🧹 Limpiando contenedores e imágenes..."
	docker system prune -f
	docker volume prune -f

cache:
	@echo "🗑️ Limpiando cache de Laravel..."
	$(PHP_ARTISAN) cache:clear
	$(PHP_ARTISAN) config:clear
	$(PHP_ARTISAN) route:clear
	$(PHP_ARTISAN) view:clear

# AWS
aws-setup:
	@echo "☁️ Configurando infraestructura en AWS..."
	@echo "📋 Asegúrate de tener AWS CLI configurado"
	@echo "🔧 Ejecutando setup de base de datos..."
	./setup-database.sh prod
	@echo "🔐 Configurando Secrets Manager..."
	./aws/secrets-manager-setup.sh
	@echo "✅ Configuración de AWS completada"

aws-deploy:
	@echo "🚀 Desplegando en AWS..."
	./deploy-aws.sh prod

aws-destroy:
	@echo "💥 Destruyendo infraestructura en AWS..."
	@echo "⚠️  Esto eliminará TODOS los recursos de AWS"
	@read -p "¿Estás seguro? [y/N] " -n 1 -r; \
	if [[ $$REPLY =~ ^[Yy]$$ ]]; then \
		cd terraform && terraform destroy -auto-approve; \
	fi

# Terraform
tf-init:
	@echo "🔧 Inicializando Terraform..."
	cd terraform && terraform init

tf-plan:
	@echo "📋 Planificando cambios de Terraform..."
	cd terraform && terraform plan

tf-apply:
	@echo "🚀 Aplicando cambios de Terraform..."
	cd terraform && terraform apply -auto-approve

tf-destroy:
	@echo "💥 Destruyendo infraestructura con Terraform..."
	cd terraform && terraform destroy -auto-approve

# Monitoreo
status:
	@echo "📊 Estado de los servicios:"
	$(DOCKER_COMPOSE_DEV) ps

health:
	@echo "🏥 Verificando salud de la aplicación..."
	curl -f http://localhost/health || echo "❌ Health check falló"

# Backup
backup:
	@echo "💾 Creando backup de la base de datos..."
	$(DOCKER_COMPOSE_DEV) exec postgres pg_dump -U lucerumrx_user lucerumrx_dev > backup_$(shell date +%Y%m%d_%H%M%S).sql

# Restore
restore:
	@echo "📥 Restaurando backup de la base de datos..."
	@echo "📋 Archivos de backup disponibles:"
	@ls -la *.sql
	@read -p "Ingresa el nombre del archivo a restaurar: " file; \
	$(DOCKER_COMPOSE_DEV) exec -T postgres psql -U lucerumrx_user lucerumrx_dev < $$file 