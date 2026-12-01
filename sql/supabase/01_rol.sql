-- 01_rol.sql — Rol de mínimo privilegio para el agente (Semana 4, conexión MCP)
-- Ejecutar en el SQL Editor de Supabase (con el rol dueño/admin), una sola vez.
-- La contraseña NO se escribe en este archivo ni en el repositorio: generá una
-- contraseña nueva (24+ caracteres) al momento de correrlo y usala solo ahí.
-- Origen: consigna Semana 4 — "nada de superusuarios, nada de credenciales en el repo".

-- Rol del agente: puede iniciar sesión, NO puede administrar nada.
CREATE ROLE agente_comentarios
  LOGIN
  PASSWORD 'REEMPLAZAR_AL_EJECUTAR'
  NOSUPERUSER
  NOCREATEDB
  NOCREATEROLE
  NOREPLICATION
  NOBYPASSRLS;

-- Uso del esquema de la app sin permisos por defecto de PUBLIC.
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO agente_comentarios;

-- Lectura: lo que el agente necesita para consultar el esquema (consigna: paso 3 y 5).
GRANT SELECT ON ALL TABLES IN SCHEMA public TO agente_comentarios;

-- Futuras tablas heredan el SELECT automáticamente (evita olvidos al crear tablas).
ALTER DEFAULT PRIVILEGES IN SCHEMA public
  GRANT SELECT ON TABLES TO agente_comentarios;

-- Escrituras: bloqueadas de fábrica. Se conceden explícitamente recién cuando
-- la app apunte a Supabase (F-COM-001, F-COM-002, F-RES-001), con aprobación humana.
-- Para activarlas, descomentar y correr con aprobación:
-- GRANT INSERT, UPDATE ON TABLE comentarios, respuestas TO agente_comentarios;
-- GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO agente_comentarios;
