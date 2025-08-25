-- Crear base de datos si no existe
SELECT 'CREATE DATABASE lucerumrx_dev'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'lucerumrx_dev')\gexec

-- Conectar a la base de datos
\c lucerumrx_dev;

-- Crear extensiones necesarias
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

-- Crear índices para mejorar el rendimiento
-- Estos se pueden ajustar según las consultas más frecuentes de tu aplicación

-- Configurar parámetros de rendimiento
ALTER SYSTEM SET shared_preload_libraries = 'pg_stat_statements';
ALTER SYSTEM SET pg_stat_statements.track = 'all';
ALTER SYSTEM SET log_statement = 'all';
ALTER SYSTEM SET log_min_duration_statement = 1000;

-- Recargar configuración
SELECT pg_reload_conf(); 