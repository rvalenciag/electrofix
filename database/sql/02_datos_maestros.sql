-- ElectroFix - Datos maestros de prueba
-- Ejecutar despues de 01_esquema_electrofix_db.sql.
-- Solo para desarrollo. Todas las contrasenas: test123.

BEGIN;

-- 01. USUARIOS
LOCK TABLE usuario IN ACCESS EXCLUSIVE MODE;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM usuario WHERE id >= 11) THEN
        RAISE EXCEPTION 'Ya existen usuarios con id >= 11; revise los datos antes de ejecutar este archivo';
    END IF;
END;
$$;

ALTER TABLE usuario ALTER COLUMN id RESTART WITH 11;

-- El trigger genera CLI-351010 en adelante y PER- para el personal.
INSERT INTO usuario (nombres, apellidos, correo, contrasena, estado, rol, telefono)
VALUES
    ('Gabriel Andrés', 'Vargas Rojas', 'cliente01@electrofix.test', '$2y$12$hLcIdSY1NGWh21zgE0lTAOwdQxxoUpAdh6uh.hBTjAsqIdPLxlxR.', 1, 'CLIENTE', NULL),
    ('María Fernanda', 'Mendoza López', 'cliente02@electrofix.test', '$2y$12$DcxmLLu8Mu7zmPltp9SWpO/uuvuLQj9d4O4Sk4W5na4tqb8B26pdO', 1, 'CLIENTE', NULL),
    ('Diego Alejandro', 'Salazar Peña', 'cliente03@electrofix.test', '$2y$12$Xq0Ujsnf3crMX649.0X4Q.Fes4HmsiU57updjS4rMJDVBZSBGvVO.', 1, 'CLIENTE', NULL),
    ('Valeria', 'Flores Quiroga', 'cliente04@electrofix.test', '$2y$12$DksK5bRFqsss8L5DT0MUzuvnxvw5f6R9oYfo2fN9a46TbN1jeOO8i', 1, 'CLIENTE', NULL),
    ('Santiago', 'Rivero Suárez', 'cliente05@electrofix.test', '$2y$12$wRR.NAreEgz1c1EcE8OrWe3QYg44Qv4qZ3K7p76vP/K9MjRR.ioKK', 1, 'CLIENTE', NULL),
    ('Camila Alejandra', 'Molina Castro', 'cliente06@electrofix.test', '$2y$12$1u4mUm9WFY.ggdE1HU3HXOGnveDE3jcHKvk/KC0IL5Qr.hYWmPRMy', 1, 'CLIENTE', NULL),
    ('Luis Fernando', 'Roca Méndez', 'cliente07@electrofix.test', '$2y$12$SmYuW8BGWT40GWmUFW6bXuqYgOY2PhS1zWe5wi7jdV5cET9xsxJge', 1, 'CLIENTE', NULL),
    ('Andrea Nicole', 'Vaca Ortiz', 'cliente08@electrofix.test', '$2y$12$7xzKde8PnXWRpAmIjBNI3OvOvvF5X2VqcfoQvVhqPTIS0A4UTL6ji', 1, 'CLIENTE', NULL),
    ('José Antonio', 'Gutiérrez Ríos', 'cliente09@electrofix.test', '$2y$12$tQ9XRLcgR2rW.M7ZBQkVDuHwJyDVvmnvVnZ9qLEoq7eKCmJRF6cSO', 1, 'CLIENTE', NULL),
    ('Daniela', 'Paz Romero', 'cliente10@electrofix.test', '$2y$12$0aYFfOWtsOTH/ldSXUTLne79J3zs2K2oPdLOFZFzuXNs/rdq1zlGy', 1, 'CLIENTE', NULL),
    ('Miguel Ángel', 'Morales Arce', 'cliente11@electrofix.test', '$2y$12$5AOpzX3NhDrAKS75PYonLO5zAYRb/4R2UXAZ9It/eocQPjnKda2dC', 1, 'CLIENTE', NULL),
    ('Lucía', 'Soto Vargas', 'cliente12@electrofix.test', '$2y$12$.Mm8wp1l90bHcmEhCXQV8eFvwQ9m/Zj/G/To8nHuZXF/OEODMlzWm', 1, 'CLIENTE', NULL),
    ('Carlos Eduardo', 'Lima Cabrera', 'cliente13@electrofix.test', '$2y$12$mwqy1fEYePMtYLIvJ3WPGelc5KTNMuVsvOgvoyKV1QBrHISD0WOSO', 1, 'CLIENTE', NULL),
    ('Natalia', 'Paredes León', 'cliente14@electrofix.test', '$2y$12$EFYsnWXa94KA5YjT3zb30ueMU.Sr7klYEq2khS3F7koTnhXLVjLo2', 1, 'CLIENTE', NULL),
    ('Javier', 'Rojas Becerra', 'cliente15@electrofix.test', '$2y$12$vt/dJgqPHCD4UtDPIPOQd.w0DyxSf38meaxKKHf2gpJWREg4Tocgi', 1, 'CLIENTE', NULL),
    ('Sofía', 'Villarroel Torres', 'cliente16@electrofix.test', '$2y$12$/quKTU01dzSbbYC1dXVnJeHWVN3cL6jgwo.fUDWBoPQ741iTJYHqC', 1, 'CLIENTE', NULL),
    ('Pablo', 'Suárez Ayala', 'cliente17@electrofix.test', '$2y$12$oqmRekPPtmibtzcWf9SnveOSAcvhNEn/POOblCRYSjKd5TXkJWpZe', 1, 'CLIENTE', NULL),
    ('Paola Andrea', 'Céspedes Durán', 'cliente18@electrofix.test', '$2y$12$M5mMgUjOVAhCyS9878iW5.3o3uDnAe.X2kKeols3Iud64r/RP3D/i', 1, 'CLIENTE', NULL),
    ('Marco Antonio', 'López Romero', 'cliente19@electrofix.test', '$2y$12$4bBiO5hIyZftt31u6gVy0uAsHAPDgkMBnC7dZ8L3GLaSgy.8TU4Gm', 1, 'CLIENTE', NULL),
    ('Adriana', 'Guzmán Serrano', 'cliente20@electrofix.test', '$2y$12$wJS/vcqO6Zj/J3wCHbR/.OVSt9M/nEuYaYaU4IGmZ9n5eJC88ZMsW', 1, 'CLIENTE', NULL),
    ('David', 'Méndez Flores', 'cliente21@electrofix.test', '$2y$12$xLie2gYZPsD99Fk1.24lmO1BnMIN3J4iYTj9Fv/vJObnN1D43oUVe', 1, 'CLIENTE', NULL),
    ('Isabel', 'Castro Roca', 'cliente22@electrofix.test', '$2y$12$uTS/1j.I8KTIQMMW48YZr.MNZXotPaDFUSueFUCpgfPvRLYeKWGyS', 1, 'CLIENTE', NULL),
    ('Cristian', 'Ortiz Molina', 'cliente23@electrofix.test', '$2y$12$xRYQ63wFBAJmyj2MY8jW6.5wP9cWBaTff75KSdp8/v43vRS6QMyeG', 1, 'CLIENTE', NULL),
    ('Melanie', 'Añez Rojas', 'cliente24@electrofix.test', '$2y$12$2dUtFXXB5cA2sqoT07mN7.82YRGvyfmUG.oZKXgmOjCsnJq.lLGUS', 1, 'CLIENTE', NULL),
    ('Sebastián', 'Vela Aguilar', 'cliente25@electrofix.test', '$2y$12$CpehbsYFlmCs6gL9k9RVl.9fTXh4yYlQ4QwNrbOAUu.6MwOAUT7xi', 1, 'CLIENTE', NULL),
    ('Carolina', 'Aguilera Paz', 'cliente26@electrofix.test', '$2y$12$SJobUo97pKUJGR/wy9lgdeoRsxn/jnvTJn/sKfKs6wP/PpLkimH3G', 1, 'CLIENTE', NULL),
    ('Rodrigo', 'Peña Vaca', 'cliente27@electrofix.test', '$2y$12$6OxuCdfwQWAOdgXmFg3Z.OAUHzlf01IPaLsLX/kC4tFIUSlfnnTOm', 1, 'CLIENTE', NULL),
    ('Elena', 'Navarro Silva', 'cliente28@electrofix.test', '$2y$12$t1NSZ7d3bWUx6lBHxiq/Ie4knBxrkv1fwDhQ.Hk/Qv8GNaIiDU3Ce', 1, 'CLIENTE', NULL),
    ('Nicolás', 'Reyes Pardo', 'cliente29@electrofix.test', '$2y$12$pNcUCZqDNAde4.VdpTlZyeK7NZhH3aJ9SREzcjywNjUMLyjL2xr8y', 0, 'CLIENTE', NULL),
    ('Mónica', 'Ríos Peralta', 'cliente30@electrofix.test', '$2y$12$4JDf9csEBghCnSqltcTXBOd9DEpqvgkMW4g.reiYbW2hZ9TWISEa2', 0, 'CLIENTE', NULL);

INSERT INTO usuario (nombres, apellidos, correo, contrasena, estado, rol, telefono)
VALUES
    ('Alejandro', 'Herrera Flores', 'admin01@electrofix.test', '$2y$12$117DN7CUG48/BwOupbWs5uGYpSx6Tc97rVY9Fv2O00qZtgxqONVd.', 1, 'ADMINISTRADOR', NULL),
    ('Patricia', 'Mendoza Salas', 'admin02@electrofix.test', '$2y$12$QPq6Fu7cMSf8DSgnbtSoZOzGNDmgosh09TITA9xb/XD8j2S17nAKG', 1, 'ADMINISTRADOR', NULL),
    ('Fernando', 'Arias Cruz', 'vendedor01@electrofix.test', '$2y$12$g7gy.O5vT2Q6tmaW0riYqOmwwqosTbySTJOcxiYeQZ.PpqKB.lxyG', 1, 'VENDEDOR', NULL),
    ('Claudia', 'Sánchez Rojas', 'vendedor02@electrofix.test', '$2y$12$IuHAG3fGunPH5YAKvaLWE.ObDz.5FMAKkesoRWtystaYkbxuxBfJS', 1, 'VENDEDOR', NULL),
    ('Andrés', 'Molina Vargas', 'vendedor03@electrofix.test', '$2y$12$Fz.UAByYn8SMeugGGkU6AOm0HNmo4qSglXqnQpeuHD1ySG0GCiTrG', 1, 'VENDEDOR', NULL),
    ('Gabriela', 'Romero Ortiz', 'vendedor04@electrofix.test', '$2y$12$vbjNgRYNKSdZBUzDcz0sJOHqa1yGHC/JnvqwJzR441toImqgipGye', 0, 'VENDEDOR', NULL);

-- 02. MARCAS
INSERT INTO marca (nombre)
VALUES
    ('Samsung'),
    ('Apple'),
    ('Xiaomi'),
    ('Motorola'),
    ('Honor'),
    ('Huawei'),
    ('OPPO'),
    ('Realme'),
    ('Vivo'),
    ('Tecno'),
    ('Infinix'),
    ('Nokia'),
    ('RELIFE'),
    ('Mechanic'),
    ('Sunshine'),
    ('JCID'),
    ('QianLi'),
    ('YIHUA'),
    ('QUICK'),
    ('ATTEN'),
    ('Sugon'),
    ('BAKU'),
    ('UNI-T'),
    ('MaAnt'),
    ('Genérica')
ON CONFLICT DO NOTHING;

-- 03. CATEGORIAS PRINCIPALES
INSERT INTO categoria_producto (nombre)
VALUES
    ('Repuestos'),
    ('Herramientas'),
    ('Insumos')
ON CONFLICT DO NOTHING;

-- SUBCATEGORIAS
INSERT INTO categoria_producto (nombre, id_categoria_padre)
SELECT datos.nombre, categoria_producto.id
FROM (VALUES
    ('Pantallas', 'Repuestos'),
    ('Baterías', 'Repuestos'),
    ('Flex y conectores', 'Repuestos'),
    ('Cámaras', 'Repuestos'),
    ('Carcasas y tapas', 'Repuestos'),
    ('Altavoces y auriculares', 'Repuestos'),
    ('Botones y sensores', 'Repuestos'),
    ('Bandejas SIM', 'Repuestos'),
    ('Cristales de cámara', 'Repuestos'),
    ('Estaciones de soldadura', 'Herramientas'),
    ('Destornilladores', 'Herramientas'),
    ('Microscopios', 'Herramientas'),
    ('Multímetros', 'Herramientas'),
    ('Herramientas de apertura', 'Herramientas'),
    ('Fuentes de alimentación', 'Herramientas'),
    ('Adhesivos', 'Insumos'),
    ('Flux', 'Insumos'),
    ('Estaño', 'Insumos'),
    ('Consumibles de limpieza', 'Insumos'),
    ('Cintas y aislantes', 'Insumos')
) AS datos(nombre, padre)
JOIN categoria_producto
    ON lower(categoria_producto.nombre) = lower(datos.padre)
   AND categoria_producto.id_categoria_padre IS NULL
ON CONFLICT DO NOTHING;

-- 04. EQUIPOS
INSERT INTO equipo (nombre, id_marca)
SELECT datos.nombre, marca.id
FROM (VALUES
    ('Galaxy A04', 'Samsung'),
    ('Galaxy A05', 'Samsung'),
    ('Galaxy A05s', 'Samsung'),
    ('Galaxy A06', 'Samsung'),
    ('Galaxy A12', 'Samsung'),
    ('Galaxy A13', 'Samsung'),
    ('Galaxy A14 4G', 'Samsung'),
    ('Galaxy A15 4G', 'Samsung'),
    ('Galaxy A16 4G', 'Samsung'),
    ('Galaxy A22 4G', 'Samsung'),
    ('Galaxy A23 4G', 'Samsung'),
    ('Galaxy A24', 'Samsung'),
    ('Galaxy A25 5G', 'Samsung'),
    ('Galaxy A32 4G', 'Samsung'),
    ('Galaxy A34 5G', 'Samsung'),
    ('Galaxy A35 5G', 'Samsung'),
    ('Galaxy A54 5G', 'Samsung'),
    ('Galaxy A55 5G', 'Samsung'),
    ('Galaxy S23', 'Samsung'),
    ('Galaxy S24', 'Samsung'),
    ('iPhone 8', 'Apple'),
    ('iPhone 8 Plus', 'Apple'),
    ('iPhone X', 'Apple'),
    ('iPhone XR', 'Apple'),
    ('iPhone XS', 'Apple'),
    ('iPhone XS Max', 'Apple'),
    ('iPhone 11', 'Apple'),
    ('iPhone 11 Pro', 'Apple'),
    ('iPhone 11 Pro Max', 'Apple'),
    ('iPhone 12', 'Apple'),
    ('iPhone 12 Pro', 'Apple'),
    ('iPhone 13', 'Apple'),
    ('iPhone 13 Pro', 'Apple'),
    ('iPhone 14', 'Apple'),
    ('iPhone 15', 'Apple'),
    ('Redmi 9', 'Xiaomi'),
    ('Redmi 9A', 'Xiaomi'),
    ('Redmi 10', 'Xiaomi'),
    ('Redmi 10C', 'Xiaomi'),
    ('Redmi 12', 'Xiaomi'),
    ('Redmi 12C', 'Xiaomi'),
    ('Redmi 13C', 'Xiaomi'),
    ('Redmi 14C', 'Xiaomi'),
    ('Redmi Note 8', 'Xiaomi'),
    ('Redmi Note 9', 'Xiaomi'),
    ('Redmi Note 10 4G', 'Xiaomi'),
    ('Redmi Note 10 Pro', 'Xiaomi'),
    ('Redmi Note 11 4G', 'Xiaomi'),
    ('Redmi Note 12 4G', 'Xiaomi'),
    ('Redmi Note 13 4G', 'Xiaomi'),
    ('Redmi Note 13 Pro 5G', 'Xiaomi'),
    ('POCO M3', 'Xiaomi'),
    ('POCO X3 Pro', 'Xiaomi'),
    ('POCO X5 5G', 'Xiaomi'),
    ('POCO X6 Pro', 'Xiaomi'),
    ('Moto G9 Play', 'Motorola'),
    ('Moto G20', 'Motorola'),
    ('Moto G22', 'Motorola'),
    ('Moto G23', 'Motorola'),
    ('Moto G24', 'Motorola'),
    ('Moto G32', 'Motorola'),
    ('Moto G54 5G', 'Motorola'),
    ('Moto G84 5G', 'Motorola'),
    ('HONOR X6', 'Honor'),
    ('HONOR X6a', 'Honor'),
    ('HONOR X7', 'Honor'),
    ('HONOR X8', 'Honor'),
    ('HONOR X9a', 'Honor'),
    ('Y6 2019', 'Huawei'),
    ('Y7 2019', 'Huawei'),
    ('P30 Lite', 'Huawei'),
    ('P40 Lite', 'Huawei'),
    ('A16', 'OPPO'),
    ('A17', 'OPPO'),
    ('A54', 'OPPO'),
    ('A57 4G', 'OPPO'),
    ('C21', 'Realme'),
    ('C35', 'Realme'),
    ('C53', 'Realme'),
    ('C55', 'Realme')
) AS datos(nombre, marca)
JOIN marca ON lower(marca.nombre) = lower(datos.marca)
ON CONFLICT DO NOTHING;

-- 05. CONFIGURACION
-- Valor provisional: 48, suponiendo que el plazo se expresa en horas.
INSERT INTO configuracion (id, plazo_vigencia_reserva)
VALUES (1, 48)
ON CONFLICT (id) DO NOTHING;

COMMIT;
