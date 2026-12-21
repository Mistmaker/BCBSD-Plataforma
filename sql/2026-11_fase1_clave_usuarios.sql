-- =============================================================================
-- Fase 1 - Contraseñas de usuarios con password_hash (bcrypt)
-- Base: db_kaipi
--
-- par_usuario.clave era character(25) y guardaba la contraseña en base64
-- (reversible = texto plano). Un hash bcrypt ocupa 60 caracteres.
--
-- Efecto: mientras esta migración no se ejecute, el sistema sigue guardando en
-- el formato anterior (no se rompe nada). Una vez ejecutada:
--   * las claves nuevas o cambiadas se guardan como hash;
--   * cada usuario existente se convierte a hash la próxima vez que inicia sesión.
--
-- Es segura de ejecutar en caliente y más de una vez. Hacer respaldo antes.
-- =============================================================================

BEGIN;

-- character(n) rellena con espacios; varchar conserva el valor exacto.
ALTER TABLE public.par_usuario
    ALTER COLUMN clave TYPE varchar(255) USING rtrim(clave);

COMMIT;

-- Seguimiento: cuántos usuarios faltan por migrar (deben iniciar sesión una vez)
-- SELECT count(*) FILTER (WHERE clave LIKE '$2y$%')     AS con_hash,
--        count(*) FILTER (WHERE clave NOT LIKE '$2y$%') AS pendientes
--   FROM public.par_usuario;
--
-- Opcional, cuando ya casi todos hayan migrado: obligar a los pendientes a
-- restablecer su clave (un administrador les asigna una nueva).
