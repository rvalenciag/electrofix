-- ELECTROFIX | 00 - CREACION DE LA BASE DE DATOS
-- Ejecutar conectado a la base de datos "postgres" (o a otra distinta de electrofix_db).
-- CREATE DATABASE no puede ejecutarse dentro de BEGIN / COMMIT.
-- Despues, conectarse a electrofix_db y ejecutar 01_esquema_electrofix_db.sql.

CREATE DATABASE electrofix_db
    WITH ENCODING = 'UTF8';
