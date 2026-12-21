-- Rôle PostgreSQL de l'application (RG-SEC-09, T-05).
--
-- Le propriétaire du schéma (POSTGRES_USER) crée les tables par les migrations.
-- L'API se connecte avec stockpilot_app, qui ne peut que lire et écrire des données :
-- ni créer, ni modifier, ni supprimer de table. Les migrations retirent ensuite
-- UPDATE et DELETE sur les tables immuables (mouvement, transfert, journal_audit).
--
-- Exécuté par le propriétaire sur chaque base, à chaque « make db » : idempotent.
-- Usage : psql -v app_password=... -d <base> -f roles.sql

SELECT format('CREATE ROLE stockpilot_app LOGIN PASSWORD %L', :'app_password')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'stockpilot_app') \gexec

ALTER ROLE stockpilot_app WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'app_password';

SELECT format('GRANT CONNECT ON DATABASE %I TO stockpilot_app', current_database()) \gexec

GRANT USAGE ON SCHEMA public TO stockpilot_app;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;

-- Droits sur les tables et séquences créées ensuite par le propriétaire (les migrations)
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO stockpilot_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO stockpilot_app;
