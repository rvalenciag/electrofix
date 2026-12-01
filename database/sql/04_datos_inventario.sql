-- ElectroFix - Inventario inicial de prueba (regenerado)
-- Ejecutar después de 03_datos_catalogo.sql y antes de generar compras.
-- El trigger tr_movimiento_stock_aplicar actualiza las existencias.

BEGIN;

LOCK TABLE movimiento_stock, variante_producto IN SHARE ROW EXCLUSIVE MODE;

CREATE TEMP TABLE ef_inventario (
    codigo TEXT PRIMARY KEY,
    inicial INTEGER NOT NULL CHECK (inicial >= 0),
    reposicion INTEGER NOT NULL CHECK (reposicion >= 0),
    ajuste INTEGER NOT NULL,
    dano INTEGER NOT NULL CHECK (dano <= 0),
    stock_esperado INTEGER NOT NULL CHECK (stock_esperado >= 0),
    CHECK (inicial + reposicion + ajuste + dano = stock_esperado),
    CHECK (inicial + reposicion + ajuste >= 0)
) ON COMMIT DROP;

-- Código, stock inicial, reposición, ajuste, daño, stock final.
INSERT INTO ef_inventario VALUES
    ('EF-ADH-001-01', 30, 8, 0, 0, 38),
    ('EF-ADH-001-02', 2, 0, 0, 0, 2),
    ('EF-ADH-002-01', 53, 0, -1, 0, 52),
    ('EF-ADH-002-02', 63, 0, 0, 0, 63),
    ('EF-ADH-003-01', 28, 10, 0, 0, 38),
    ('EF-ADH-003-02', 54, 0, 1, 0, 55),
    ('EF-APE-001-01', 27, 0, 0, 0, 27),
    ('EF-APE-001-02', 23, 0, 0, 0, 23),
    ('EF-APE-002-01', 29, 0, 0, 0, 29),
    ('EF-APE-002-02', 21, 5, 0, 0, 26),
    ('EF-APE-003-01', 32, 0, 0, 0, 32),
    ('EF-APE-003-02', 36, 0, 0, 0, 36),
    ('EF-AUD-001-01', 33, 0, 0, -1, 32),
    ('EF-AUD-001-02', 38, 0, 0, 0, 38),
    ('EF-AUD-002-01', 28, 9, 0, 0, 37),
    ('EF-AUD-002-02', 28, 0, 0, 0, 28),
    ('EF-AUD-003-01', 42, 0, 0, -2, 40),
    ('EF-AUD-003-02', 4, 0, 0, 0, 4),
    ('EF-BAT-001-01', 12, 10, 0, 0, 22),
    ('EF-BAT-001-02', 35, 5, 0, 0, 40),
    ('EF-BAT-002-01', 26, 0, 0, 0, 26),
    ('EF-BAT-002-02', 5, 0, 0, 0, 5),
    ('EF-BAT-003-01', 1, 0, 0, 0, 1),
    ('EF-BAT-003-02', 26, 3, 0, 0, 29),
    ('EF-BAT-004-01', 24, 0, 0, 0, 24),
    ('EF-BAT-004-02', 19, 0, 0, 0, 19),
    ('EF-BAT-005-01', 2, 0, 0, 0, 2),
    ('EF-BAT-005-02', 32, 0, 1, 0, 33),
    ('EF-BAT-006-01', 36, 9, 0, 0, 45),
    ('EF-BAT-006-02', 33, 0, 0, -2, 31),
    ('EF-BAT-007-01', 24, 0, -1, 0, 23),
    ('EF-BAT-007-02', 32, 0, 0, 0, 32),
    ('EF-BAT-008-01', 26, 0, 0, 0, 26),
    ('EF-BAT-008-02', 36, 4, 0, 0, 40),
    ('EF-BAT-009-01', 28, 0, 0, 0, 28),
    ('EF-BAT-009-02', 24, 0, 0, 0, 24),
    ('EF-BAT-010-01', 30, 8, 0, 0, 38),
    ('EF-BAT-010-02', 28, 0, -2, 0, 26),
    ('EF-BAT-011-01', 36, 0, 0, 0, 36),
    ('EF-BAT-011-02', 24, 0, 0, 0, 24),
    ('EF-BAT-012-01', 41, 0, 0, -2, 39),
    ('EF-BAT-012-02', 19, 0, 0, 0, 19),
    ('EF-BAT-013-01', 35, 7, 0, 0, 42),
    ('EF-BAT-013-02', 0, 0, 0, 0, 0),
    ('EF-BAT-014-01', 22, 0, 0, 0, 22),
    ('EF-BAT-014-02', 0, 0, 0, 0, 0),
    ('EF-BAT-015-01', 30, 0, 0, 0, 30),
    ('EF-BAT-015-02', 32, 0, -3, 0, 29),
    ('EF-BAT-016-01', 22, 0, 0, 0, 22),
    ('EF-BAT-016-02', 19, 0, 1, 0, 20),
    ('EF-BAT-017-01', 45, 0, 0, 0, 45),
    ('EF-BAT-017-02', 34, 0, 0, 0, 34),
    ('EF-BAT-018-01', 23, 4, 0, 0, 27),
    ('EF-BAT-018-02', 29, 8, 0, 0, 37),
    ('EF-BAT-019-01', 27, 0, -3, 0, 24),
    ('EF-BAT-019-02', 36, 0, 0, 0, 36),
    ('EF-BAT-020-01', 16, 4, 0, 0, 20),
    ('EF-BAT-020-02', 18, 0, 0, 0, 18),
    ('EF-BAT-021-01', 12, 8, 0, 0, 20),
    ('EF-BAT-021-02', 4, 0, 0, 0, 4),
    ('EF-BAT-022-01', 5, 0, 0, 0, 5),
    ('EF-BAT-022-02', 1, 0, 0, -1, 0),
    ('EF-BAT-023-01', 23, 0, -3, 0, 20),
    ('EF-BAT-023-02', 38, 0, 0, 0, 38),
    ('EF-BAT-024-01', 3, 0, 0, 0, 3),
    ('EF-BAT-024-02', 33, 0, 0, 0, 33),
    ('EF-BAT-025-01', 4, 0, 0, 0, 4),
    ('EF-BAT-025-02', 21, 0, 0, 0, 21),
    ('EF-BAT-026-01', 44, 0, 0, 0, 44),
    ('EF-BAT-026-02', 44, 0, 0, 0, 44),
    ('EF-BAT-027-01', 0, 0, 0, 0, 0),
    ('EF-BAT-027-02', 3, 0, 0, 0, 3),
    ('EF-BAT-028-01', 2, 0, 0, -2, 0),
    ('EF-BAT-028-02', 26, 7, 0, 0, 33),
    ('EF-BAT-029-01', 33, 3, 0, 0, 36),
    ('EF-BAT-029-02', 34, 0, 0, 0, 34),
    ('EF-BAT-030-01', 0, 0, 0, 0, 0),
    ('EF-BAT-030-02', 5, 0, 0, 0, 5),
    ('EF-BOT-001-01', 23, 0, -3, 0, 20),
    ('EF-BOT-001-02', 30, 0, 0, 0, 30),
    ('EF-BOT-002-01', 20, 0, 0, 0, 20),
    ('EF-BOT-002-02', 29, 0, 0, 0, 29),
    ('EF-BOT-003-01', 29, 0, 0, 0, 29),
    ('EF-BOT-003-02', 11, 9, 0, 0, 20),
    ('EF-CAM-001-01', 23, 0, 0, 0, 23),
    ('EF-CAM-001-02', 42, 0, 0, 0, 42),
    ('EF-CAM-002-01', 21, 0, -2, 0, 19),
    ('EF-CAM-002-02', 18, 0, 0, 0, 18),
    ('EF-CAM-003-01', 36, 0, 0, 0, 36),
    ('EF-CAM-003-02', 1, 0, 0, 0, 1),
    ('EF-CAM-004-01', 43, 0, -3, 0, 40),
    ('EF-CAM-004-02', 18, 0, 0, 0, 18),
    ('EF-CAR-001-01', 33, 8, 0, 0, 41),
    ('EF-CAR-001-02', 37, 6, 0, 0, 43),
    ('EF-CAR-002-01', 43, 0, 0, 0, 43),
    ('EF-CAR-002-02', 2, 0, 0, 0, 2),
    ('EF-CAR-003-01', 45, 0, 0, 0, 45),
    ('EF-CAR-003-02', 41, 0, 0, 0, 41),
    ('EF-CAR-004-01', 31, 0, 0, 0, 31),
    ('EF-CAR-004-02', 0, 0, 0, 0, 0),
    ('EF-CIN-001-01', 63, 9, 0, 0, 72),
    ('EF-CIN-001-02', 39, 0, 0, 0, 39),
    ('EF-CIN-002-01', 0, 0, 0, 0, 0),
    ('EF-CIN-002-02', 0, 0, 0, 0, 0),
    ('EF-CRI-001-01', 29, 0, 0, 0, 29),
    ('EF-CRI-001-02', 0, 0, 0, 0, 0),
    ('EF-CRI-002-01', 19, 9, 0, 0, 28),
    ('EF-CRI-002-02', 1, 0, 0, 0, 1),
    ('EF-CRI-003-01', 0, 0, 0, 0, 0),
    ('EF-CRI-003-02', 0, 0, 0, 0, 0),
    ('EF-DES-001-01', 3, 0, 0, 0, 3),
    ('EF-DES-001-02', 29, 0, 0, 0, 29),
    ('EF-DES-002-01', 36, 0, 0, 0, 36),
    ('EF-DES-002-02', 0, 0, 0, 0, 0),
    ('EF-DES-003-01', 31, 4, 0, 0, 35),
    ('EF-DES-003-02', 18, 0, 0, 0, 18),
    ('EF-EST-001-01', 58, 0, 0, 0, 58),
    ('EF-EST-001-02', 49, 0, 0, 0, 49),
    ('EF-EST-002-01', 4, 0, 0, 0, 4),
    ('EF-EST-002-02', 7, 0, 0, 0, 7),
    ('EF-FLE-001-01', 41, 0, 0, 0, 41),
    ('EF-FLE-001-02', 28, 0, 0, 0, 28),
    ('EF-FLE-002-01', 4, 0, 0, 0, 4),
    ('EF-FLE-002-02', 32, 0, 3, 0, 35),
    ('EF-FLE-003-01', 27, 6, 0, 0, 33),
    ('EF-FLE-003-02', 4, 0, 0, 0, 4),
    ('EF-FLE-004-01', 2, 0, 0, 0, 2),
    ('EF-FLE-004-02', 30, 0, 0, 0, 30),
    ('EF-FLX-001-01', 47, 0, 0, 0, 47),
    ('EF-FLX-001-02', 51, 0, 0, 0, 51),
    ('EF-FLX-002-01', 48, 0, 0, 0, 48),
    ('EF-FLX-002-02', 78, 0, 0, 0, 78),
    ('EF-FLX-003-01', 64, 5, 0, 0, 69),
    ('EF-FLX-003-02', 0, 0, 0, 0, 0),
    ('EF-FUE-001-01', 18, 0, 0, -1, 17),
    ('EF-FUE-001-02', 11, 0, -1, 0, 10),
    ('EF-FUE-002-01', 13, 0, 0, 0, 13),
    ('EF-FUE-002-02', 13, 3, 0, 0, 16),
    ('EF-FUE-003-01', 2, 8, 0, 0, 10),
    ('EF-FUE-003-02', 7, 8, 0, 0, 15),
    ('EF-LIM-001-01', 51, 0, 0, 0, 51),
    ('EF-LIM-001-02', 59, 0, -2, 0, 57),
    ('EF-LIM-002-01', 0, 0, 0, 0, 0),
    ('EF-LIM-002-02', 4, 0, 0, 0, 4),
    ('EF-MIC-001-01', 10, 0, 0, 0, 10),
    ('EF-MIC-001-02', 10, 0, 0, 0, 10),
    ('EF-MIC-002-01', 11, 0, -1, 0, 10),
    ('EF-MIC-002-02', 0, 0, 0, 0, 0),
    ('EF-MIC-003-01', 11, 0, 0, 0, 11),
    ('EF-MIC-003-02', 0, 0, 0, 0, 0),
    ('EF-MUL-001-01', 24, 5, 0, 0, 29),
    ('EF-MUL-001-02', 33, 8, 0, 0, 41),
    ('EF-MUL-002-01', 39, 0, 0, 0, 39),
    ('EF-MUL-002-02', 35, 0, 0, 0, 35),
    ('EF-MUL-003-01', 20, 0, 0, 0, 20),
    ('EF-MUL-003-02', 8, 0, 0, 0, 8),
    ('EF-PAN-001-01', 35, 0, 0, -1, 34),
    ('EF-PAN-001-02', 42, 0, 0, -2, 40),
    ('EF-PAN-002-01', 44, 0, 0, 0, 44),
    ('EF-PAN-002-02', 27, 0, 0, 0, 27),
    ('EF-PAN-003-01', 42, 0, 0, 0, 42),
    ('EF-PAN-003-02', 2, 0, 0, -2, 0),
    ('EF-PAN-004-01', 29, 3, 0, 0, 32),
    ('EF-PAN-004-02', 28, 4, 0, 0, 32),
    ('EF-PAN-005-01', 15, 10, 0, 0, 25),
    ('EF-PAN-005-02', 2, 0, 0, -2, 0),
    ('EF-PAN-006-01', 33, 7, 0, 0, 40),
    ('EF-PAN-006-02', 5, 0, 0, 0, 5),
    ('EF-PAN-007-01', 10, 8, 0, 0, 18),
    ('EF-PAN-007-02', 0, 0, 0, 0, 0),
    ('EF-PAN-007-03', 28, 0, 0, 0, 28),
    ('EF-PAN-008-01', 0, 0, 0, 0, 0),
    ('EF-PAN-008-02', 23, 0, -3, 0, 20),
    ('EF-PAN-008-03', 34, 0, 0, 0, 34),
    ('EF-PAN-009-01', 16, 0, 0, 0, 16),
    ('EF-PAN-009-02', 37, 0, 0, 0, 37),
    ('EF-PAN-009-03', 37, 0, 0, 0, 37),
    ('EF-PAN-010-01', 0, 0, 0, 0, 0),
    ('EF-PAN-010-02', 22, 0, 0, 0, 22),
    ('EF-PAN-010-03', 36, 6, 0, 0, 42),
    ('EF-PAN-011-01', 2, 0, 0, 0, 2),
    ('EF-PAN-011-02', 19, 0, 0, 0, 19),
    ('EF-PAN-011-03', 33, 0, 0, 0, 33),
    ('EF-PAN-012-01', 14, 0, 0, -1, 13),
    ('EF-PAN-012-02', 29, 0, 0, 0, 29),
    ('EF-PAN-012-03', 27, 4, 0, 0, 31),
    ('EF-PAN-013-01', 4, 0, 0, 0, 4),
    ('EF-PAN-013-02', 22, 0, 0, 0, 22),
    ('EF-PAN-013-03', 41, 0, 0, 0, 41),
    ('EF-PAN-014-01', 16, 0, 0, -2, 14),
    ('EF-PAN-014-02', 16, 3, 0, 0, 19),
    ('EF-PAN-014-03', 5, 0, 0, 0, 5),
    ('EF-PAN-015-01', 27, 0, 0, 0, 27),
    ('EF-PAN-015-02', 5, 0, 0, 0, 5),
    ('EF-PAN-016-01', 19, 0, 0, 0, 19),
    ('EF-PAN-016-02', 40, 0, 0, 0, 40),
    ('EF-PAN-017-01', 21, 3, 0, 0, 24),
    ('EF-PAN-017-02', 5, 0, 0, 0, 5),
    ('EF-PAN-017-03', 22, 0, 3, 0, 25),
    ('EF-PAN-018-01', 42, 0, 0, 0, 42),
    ('EF-PAN-018-02', 36, 0, -1, 0, 35),
    ('EF-PAN-019-01', 14, 0, 0, 0, 14),
    ('EF-PAN-019-02', 0, 0, 0, 0, 0),
    ('EF-PAN-020-01', 22, 0, 0, 0, 22),
    ('EF-PAN-020-02', 0, 0, 0, 0, 0),
    ('EF-PAN-020-03', 25, 0, 0, 0, 25),
    ('EF-PAN-021-01', 19, 0, 0, 0, 19),
    ('EF-PAN-021-02', 18, 0, 1, 0, 19),
    ('EF-PAN-022-01', 23, 0, 0, 0, 23),
    ('EF-PAN-022-02', 0, 0, 0, 0, 0),
    ('EF-PAN-023-01', 17, 0, 0, 0, 17),
    ('EF-PAN-023-02', 3, 0, 0, 0, 3),
    ('EF-PAN-024-01', 24, 0, 0, 0, 24),
    ('EF-PAN-024-02', 22, 0, 0, 0, 22),
    ('EF-PAN-025-01', 0, 0, 0, 0, 0),
    ('EF-PAN-025-02', 25, 0, 0, 0, 25),
    ('EF-PAN-026-01', 24, 0, -2, 0, 22),
    ('EF-PAN-026-02', 28, 0, 0, 0, 28),
    ('EF-PAN-027-01', 0, 0, 0, 0, 0),
    ('EF-PAN-027-02', 44, 0, 0, -2, 42),
    ('EF-PAN-028-01', 27, 0, 0, -1, 26),
    ('EF-PAN-028-02', 23, 10, 0, 0, 33),
    ('EF-PAN-029-01', 2, 0, 0, 0, 2),
    ('EF-PAN-029-02', 29, 0, -2, 0, 27),
    ('EF-PAN-030-01', 5, 0, 0, 0, 5),
    ('EF-PAN-030-02', 32, 0, -1, 0, 31),
    ('EF-PAN-031-01', 21, 0, 0, -2, 19),
    ('EF-PAN-031-02', 25, 7, 0, 0, 32),
    ('EF-PAN-032-01', 23, 0, 0, 0, 23),
    ('EF-PAN-032-02', 1, 0, 0, 0, 1),
    ('EF-PAN-033-01', 35, 0, -1, 0, 34),
    ('EF-PAN-033-02', 17, 7, 0, 0, 24),
    ('EF-PAN-034-01', 10, 9, 0, 0, 19),
    ('EF-PAN-034-02', 44, 0, 0, -2, 42),
    ('EF-PAN-035-01', 12, 8, 0, 0, 20),
    ('EF-PAN-035-02', 36, 0, 0, -1, 35),
    ('EF-PAN-036-01', 3, 0, 0, 0, 3),
    ('EF-PAN-036-02', 0, 0, 0, 0, 0),
    ('EF-SIM-001-01', 35, 0, 0, 0, 35),
    ('EF-SIM-001-02', 44, 0, 0, 0, 44),
    ('EF-SIM-002-01', 29, 0, 0, 0, 29),
    ('EF-SIM-002-02', 32, 0, 0, 0, 32),
    ('EF-SIM-003-01', 21, 0, 0, 0, 21),
    ('EF-SIM-003-02', 2, 0, 0, 0, 2),
    ('EF-SOL-001-01', 2, 0, 0, 0, 2),
    ('EF-SOL-001-02', 15, 0, 0, 0, 15),
    ('EF-SOL-002-01', 0, 0, 0, 0, 0),
    ('EF-SOL-002-02', 9, 4, 0, 0, 13),
    ('EF-SOL-003-01', 14, 0, 0, 0, 14),
    ('EF-SOL-003-02', 14, 0, 0, 0, 14);

-- Validar que el inventario de prueba todavía no se ha cargado.
DO $$
BEGIN
    IF (SELECT COUNT(*) FROM variante_producto v
        JOIN ef_inventario d ON d.codigo = v.codigo) <> 250 THEN
        RAISE EXCEPTION 'Faltan variantes de 03_datos_catalogo.sql';
    END IF;

    IF (SELECT COUNT(*) FROM usuario
        WHERE correo IN ('admin01@electrofix.test', 'admin02@electrofix.test')
          AND rol = 'ADMINISTRADOR' AND estado = 1) <> 2 THEN
        RAISE EXCEPTION 'Faltan administradores activos de 02_datos_maestros.sql';
    END IF;

    IF EXISTS (
        SELECT 1 FROM variante_producto v
        JOIN ef_inventario d ON d.codigo = v.codigo
        WHERE v.stock <> 0 OR EXISTS (
            SELECT 1 FROM movimiento_stock m WHERE m.id_variante_producto = v.id
        )
    ) THEN
        RAISE EXCEPTION 'El inventario ya tiene movimientos o stock; no se puede cargar nuevamente';
    END IF;
END;
$$;

-- 01. STOCK INICIAL
INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable, id_variante_producto)
SELECT d.inicial, 'STOCK_INICIAL', CURRENT_TIMESTAMP - INTERVAL '180 days',
       (SELECT id FROM usuario WHERE correo = 'admin01@electrofix.test'), v.id
FROM ef_inventario d
JOIN variante_producto v ON v.codigo = d.codigo
WHERE d.inicial > 0
ORDER BY d.codigo;

-- 02. REPOSICIONES
INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable, id_variante_producto)
SELECT d.reposicion, 'REPOSICION', CURRENT_TIMESTAMP - INTERVAL '120 days',
       (SELECT id FROM usuario WHERE correo = 'admin02@electrofix.test'), v.id
FROM ef_inventario d
JOIN variante_producto v ON v.codigo = d.codigo
WHERE d.reposicion > 0
ORDER BY d.codigo;

-- 03. AJUSTES POSITIVOS Y NEGATIVOS
INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable, id_variante_producto)
SELECT d.ajuste, 'AJUSTE', CURRENT_TIMESTAMP - INTERVAL '100 days',
       (SELECT id FROM usuario WHERE correo = 'admin01@electrofix.test'), v.id
FROM ef_inventario d
JOIN variante_producto v ON v.codigo = d.codigo
WHERE d.ajuste <> 0
ORDER BY d.codigo;

-- 04. PRODUCTOS DANADOS
INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable, id_variante_producto)
SELECT d.dano, 'DANO', CURRENT_TIMESTAMP - INTERVAL '90 days',
       (SELECT id FROM usuario WHERE correo = 'admin02@electrofix.test'), v.id
FROM ef_inventario d
JOIN variante_producto v ON v.codigo = d.codigo
WHERE d.dano < 0
ORDER BY d.codigo;

-- 05. VERIFICAR EXISTENCIAS Y MOVIMIENTOS
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM ef_inventario d
        JOIN variante_producto v ON v.codigo = d.codigo
        WHERE v.stock <> d.stock_esperado
           OR v.stock <> (
                SELECT COALESCE(SUM(m.cantidad), 0)
                FROM movimiento_stock m WHERE m.id_variante_producto = v.id
           )
    ) THEN
        RAISE EXCEPTION 'El stock no coincide con los movimientos registrados';
    END IF;

    IF (SELECT COUNT(*) FROM movimiento_stock m
        JOIN variante_producto v ON v.id = m.id_variante_producto
        JOIN ef_inventario d ON d.codigo = v.codigo) <> 312 THEN
        RAISE EXCEPTION 'Cantidad de movimientos incorrecta';
    END IF;
END;
$$;

COMMIT;
