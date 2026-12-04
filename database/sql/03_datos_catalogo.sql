-- ElectroFix - Catálogo de prueba
-- Ejecutar después de 02_datos_maestros.sql.
-- Precios en Bs, calidades y especificaciones simulados; no son fichas técnicas comerciales.

BEGIN;

-- 01. DATOS TEMPORALES DE CARGA
CREATE TEMP TABLE ef_producto (
    clave TEXT PRIMARY KEY,
    nombre TEXT NOT NULL UNIQUE,
    modelo TEXT,
    descripcion TEXT,
    estado TEXT NOT NULL,
    categoria TEXT NOT NULL,
    padre TEXT NOT NULL,
    equipo TEXT,
    marca_equipo TEXT
) ON COMMIT DROP;

INSERT INTO ef_producto VALUES
    ('EF-PAN-001', 'Pantalla Samsung Galaxy A04', 'Galaxy A04', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A04', 'Samsung'),
    ('EF-PAN-002', 'Pantalla Samsung Galaxy A05', 'Galaxy A05', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A05', 'Samsung'),
    ('EF-PAN-003', 'Pantalla Samsung Galaxy A05s', 'Galaxy A05s', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A05s', 'Samsung'),
    ('EF-PAN-004', 'Pantalla Samsung Galaxy A12', 'Galaxy A12', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A12', 'Samsung'),
    ('EF-PAN-005', 'Pantalla Samsung Galaxy A13', 'Galaxy A13', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A13', 'Samsung'),
    ('EF-PAN-006', 'Pantalla Samsung Galaxy A14 4G', 'Galaxy A14 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A14 4G', 'Samsung'),
    ('EF-PAN-007', 'Pantalla Samsung Galaxy A15 4G', 'Galaxy A15 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A15 4G', 'Samsung'),
    ('EF-PAN-008', 'Pantalla Samsung Galaxy A16 4G', 'Galaxy A16 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A16 4G', 'Samsung'),
    ('EF-PAN-009', 'Pantalla Samsung Galaxy A24', 'Galaxy A24', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A24', 'Samsung'),
    ('EF-PAN-010', 'Pantalla Samsung Galaxy A25 5G', 'Galaxy A25 5G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A25 5G', 'Samsung'),
    ('EF-PAN-011', 'Pantalla Samsung Galaxy A32 4G', 'Galaxy A32 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A32 4G', 'Samsung'),
    ('EF-PAN-012', 'Pantalla Samsung Galaxy A34 5G', 'Galaxy A34 5G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A34 5G', 'Samsung'),
    ('EF-PAN-013', 'Pantalla Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-PAN-014', 'Pantalla Samsung Galaxy A55 5G', 'Galaxy A55 5G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Galaxy A55 5G', 'Samsung'),
    ('EF-PAN-015', 'Pantalla Apple iPhone 8', 'iPhone 8', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 8', 'Apple'),
    ('EF-PAN-016', 'Pantalla Apple iPhone 8 Plus', 'iPhone 8 Plus', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 8 Plus', 'Apple'),
    ('EF-PAN-017', 'Pantalla Apple iPhone X', 'iPhone X', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone X', 'Apple'),
    ('EF-PAN-018', 'Pantalla Apple iPhone XR', 'iPhone XR', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone XR', 'Apple'),
    ('EF-PAN-019', 'Pantalla Apple iPhone 11', 'iPhone 11', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 11', 'Apple'),
    ('EF-PAN-020', 'Pantalla Apple iPhone 11 Pro', 'iPhone 11 Pro', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 11 Pro', 'Apple'),
    ('EF-PAN-021', 'Pantalla Apple iPhone 12', 'iPhone 12', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 12', 'Apple'),
    ('EF-PAN-022', 'Pantalla Apple iPhone 13', 'iPhone 13', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 13', 'Apple'),
    ('EF-PAN-023', 'Pantalla Apple iPhone 14', 'iPhone 14', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'iPhone 14', 'Apple'),
    ('EF-PAN-024', 'Pantalla Xiaomi Redmi 9', 'Redmi 9', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi 9', 'Xiaomi'),
    ('EF-PAN-025', 'Pantalla Xiaomi Redmi 9A', 'Redmi 9A', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi 9A', 'Xiaomi'),
    ('EF-PAN-026', 'Pantalla Xiaomi Redmi 10', 'Redmi 10', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi 10', 'Xiaomi'),
    ('EF-PAN-027', 'Pantalla Xiaomi Redmi 12', 'Redmi 12', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi 12', 'Xiaomi'),
    ('EF-PAN-028', 'Pantalla Xiaomi Redmi 13C', 'Redmi 13C', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi 13C', 'Xiaomi'),
    ('EF-PAN-029', 'Pantalla Xiaomi Redmi Note 8', 'Redmi Note 8', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi Note 8', 'Xiaomi'),
    ('EF-PAN-030', 'Pantalla Xiaomi Redmi Note 10 4G', 'Redmi Note 10 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi Note 10 4G', 'Xiaomi'),
    ('EF-PAN-031', 'Pantalla Xiaomi Redmi Note 11 4G', 'Redmi Note 11 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi Note 11 4G', 'Xiaomi'),
    ('EF-PAN-032', 'Pantalla Xiaomi Redmi Note 12 4G', 'Redmi Note 12 4G', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Redmi Note 12 4G', 'Xiaomi'),
    ('EF-PAN-033', 'Pantalla Xiaomi POCO X3 Pro', 'POCO X3 Pro', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'POCO X3 Pro', 'Xiaomi'),
    ('EF-PAN-034', 'Pantalla Motorola Moto G22', 'Moto G22', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'Moto G22', 'Motorola'),
    ('EF-PAN-035', 'Pantalla Honor HONOR X8', 'HONOR X8', 'Módulo completo de pantalla y digitalizador.', 'ACTIVO', 'Pantallas', 'Repuestos', 'HONOR X8', 'Honor'),
    ('EF-PAN-036', 'Pantalla OPPO A17', 'A17', 'Módulo completo de pantalla y digitalizador.', 'INACTIVO', 'Pantallas', 'Repuestos', 'A17', 'OPPO'),
    ('EF-BAT-001', 'Batería Samsung Galaxy A04', 'Galaxy A04', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A04', 'Samsung'),
    ('EF-BAT-002', 'Batería Samsung Galaxy A05', 'Galaxy A05', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A05', 'Samsung'),
    ('EF-BAT-003', 'Batería Samsung Galaxy A12', 'Galaxy A12', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A12', 'Samsung'),
    ('EF-BAT-004', 'Batería Samsung Galaxy A13', 'Galaxy A13', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A13', 'Samsung'),
    ('EF-BAT-005', 'Batería Samsung Galaxy A14 4G', 'Galaxy A14 4G', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A14 4G', 'Samsung'),
    ('EF-BAT-006', 'Batería Samsung Galaxy A15 4G', 'Galaxy A15 4G', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A15 4G', 'Samsung'),
    ('EF-BAT-007', 'Batería Samsung Galaxy A22 4G', 'Galaxy A22 4G', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A22 4G', 'Samsung'),
    ('EF-BAT-008', 'Batería Samsung Galaxy A24', 'Galaxy A24', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A24', 'Samsung'),
    ('EF-BAT-009', 'Batería Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-BAT-010', 'Batería Samsung Galaxy S23', 'Galaxy S23', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Galaxy S23', 'Samsung'),
    ('EF-BAT-011', 'Batería Apple iPhone 8', 'iPhone 8', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 8', 'Apple'),
    ('EF-BAT-012', 'Batería Apple iPhone X', 'iPhone X', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone X', 'Apple'),
    ('EF-BAT-013', 'Batería Apple iPhone XR', 'iPhone XR', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone XR', 'Apple'),
    ('EF-BAT-014', 'Batería Apple iPhone 11', 'iPhone 11', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 11', 'Apple'),
    ('EF-BAT-015', 'Batería Apple iPhone 11 Pro', 'iPhone 11 Pro', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 11 Pro', 'Apple'),
    ('EF-BAT-016', 'Batería Apple iPhone 12', 'iPhone 12', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 12', 'Apple'),
    ('EF-BAT-017', 'Batería Apple iPhone 13', 'iPhone 13', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 13', 'Apple'),
    ('EF-BAT-018', 'Batería Apple iPhone 15', 'iPhone 15', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'iPhone 15', 'Apple'),
    ('EF-BAT-019', 'Batería Xiaomi Redmi 9', 'Redmi 9', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi 9', 'Xiaomi'),
    ('EF-BAT-020', 'Batería Xiaomi Redmi 9A', 'Redmi 9A', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi 9A', 'Xiaomi'),
    ('EF-BAT-021', 'Batería Xiaomi Redmi 10', 'Redmi 10', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi 10', 'Xiaomi'),
    ('EF-BAT-022', 'Batería Xiaomi Redmi 12C', 'Redmi 12C', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi 12C', 'Xiaomi'),
    ('EF-BAT-023', 'Batería Xiaomi Redmi Note 8', 'Redmi Note 8', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi Note 8', 'Xiaomi'),
    ('EF-BAT-024', 'Batería Xiaomi Redmi Note 9', 'Redmi Note 9', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi Note 9', 'Xiaomi'),
    ('EF-BAT-025', 'Batería Xiaomi Redmi Note 11 4G', 'Redmi Note 11 4G', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Redmi Note 11 4G', 'Xiaomi'),
    ('EF-BAT-026', 'Batería Xiaomi POCO X3 Pro', 'POCO X3 Pro', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'POCO X3 Pro', 'Xiaomi'),
    ('EF-BAT-027', 'Batería Xiaomi POCO X6 Pro', 'POCO X6 Pro', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'POCO X6 Pro', 'Xiaomi'),
    ('EF-BAT-028', 'Batería Motorola Moto G32', 'Moto G32', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'Moto G32', 'Motorola'),
    ('EF-BAT-029', 'Batería Huawei P30 Lite', 'P30 Lite', 'Batería interna de reemplazo.', 'ACTIVO', 'Baterías', 'Repuestos', 'P30 Lite', 'Huawei'),
    ('EF-BAT-030', 'Batería Realme C55', 'C55', 'Batería interna de reemplazo.', 'INACTIVO', 'Baterías', 'Repuestos', 'C55', 'Realme'),
    ('EF-FLE-001', 'Flex de carga Samsung Galaxy A12', 'Galaxy A12', 'Flex de carga de reemplazo para Galaxy A12.', 'ACTIVO', 'Flex y conectores', 'Repuestos', 'Galaxy A12', 'Samsung'),
    ('EF-FLE-002', 'Flex de carga Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Flex de carga de reemplazo para Galaxy A54 5G.', 'ACTIVO', 'Flex y conectores', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-FLE-003', 'Flex de carga Apple iPhone 11', 'iPhone 11', 'Flex de carga de reemplazo para iPhone 11.', 'ACTIVO', 'Flex y conectores', 'Repuestos', 'iPhone 11', 'Apple'),
    ('EF-FLE-004', 'Flex de carga Xiaomi Redmi Note 11 4G', 'Redmi Note 11 4G', 'Flex de carga de reemplazo para Redmi Note 11 4G.', 'ACTIVO', 'Flex y conectores', 'Repuestos', 'Redmi Note 11 4G', 'Xiaomi'),
    ('EF-CAM-001', 'Cámara trasera principal Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Cámara trasera principal de reemplazo para Galaxy A54 5G.', 'ACTIVO', 'Cámaras', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-CAM-002', 'Cámara frontal Apple iPhone 11', 'iPhone 11', 'Cámara frontal de reemplazo para iPhone 11.', 'ACTIVO', 'Cámaras', 'Repuestos', 'iPhone 11', 'Apple'),
    ('EF-CAM-003', 'Cámara trasera principal Xiaomi Redmi Note 12 4G', 'Redmi Note 12 4G', 'Cámara trasera principal de reemplazo para Redmi Note 12 4G.', 'ACTIVO', 'Cámaras', 'Repuestos', 'Redmi Note 12 4G', 'Xiaomi'),
    ('EF-CAM-004', 'Cámara frontal Motorola Moto G54 5G', 'Moto G54 5G', 'Cámara frontal de reemplazo para Moto G54 5G.', 'ACTIVO', 'Cámaras', 'Repuestos', 'Moto G54 5G', 'Motorola'),
    ('EF-CAR-001', 'Tapa trasera Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Tapa trasera de reemplazo para Galaxy A54 5G.', 'ACTIVO', 'Carcasas y tapas', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-CAR-002', 'Tapa trasera Apple iPhone 13', 'iPhone 13', 'Tapa trasera de reemplazo para iPhone 13.', 'ACTIVO', 'Carcasas y tapas', 'Repuestos', 'iPhone 13', 'Apple'),
    ('EF-CAR-003', 'Tapa trasera Xiaomi Redmi Note 12 4G', 'Redmi Note 12 4G', 'Tapa trasera de reemplazo para Redmi Note 12 4G.', 'ACTIVO', 'Carcasas y tapas', 'Repuestos', 'Redmi Note 12 4G', 'Xiaomi'),
    ('EF-CAR-004', 'Tapa trasera Honor HONOR X9a', 'HONOR X9a', 'Tapa trasera de reemplazo para HONOR X9a.', 'ACTIVO', 'Carcasas y tapas', 'Repuestos', 'HONOR X9a', 'Honor'),
    ('EF-AUD-001', 'Altavoz inferior Samsung Galaxy A15 4G', 'Galaxy A15 4G', 'Altavoz inferior de reemplazo para Galaxy A15 4G.', 'ACTIVO', 'Altavoces y auriculares', 'Repuestos', 'Galaxy A15 4G', 'Samsung'),
    ('EF-AUD-002', 'Auricular superior Apple iPhone 12', 'iPhone 12', 'Auricular superior de reemplazo para iPhone 12.', 'ACTIVO', 'Altavoces y auriculares', 'Repuestos', 'iPhone 12', 'Apple'),
    ('EF-AUD-003', 'Altavoz inferior Xiaomi Redmi 13C', 'Redmi 13C', 'Altavoz inferior de reemplazo para Redmi 13C.', 'ACTIVO', 'Altavoces y auriculares', 'Repuestos', 'Redmi 13C', 'Xiaomi'),
    ('EF-BOT-001', 'Flex de encendido Samsung Galaxy A14 4G', 'Galaxy A14 4G', 'Flex de encendido de reemplazo para Galaxy A14 4G.', 'ACTIVO', 'Botones y sensores', 'Repuestos', 'Galaxy A14 4G', 'Samsung'),
    ('EF-BOT-002', 'Flex de volumen Apple iPhone 11', 'iPhone 11', 'Flex de volumen de reemplazo para iPhone 11.', 'ACTIVO', 'Botones y sensores', 'Repuestos', 'iPhone 11', 'Apple'),
    ('EF-BOT-003', 'Flex de encendido Motorola Moto G24', 'Moto G24', 'Flex de encendido de reemplazo para Moto G24.', 'ACTIVO', 'Botones y sensores', 'Repuestos', 'Moto G24', 'Motorola'),
    ('EF-SIM-001', 'Bandeja SIM Samsung Galaxy A54 5G', 'Galaxy A54 5G', 'Bandeja SIM de reemplazo para Galaxy A54 5G.', 'ACTIVO', 'Bandejas SIM', 'Repuestos', 'Galaxy A54 5G', 'Samsung'),
    ('EF-SIM-002', 'Bandeja SIM Apple iPhone 12', 'iPhone 12', 'Bandeja SIM de reemplazo para iPhone 12.', 'ACTIVO', 'Bandejas SIM', 'Repuestos', 'iPhone 12', 'Apple'),
    ('EF-SIM-003', 'Bandeja SIM Xiaomi Redmi Note 13 4G', 'Redmi Note 13 4G', 'Bandeja SIM de reemplazo para Redmi Note 13 4G.', 'ACTIVO', 'Bandejas SIM', 'Repuestos', 'Redmi Note 13 4G', 'Xiaomi'),
    ('EF-CRI-001', 'Cristal de cámara Samsung Galaxy S23', 'Galaxy S23', 'Cristal de cámara de reemplazo para Galaxy S23.', 'ACTIVO', 'Cristales de cámara', 'Repuestos', 'Galaxy S23', 'Samsung'),
    ('EF-CRI-002', 'Cristal de cámara Apple iPhone 13', 'iPhone 13', 'Cristal de cámara de reemplazo para iPhone 13.', 'ACTIVO', 'Cristales de cámara', 'Repuestos', 'iPhone 13', 'Apple'),
    ('EF-CRI-003', 'Cristal de cámara Xiaomi Redmi Note 11 4G', 'Redmi Note 11 4G', 'Cristal de cámara de reemplazo para Redmi Note 11 4G.', 'INACTIVO', 'Cristales de cámara', 'Repuestos', 'Redmi Note 11 4G', 'Xiaomi'),
    ('EF-SOL-001', 'Estación de aire caliente', NULL, 'Estación de aire caliente para trabajos de reparación electrónica.', 'ACTIVO', 'Estaciones de soldadura', 'Herramientas', NULL, NULL),
    ('EF-SOL-002', 'Estación de cautín digital', NULL, 'Estación de cautín digital para trabajos de reparación electrónica.', 'ACTIVO', 'Estaciones de soldadura', 'Herramientas', NULL, NULL),
    ('EF-SOL-003', 'Estación combinada 2 en 1', NULL, 'Estación combinada 2 en 1 para trabajos de reparación electrónica.', 'ACTIVO', 'Estaciones de soldadura', 'Herramientas', NULL, NULL),
    ('EF-DES-001', 'Kit de destornilladores de precisión', NULL, 'Kit de destornilladores de precisión para trabajos de reparación electrónica.', 'ACTIVO', 'Destornilladores', 'Herramientas', NULL, NULL),
    ('EF-DES-002', 'Destornillador Phillips de precisión', NULL, 'Destornillador Phillips de precisión para trabajos de reparación electrónica.', 'ACTIVO', 'Destornilladores', 'Herramientas', NULL, NULL),
    ('EF-DES-003', 'Kit de puntas para iPhone', NULL, 'Kit de puntas para iPhone para trabajos de reparación electrónica.', 'ACTIVO', 'Destornilladores', 'Herramientas', NULL, NULL),
    ('EF-MIC-001', 'Microscopio trinocular de banco', NULL, 'Microscopio trinocular de banco para trabajos de reparación electrónica.', 'ACTIVO', 'Microscopios', 'Herramientas', NULL, NULL),
    ('EF-MIC-002', 'Microscopio digital con pantalla', NULL, 'Microscopio digital con pantalla para trabajos de reparación electrónica.', 'ACTIVO', 'Microscopios', 'Herramientas', NULL, NULL),
    ('EF-MIC-003', 'Microscopio portátil de inspección', NULL, 'Microscopio portátil de inspección para trabajos de reparación electrónica.', 'ACTIVO', 'Microscopios', 'Herramientas', NULL, NULL),
    ('EF-MUL-001', 'Multímetro digital de banco portátil', NULL, 'Multímetro digital de banco portátil para trabajos de reparación electrónica.', 'ACTIVO', 'Multímetros', 'Herramientas', NULL, NULL),
    ('EF-MUL-002', 'Multímetro digital compacto', NULL, 'Multímetro digital compacto para trabajos de reparación electrónica.', 'ACTIVO', 'Multímetros', 'Herramientas', NULL, NULL),
    ('EF-MUL-003', 'Multímetro digital de precisión', NULL, 'Multímetro digital de precisión para trabajos de reparación electrónica.', 'ACTIVO', 'Multímetros', 'Herramientas', NULL, NULL),
    ('EF-APE-001', 'Kit de púas plásticas', NULL, 'Kit de púas plásticas para trabajos de reparación electrónica.', 'ACTIVO', 'Herramientas de apertura', 'Herramientas', NULL, NULL),
    ('EF-APE-002', 'Espátulas de apertura', NULL, 'Espátulas de apertura para trabajos de reparación electrónica.', 'ACTIVO', 'Herramientas de apertura', 'Herramientas', NULL, NULL),
    ('EF-APE-003', 'Ventosa de extracción', NULL, 'Ventosa de extracción para trabajos de reparación electrónica.', 'ACTIVO', 'Herramientas de apertura', 'Herramientas', NULL, NULL),
    ('EF-FUE-001', 'Fuente regulable 30 V 5 A', NULL, 'Fuente regulable 30 V 5 A para trabajos de reparación electrónica.', 'ACTIVO', 'Fuentes de alimentación', 'Herramientas', NULL, NULL),
    ('EF-FUE-002', 'Fuente regulable 30 V 10 A', NULL, 'Fuente regulable 30 V 10 A para trabajos de reparación electrónica.', 'ACTIVO', 'Fuentes de alimentación', 'Herramientas', NULL, NULL),
    ('EF-FUE-003', 'Fuente regulable compacta', NULL, 'Fuente regulable compacta para trabajos de reparación electrónica.', 'ACTIVO', 'Fuentes de alimentación', 'Herramientas', NULL, NULL),
    ('EF-ADH-001', 'Adhesivo transparente para pantallas', NULL, 'Adhesivo transparente para pantallas para trabajos de reparación electrónica.', 'ACTIVO', 'Adhesivos', 'Insumos', NULL, NULL),
    ('EF-ADH-002', 'Adhesivo negro para marcos', NULL, 'Adhesivo negro para marcos para trabajos de reparación electrónica.', 'ACTIVO', 'Adhesivos', 'Insumos', NULL, NULL),
    ('EF-ADH-003', 'Adhesivo de curado UV', NULL, 'Adhesivo de curado UV para trabajos de reparación electrónica.', 'ACTIVO', 'Adhesivos', 'Insumos', NULL, NULL),
    ('EF-FLX-001', 'Flux en jeringa para microsoldadura', NULL, 'Flux en jeringa para microsoldadura para trabajos de reparación electrónica.', 'ACTIVO', 'Flux', 'Insumos', NULL, NULL),
    ('EF-FLX-002', 'Flux en pasta', NULL, 'Flux en pasta para trabajos de reparación electrónica.', 'ACTIVO', 'Flux', 'Insumos', NULL, NULL),
    ('EF-FLX-003', 'Flux líquido', NULL, 'Flux líquido para trabajos de reparación electrónica.', 'ACTIVO', 'Flux', 'Insumos', NULL, NULL),
    ('EF-EST-001', 'Rollo de estaño fino', NULL, 'Rollo de estaño fino para trabajos de reparación electrónica.', 'ACTIVO', 'Estaño', 'Insumos', NULL, NULL),
    ('EF-EST-002', 'Rollo de estaño para soldadura general', NULL, 'Rollo de estaño para soldadura general para trabajos de reparación electrónica.', 'ACTIVO', 'Estaño', 'Insumos', NULL, NULL),
    ('EF-LIM-001', 'Cepillo antiestático', NULL, 'Cepillo antiestático para trabajos de reparación electrónica.', 'ACTIVO', 'Consumibles de limpieza', 'Insumos', NULL, NULL),
    ('EF-LIM-002', 'Paños sin pelusa', NULL, 'Paños sin pelusa para trabajos de reparación electrónica.', 'ACTIVO', 'Consumibles de limpieza', 'Insumos', NULL, NULL),
    ('EF-CIN-001', 'Cinta de poliimida térmica', NULL, 'Cinta de poliimida térmica para trabajos de reparación electrónica.', 'ACTIVO', 'Cintas y aislantes', 'Insumos', NULL, NULL),
    ('EF-CIN-002', 'Cinta aislante para electrónica', NULL, 'Cinta aislante para electrónica para trabajos de reparación electrónica.', 'INACTIVO', 'Cintas y aislantes', 'Insumos', NULL, NULL);

CREATE TEMP TABLE ef_variante (
    codigo TEXT PRIMARY KEY,
    clave_producto TEXT NOT NULL REFERENCES ef_producto (clave),
    nombre TEXT NOT NULL,
    marca TEXT NOT NULL,
    calidad TEXT,
    precio NUMERIC(12,2) NOT NULL,
    estado TEXT NOT NULL,
    descripcion TEXT,
    stock_minimo INTEGER NOT NULL,
    valor_1 TEXT NOT NULL,
    valor_2 TEXT NOT NULL,
    valor_3 TEXT NOT NULL
) ON COMMIT DROP;

INSERT INTO ef_variante VALUES
    ('EF-PAN-001-01', 'EF-PAN-001', 'Original', 'Samsung', 'Original', 190, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.5', 'true'),
    ('EF-PAN-001-02', 'EF-PAN-001', 'Compatible', 'Genérica', 'Compatible', 110, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.5', 'false'),
    ('EF-PAN-002-01', 'EF-PAN-002', 'Original', 'Samsung', 'Original', 220, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.7', 'true'),
    ('EF-PAN-002-02', 'EF-PAN-002', 'Compatible', 'Genérica', 'Compatible', 130, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.7', 'false'),
    ('EF-PAN-003-01', 'EF-PAN-003', 'Original', 'Samsung', 'Original', 240, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.7', 'true'),
    ('EF-PAN-003-02', 'EF-PAN-003', 'Compatible', 'Genérica', 'Compatible', 140, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.7', 'false'),
    ('EF-PAN-004-01', 'EF-PAN-004', 'Original', 'Samsung', 'Original', 210, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.5', 'true'),
    ('EF-PAN-004-02', 'EF-PAN-004', 'Compatible', 'Genérica', 'Compatible', 120, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.5', 'false'),
    ('EF-PAN-005-01', 'EF-PAN-005', 'Original', 'Samsung', 'Original', 220, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.6', 'true'),
    ('EF-PAN-005-02', 'EF-PAN-005', 'Compatible', 'Genérica', 'Compatible', 130, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.6', 'false'),
    ('EF-PAN-006-01', 'EF-PAN-006', 'Original', 'Samsung', 'Original', 240, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.6', 'true'),
    ('EF-PAN-006-02', 'EF-PAN-006', 'Compatible', 'Genérica', 'Compatible', 140, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.6', 'false'),
    ('EF-PAN-007-01', 'EF-PAN-007', 'Original', 'Samsung', 'Original', 430, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.5', 'true'),
    ('EF-PAN-007-02', 'EF-PAN-007', 'Compatible', 'Genérica', 'Compatible', 250, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.5', 'false'),
    ('EF-PAN-007-03', 'EF-PAN-007', 'Incell', 'Genérica', 'Económica', 170, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.5', 'false'),
    ('EF-PAN-008-01', 'EF-PAN-008', 'Original', 'Samsung', 'Original', 450, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.7', 'true'),
    ('EF-PAN-008-02', 'EF-PAN-008', 'Compatible', 'Genérica', 'Compatible', 260, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.7', 'false'),
    ('EF-PAN-008-03', 'EF-PAN-008', 'Incell', 'Genérica', 'Económica', 180, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.7', 'false'),
    ('EF-PAN-009-01', 'EF-PAN-009', 'Original', 'Samsung', 'Original', 460, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.5', 'true'),
    ('EF-PAN-009-02', 'EF-PAN-009', 'Compatible', 'Genérica', 'Compatible', 265, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.5', 'false'),
    ('EF-PAN-009-03', 'EF-PAN-009', 'Incell', 'Genérica', 'Económica', 185, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.5', 'false'),
    ('EF-PAN-010-01', 'EF-PAN-010', 'Original', 'Samsung', 'Original', 490, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.5', 'true'),
    ('EF-PAN-010-02', 'EF-PAN-010', 'Compatible', 'Genérica', 'Compatible', 285, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.5', 'false'),
    ('EF-PAN-010-03', 'EF-PAN-010', 'Incell', 'Genérica', 'Económica', 195, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.5', 'false'),
    ('EF-PAN-011-01', 'EF-PAN-011', 'Original', 'Samsung', 'Original', 450, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.4', 'true'),
    ('EF-PAN-011-02', 'EF-PAN-011', 'Compatible', 'Genérica', 'Compatible', 260, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.4', 'false'),
    ('EF-PAN-011-03', 'EF-PAN-011', 'Incell', 'Genérica', 'Económica', 180, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.4', 'false'),
    ('EF-PAN-012-01', 'EF-PAN-012', 'Original', 'Samsung', 'Original', 550, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.6', 'true'),
    ('EF-PAN-012-02', 'EF-PAN-012', 'Compatible', 'Genérica', 'Compatible', 320, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.6', 'false'),
    ('EF-PAN-012-03', 'EF-PAN-012', 'Incell', 'Genérica', 'Económica', 220, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.6', 'false'),
    ('EF-PAN-013-01', 'EF-PAN-013', 'Original', 'Samsung', 'Original', 650, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.4', 'true'),
    ('EF-PAN-013-02', 'EF-PAN-013', 'Compatible', 'Genérica', 'Compatible', 375, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.4', 'false'),
    ('EF-PAN-013-03', 'EF-PAN-013', 'Incell', 'Genérica', 'Económica', 260, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.4', 'false'),
    ('EF-PAN-014-01', 'EF-PAN-014', 'Original', 'Samsung', 'Original', 720, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.6', 'true'),
    ('EF-PAN-014-02', 'EF-PAN-014', 'Compatible', 'Genérica', 'Compatible', 420, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.6', 'false'),
    ('EF-PAN-014-03', 'EF-PAN-014', 'Incell', 'Genérica', 'Económica', 290, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '6.6', 'false'),
    ('EF-PAN-015-01', 'EF-PAN-015', 'Original', 'Apple', 'Original', 290, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '4.7', 'true'),
    ('EF-PAN-015-02', 'EF-PAN-015', 'Compatible', 'Genérica', 'Compatible', 170, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '4.7', 'false'),
    ('EF-PAN-016-01', 'EF-PAN-016', 'Original', 'Apple', 'Original', 340, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '5.5', 'true'),
    ('EF-PAN-016-02', 'EF-PAN-016', 'Compatible', 'Genérica', 'Compatible', 195, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '5.5', 'false'),
    ('EF-PAN-017-01', 'EF-PAN-017', 'Original', 'Apple', 'Original', 530, 'ACTIVO', 'Original. Datos de demostración.', 5, 'OLED', '5.8', 'true'),
    ('EF-PAN-017-02', 'EF-PAN-017', 'Compatible', 'Genérica', 'Compatible', 305, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '5.8', 'false'),
    ('EF-PAN-017-03', 'EF-PAN-017', 'Incell', 'Genérica', 'Económica', 210, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '5.8', 'false'),
    ('EF-PAN-018-01', 'EF-PAN-018', 'Original', 'Apple', 'Original', 380, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.1', 'true'),
    ('EF-PAN-018-02', 'EF-PAN-018', 'Compatible', 'Genérica', 'Compatible', 220, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.1', 'false'),
    ('EF-PAN-019-01', 'EF-PAN-019', 'Original', 'Apple', 'Original', 430, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.1', 'true'),
    ('EF-PAN-019-02', 'EF-PAN-019', 'Compatible', 'Genérica', 'Compatible', 250, 'INACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.1', 'false'),
    ('EF-PAN-020-01', 'EF-PAN-020', 'Original', 'Apple', 'Original', 690, 'ACTIVO', 'Original. Datos de demostración.', 5, 'OLED', '5.8', 'true'),
    ('EF-PAN-020-02', 'EF-PAN-020', 'Compatible', 'Genérica', 'Compatible', 400, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '5.8', 'false'),
    ('EF-PAN-020-03', 'EF-PAN-020', 'Incell', 'Genérica', 'Económica', 275, 'ACTIVO', 'Incell. Datos de demostración.', 5, 'LCD Incell', '5.8', 'false'),
    ('EF-PAN-021-01', 'EF-PAN-021', 'Original', 'Apple', 'Original', 760, 'ACTIVO', 'Original. Datos de demostración.', 5, 'OLED', '6.1', 'true'),
    ('EF-PAN-021-02', 'EF-PAN-021', 'Compatible', 'Genérica', 'Compatible', 440, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.1', 'false'),
    ('EF-PAN-022-01', 'EF-PAN-022', 'Original', 'Apple', 'Original', 840, 'ACTIVO', 'Original. Datos de demostración.', 5, 'OLED', '6.1', 'true'),
    ('EF-PAN-022-02', 'EF-PAN-022', 'Compatible', 'Genérica', 'Compatible', 485, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.1', 'false'),
    ('EF-PAN-023-01', 'EF-PAN-023', 'Original', 'Apple', 'Original', 950, 'ACTIVO', 'Original. Datos de demostración.', 5, 'OLED', '6.1', 'true'),
    ('EF-PAN-023-02', 'EF-PAN-023', 'Compatible', 'Genérica', 'Compatible', 550, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.1', 'false'),
    ('EF-PAN-024-01', 'EF-PAN-024', 'Original', 'Xiaomi', 'Original', 200, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.53', 'true'),
    ('EF-PAN-024-02', 'EF-PAN-024', 'Compatible', 'Genérica', 'Compatible', 115, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.53', 'false'),
    ('EF-PAN-025-01', 'EF-PAN-025', 'Original', 'Xiaomi', 'Original', 170, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.53', 'true'),
    ('EF-PAN-025-02', 'EF-PAN-025', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.53', 'false'),
    ('EF-PAN-026-01', 'EF-PAN-026', 'Original', 'Xiaomi', 'Original', 230, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.5', 'true'),
    ('EF-PAN-026-02', 'EF-PAN-026', 'Compatible', 'Genérica', 'Compatible', 135, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.5', 'false'),
    ('EF-PAN-027-01', 'EF-PAN-027', 'Original', 'Xiaomi', 'Original', 270, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.79', 'true'),
    ('EF-PAN-027-02', 'EF-PAN-027', 'Compatible', 'Genérica', 'Compatible', 155, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.79', 'false'),
    ('EF-PAN-028-01', 'EF-PAN-028', 'Original', 'Xiaomi', 'Original', 250, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.74', 'true'),
    ('EF-PAN-028-02', 'EF-PAN-028', 'Compatible', 'Genérica', 'Compatible', 145, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.74', 'false'),
    ('EF-PAN-029-01', 'EF-PAN-029', 'Original', 'Xiaomi', 'Original', 210, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.3', 'true'),
    ('EF-PAN-029-02', 'EF-PAN-029', 'Compatible', 'Genérica', 'Compatible', 120, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.3', 'false'),
    ('EF-PAN-030-01', 'EF-PAN-030', 'Original', 'Xiaomi', 'Original', 420, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.43', 'true'),
    ('EF-PAN-030-02', 'EF-PAN-030', 'Compatible', 'Genérica', 'Compatible', 245, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.43', 'false'),
    ('EF-PAN-031-01', 'EF-PAN-031', 'Original', 'Xiaomi', 'Original', 440, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.43', 'true'),
    ('EF-PAN-031-02', 'EF-PAN-031', 'Compatible', 'Genérica', 'Compatible', 255, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.43', 'false'),
    ('EF-PAN-032-01', 'EF-PAN-032', 'Original', 'Xiaomi', 'Original', 490, 'ACTIVO', 'Original. Datos de demostración.', 5, 'AMOLED', '6.67', 'true'),
    ('EF-PAN-032-02', 'EF-PAN-032', 'Compatible', 'Genérica', 'Compatible', 285, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'OLED', '6.67', 'false'),
    ('EF-PAN-033-01', 'EF-PAN-033', 'Original', 'Xiaomi', 'Original', 310, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.67', 'true'),
    ('EF-PAN-033-02', 'EF-PAN-033', 'Compatible', 'Genérica', 'Compatible', 180, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.67', 'false'),
    ('EF-PAN-034-01', 'EF-PAN-034', 'Original', 'Motorola', 'Original', 210, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.5', 'true'),
    ('EF-PAN-034-02', 'EF-PAN-034', 'Compatible', 'Genérica', 'Compatible', 120, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.5', 'false'),
    ('EF-PAN-035-01', 'EF-PAN-035', 'Original', 'Honor', 'Original', 280, 'ACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.7', 'true'),
    ('EF-PAN-035-02', 'EF-PAN-035', 'Compatible', 'Genérica', 'Compatible', 160, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.7', 'false'),
    ('EF-PAN-036-01', 'EF-PAN-036', 'Original', 'OPPO', 'Original', 220, 'INACTIVO', 'Original. Datos de demostración.', 5, 'LCD', '6.56', 'true'),
    ('EF-PAN-036-02', 'EF-PAN-036', 'Compatible', 'Genérica', 'Compatible', 130, 'INACTIVO', 'Compatible. Datos de demostración.', 5, 'LCD', '6.56', 'false'),
    ('EF-BAT-001-01', 'EF-BAT-001', 'Original', 'Samsung', 'Original', 130, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-001-02', 'EF-BAT-001', 'Compatible', 'Genérica', 'Compatible', 85, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-002-01', 'EF-BAT-002', 'Original', 'Samsung', 'Original', 135, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-002-02', 'EF-BAT-002', 'Compatible', 'Genérica', 'Compatible', 90, 'INACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-003-01', 'EF-BAT-003', 'Original', 'Samsung', 'Original', 140, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-003-02', 'EF-BAT-003', 'Compatible', 'Genérica', 'Compatible', 90, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-004-01', 'EF-BAT-004', 'Original', 'Samsung', 'Original', 145, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-004-02', 'EF-BAT-004', 'Compatible', 'Genérica', 'Compatible', 95, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-005-01', 'EF-BAT-005', 'Original', 'Samsung', 'Original', 150, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-005-02', 'EF-BAT-005', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-006-01', 'EF-BAT-006', 'Original', 'Samsung', 'Original', 155, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-006-02', 'EF-BAT-006', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-007-01', 'EF-BAT-007', 'Original', 'Samsung', 'Original', 160, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-007-02', 'EF-BAT-007', 'Compatible', 'Genérica', 'Compatible', 105, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-008-01', 'EF-BAT-008', 'Original', 'Samsung', 'Original', 165, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-008-02', 'EF-BAT-008', 'Compatible', 'Genérica', 'Compatible', 105, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-009-01', 'EF-BAT-009', 'Original', 'Samsung', 'Original', 195, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-009-02', 'EF-BAT-009', 'Compatible', 'Genérica', 'Compatible', 125, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-010-01', 'EF-BAT-010', 'Original', 'Samsung', 'Original', 240, 'ACTIVO', 'Original. Datos de demostración.', 5, '3900', '3.85', 'Li-ion'),
    ('EF-BAT-010-02', 'EF-BAT-010', 'Compatible', 'Genérica', 'Compatible', 155, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3900', '3.85', 'Li-ion'),
    ('EF-BAT-011-01', 'EF-BAT-011', 'Original', 'Apple', 'Original', 160, 'ACTIVO', 'Original. Datos de demostración.', 5, '1821', '3.85', 'Li-ion'),
    ('EF-BAT-011-02', 'EF-BAT-011', 'Compatible', 'Genérica', 'Compatible', 105, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '1821', '3.85', 'Li-ion'),
    ('EF-BAT-012-01', 'EF-BAT-012', 'Original', 'Apple', 'Original', 195, 'ACTIVO', 'Original. Datos de demostración.', 5, '2716', '3.85', 'Li-ion'),
    ('EF-BAT-012-02', 'EF-BAT-012', 'Compatible', 'Genérica', 'Compatible', 125, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '2716', '3.85', 'Li-ion'),
    ('EF-BAT-013-01', 'EF-BAT-013', 'Original', 'Apple', 'Original', 205, 'ACTIVO', 'Original. Datos de demostración.', 5, '2942', '3.85', 'Li-ion'),
    ('EF-BAT-013-02', 'EF-BAT-013', 'Compatible', 'Genérica', 'Compatible', 135, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '2942', '3.85', 'Li-ion'),
    ('EF-BAT-014-01', 'EF-BAT-014', 'Original', 'Apple', 'Original', 220, 'ACTIVO', 'Original. Datos de demostración.', 5, '3110', '3.85', 'Li-ion'),
    ('EF-BAT-014-02', 'EF-BAT-014', 'Compatible', 'Genérica', 'Compatible', 145, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3110', '3.85', 'Li-ion'),
    ('EF-BAT-015-01', 'EF-BAT-015', 'Original', 'Apple', 'Original', 235, 'ACTIVO', 'Original. Datos de demostración.', 5, '3046', '3.85', 'Li-ion'),
    ('EF-BAT-015-02', 'EF-BAT-015', 'Compatible', 'Genérica', 'Compatible', 155, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3046', '3.85', 'Li-ion'),
    ('EF-BAT-016-01', 'EF-BAT-016', 'Original', 'Apple', 'Original', 250, 'ACTIVO', 'Original. Datos de demostración.', 5, '2815', '3.85', 'Li-ion'),
    ('EF-BAT-016-02', 'EF-BAT-016', 'Compatible', 'Genérica', 'Compatible', 160, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '2815', '3.85', 'Li-ion'),
    ('EF-BAT-017-01', 'EF-BAT-017', 'Original', 'Apple', 'Original', 275, 'ACTIVO', 'Original. Datos de demostración.', 5, '3227', '3.85', 'Li-ion'),
    ('EF-BAT-017-02', 'EF-BAT-017', 'Compatible', 'Genérica', 'Compatible', 180, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3227', '3.85', 'Li-ion'),
    ('EF-BAT-018-01', 'EF-BAT-018', 'Original', 'Apple', 'Original', 320, 'ACTIVO', 'Original. Datos de demostración.', 5, '3349', '3.85', 'Li-ion'),
    ('EF-BAT-018-02', 'EF-BAT-018', 'Compatible', 'Genérica', 'Compatible', 210, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3349', '3.85', 'Li-ion'),
    ('EF-BAT-019-01', 'EF-BAT-019', 'Original', 'Xiaomi', 'Original', 135, 'ACTIVO', 'Original. Datos de demostración.', 5, '5020', '3.85', 'Li-ion'),
    ('EF-BAT-019-02', 'EF-BAT-019', 'Compatible', 'Genérica', 'Compatible', 90, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5020', '3.85', 'Li-ion'),
    ('EF-BAT-020-01', 'EF-BAT-020', 'Original', 'Xiaomi', 'Original', 125, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-020-02', 'EF-BAT-020', 'Compatible', 'Genérica', 'Compatible', 80, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-021-01', 'EF-BAT-021', 'Original', 'Xiaomi', 'Original', 150, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-021-02', 'EF-BAT-021', 'Compatible', 'Genérica', 'Compatible', 100, 'INACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-022-01', 'EF-BAT-022', 'Original', 'Xiaomi', 'Original', 155, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-022-02', 'EF-BAT-022', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-023-01', 'EF-BAT-023', 'Original', 'Xiaomi', 'Original', 145, 'ACTIVO', 'Original. Datos de demostración.', 5, '4000', '3.85', 'Li-ion'),
    ('EF-BAT-023-02', 'EF-BAT-023', 'Compatible', 'Genérica', 'Compatible', 95, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '4000', '3.85', 'Li-ion'),
    ('EF-BAT-024-01', 'EF-BAT-024', 'Original', 'Xiaomi', 'Original', 150, 'ACTIVO', 'Original. Datos de demostración.', 5, '5020', '3.85', 'Li-ion'),
    ('EF-BAT-024-02', 'EF-BAT-024', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5020', '3.85', 'Li-ion'),
    ('EF-BAT-025-01', 'EF-BAT-025', 'Original', 'Xiaomi', 'Original', 170, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-025-02', 'EF-BAT-025', 'Compatible', 'Genérica', 'Compatible', 110, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-026-01', 'EF-BAT-026', 'Original', 'Xiaomi', 'Original', 185, 'ACTIVO', 'Original. Datos de demostración.', 5, '5160', '3.85', 'Li-ion'),
    ('EF-BAT-026-02', 'EF-BAT-026', 'Compatible', 'Genérica', 'Compatible', 120, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5160', '3.85', 'Li-ion'),
    ('EF-BAT-027-01', 'EF-BAT-027', 'Original', 'Xiaomi', 'Original', 220, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-027-02', 'EF-BAT-027', 'Compatible', 'Genérica', 'Compatible', 145, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-028-01', 'EF-BAT-028', 'Original', 'Motorola', 'Original', 155, 'ACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-028-02', 'EF-BAT-028', 'Compatible', 'Genérica', 'Compatible', 100, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-029-01', 'EF-BAT-029', 'Original', 'Huawei', 'Original', 165, 'ACTIVO', 'Original. Datos de demostración.', 5, '3340', '3.85', 'Li-ion'),
    ('EF-BAT-029-02', 'EF-BAT-029', 'Compatible', 'Genérica', 'Compatible', 105, 'ACTIVO', 'Compatible. Datos de demostración.', 5, '3340', '3.85', 'Li-ion'),
    ('EF-BAT-030-01', 'EF-BAT-030', 'Original', 'Realme', 'Original', 150, 'INACTIVO', 'Original. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-BAT-030-02', 'EF-BAT-030', 'Compatible', 'Genérica', 'Compatible', 100, 'INACTIVO', 'Compatible. Datos de demostración.', 5, '5000', '3.85', 'Li-ion'),
    ('EF-FLE-001-01', 'EF-FLE-001', 'Original', 'Samsung', 'Original', 90, 'ACTIVO', 'Original. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-FLE-001-02', 'EF-FLE-001', 'Compatible', 'Genérica', 'Compatible', 55, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-FLE-002-01', 'EF-FLE-002', 'Original', 'Samsung', 'Original', 145, 'ACTIVO', 'Original. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-FLE-002-02', 'EF-FLE-002', 'Compatible', 'Genérica', 'Compatible', 85, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-FLE-003-01', 'EF-FLE-003', 'Original', 'Apple', 'Original', 180, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Lightning', 'Flex de carga', 'true'),
    ('EF-FLE-003-02', 'EF-FLE-003', 'Compatible', 'Genérica', 'Compatible', 110, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Lightning', 'Flex de carga', 'true'),
    ('EF-FLE-004-01', 'EF-FLE-004', 'Original', 'Xiaomi', 'Original', 95, 'ACTIVO', 'Original. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-FLE-004-02', 'EF-FLE-004', 'Compatible', 'Genérica', 'Compatible', 55, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'USB-C', 'Placa de carga', 'true'),
    ('EF-CAM-001-01', 'EF-CAM-001', 'Original', 'Samsung', 'Original', 220, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Trasera', 'Principal', 'true'),
    ('EF-CAM-001-02', 'EF-CAM-001', 'Compatible', 'Genérica', 'Compatible', 130, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Trasera', 'Principal', 'true'),
    ('EF-CAM-002-01', 'EF-CAM-002', 'Original', 'Apple', 'Original', 230, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Frontal', 'Selfie', 'true'),
    ('EF-CAM-002-02', 'EF-CAM-002', 'Compatible', 'Genérica', 'Compatible', 140, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Frontal', 'Selfie', 'true'),
    ('EF-CAM-003-01', 'EF-CAM-003', 'Original', 'Xiaomi', 'Original', 160, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Trasera', 'Principal', 'true'),
    ('EF-CAM-003-02', 'EF-CAM-003', 'Compatible', 'Genérica', 'Compatible', 95, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Trasera', 'Principal', 'true'),
    ('EF-CAM-004-01', 'EF-CAM-004', 'Original', 'Motorola', 'Original', 155, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Frontal', 'Selfie', 'true'),
    ('EF-CAM-004-02', 'EF-CAM-004', 'Compatible', 'Genérica', 'Compatible', 95, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Frontal', 'Selfie', 'true'),
    ('EF-CAR-001-01', 'EF-CAR-001', 'Original', 'Samsung', 'Original', 130, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Plástico', 'Negro', 'true'),
    ('EF-CAR-001-02', 'EF-CAR-001', 'Compatible', 'Genérica', 'Compatible', 80, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Plástico', 'Negro', 'true'),
    ('EF-CAR-002-01', 'EF-CAR-002', 'Original', 'Apple', 'Original', 250, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CAR-002-02', 'EF-CAR-002', 'Compatible', 'Genérica', 'Compatible', 150, 'INACTIVO', 'Compatible. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CAR-003-01', 'EF-CAR-003', 'Original', 'Xiaomi', 'Original', 95, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Plástico', 'Negro', 'false'),
    ('EF-CAR-003-02', 'EF-CAR-003', 'Compatible', 'Genérica', 'Compatible', 55, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Plástico', 'Negro', 'false'),
    ('EF-CAR-004-01', 'EF-CAR-004', 'Original', 'Honor', 'Original', 145, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Plástico', 'Negro', 'true'),
    ('EF-CAR-004-02', 'EF-CAR-004', 'Compatible', 'Genérica', 'Compatible', 85, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Plástico', 'Negro', 'true'),
    ('EF-AUD-001-01', 'EF-AUD-001', 'Original', 'Samsung', 'Original', 75, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Altavoz', 'Contacto', 'true'),
    ('EF-AUD-001-02', 'EF-AUD-001', 'Compatible', 'Genérica', 'Compatible', 45, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Altavoz', 'Contacto', 'true'),
    ('EF-AUD-002-01', 'EF-AUD-002', 'Original', 'Apple', 'Original', 110, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Auricular', 'Flex', 'true'),
    ('EF-AUD-002-02', 'EF-AUD-002', 'Compatible', 'Genérica', 'Compatible', 65, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Auricular', 'Flex', 'true'),
    ('EF-AUD-003-01', 'EF-AUD-003', 'Original', 'Xiaomi', 'Original', 65, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Altavoz', 'Contacto', 'false'),
    ('EF-AUD-003-02', 'EF-AUD-003', 'Compatible', 'Genérica', 'Compatible', 40, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Altavoz', 'Contacto', 'false'),
    ('EF-BOT-001-01', 'EF-BOT-001', 'Original', 'Samsung', 'Original', 70, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Encendido', 'Interno', 'true'),
    ('EF-BOT-001-02', 'EF-BOT-001', 'Compatible', 'Genérica', 'Compatible', 40, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Encendido', 'Interno', 'true'),
    ('EF-BOT-002-01', 'EF-BOT-002', 'Original', 'Apple', 'Original', 95, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Volumen', 'Interno', 'true'),
    ('EF-BOT-002-02', 'EF-BOT-002', 'Compatible', 'Genérica', 'Compatible', 55, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Volumen', 'Interno', 'true'),
    ('EF-BOT-003-01', 'EF-BOT-003', 'Original', 'Motorola', 'Original', 65, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Encendido', 'Interno', 'true'),
    ('EF-BOT-003-02', 'EF-BOT-003', 'Compatible', 'Genérica', 'Compatible', 40, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Encendido', 'Interno', 'true'),
    ('EF-SIM-001-01', 'EF-SIM-001', 'Original', 'Samsung', 'Original', 35, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Plástico'),
    ('EF-SIM-001-02', 'EF-SIM-001', 'Compatible', 'Genérica', 'Compatible', 20, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Plástico'),
    ('EF-SIM-002-01', 'EF-SIM-002', 'Original', 'Apple', 'Original', 45, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Metal'),
    ('EF-SIM-002-02', 'EF-SIM-002', 'Compatible', 'Genérica', 'Compatible', 25, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Metal'),
    ('EF-SIM-003-01', 'EF-SIM-003', 'Original', 'Xiaomi', 'Original', 30, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Plástico'),
    ('EF-SIM-003-02', 'EF-SIM-003', 'Compatible', 'Genérica', 'Compatible', 20, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Nano SIM', 'Negro', 'Plástico'),
    ('EF-CRI-001-01', 'EF-CRI-001', 'Original', 'Samsung', 'Original', 65, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CRI-001-02', 'EF-CRI-001', 'Compatible', 'Genérica', 'Compatible', 40, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CRI-002-01', 'EF-CRI-002', 'Original', 'Apple', 'Original', 75, 'ACTIVO', 'Original. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CRI-002-02', 'EF-CRI-002', 'Compatible', 'Genérica', 'Compatible', 45, 'ACTIVO', 'Compatible. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CRI-003-01', 'EF-CRI-003', 'Original', 'Xiaomi', 'Original', 45, 'INACTIVO', 'Original. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-CRI-003-02', 'EF-CRI-003', 'Compatible', 'Genérica', 'Compatible', 25, 'INACTIVO', 'Compatible. Datos de demostración.', 5, 'Vidrio', 'Negro', 'true'),
    ('EF-SOL-001-01', 'EF-SOL-001', 'QUICK', 'QUICK', NULL, 1250, 'ACTIVO', 'QUICK. Datos de demostración.', 2, '700', '220', 'Aire caliente'),
    ('EF-SOL-001-02', 'EF-SOL-001', 'YIHUA', 'YIHUA', NULL, 510, 'ACTIVO', 'YIHUA. Datos de demostración.', 2, '650', '220', 'Aire caliente'),
    ('EF-SOL-002-01', 'EF-SOL-002', 'ATTEN', 'ATTEN', NULL, 580, 'ACTIVO', 'ATTEN. Datos de demostración.', 2, '80', '220', 'Cautín digital'),
    ('EF-SOL-002-02', 'EF-SOL-002', 'Sugon', 'Sugon', NULL, 460, 'ACTIVO', 'Sugon. Datos de demostración.', 2, '75', '220', 'Cautín digital'),
    ('EF-SOL-003-01', 'EF-SOL-003', 'YIHUA', 'YIHUA', NULL, 820, 'ACTIVO', 'YIHUA. Datos de demostración.', 2, '750', '220', 'Aire y cautín'),
    ('EF-SOL-003-02', 'EF-SOL-003', 'BAKU', 'BAKU', NULL, 650, 'ACTIVO', 'BAKU. Datos de demostración.', 2, '700', '220', 'Aire y cautín'),
    ('EF-DES-001-01', 'EF-DES-001', 'RELIFE', 'RELIFE', NULL, 140, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Mixta', 'Acero', '24'),
    ('EF-DES-001-02', 'EF-DES-001', 'Mechanic', 'Mechanic', NULL, 115, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Mixta', 'Acero', '24'),
    ('EF-DES-002-01', 'EF-DES-002', 'Sunshine', 'Sunshine', NULL, 35, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'PH00', 'Acero', '1'),
    ('EF-DES-002-02', 'EF-DES-002', 'Genérica', 'Genérica', NULL, 18, 'INACTIVO', 'Genérica. Datos de demostración.', 8, 'PH00', 'Acero', '1'),
    ('EF-DES-003-01', 'EF-DES-003', 'QianLi', 'QianLi', NULL, 120, 'ACTIVO', 'QianLi. Datos de demostración.', 8, 'Pentalobe y tri-point', 'Acero', '5'),
    ('EF-DES-003-02', 'EF-DES-003', 'RELIFE', 'RELIFE', NULL, 95, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Pentalobe y tri-point', 'Acero', '5'),
    ('EF-MIC-001-01', 'EF-MIC-001', 'Mechanic', 'Mechanic', NULL, 2200, 'ACTIVO', 'Mechanic. Datos de demostración.', 2, 'Trinocular', '7x-45x', 'true'),
    ('EF-MIC-001-02', 'EF-MIC-001', 'Sunshine', 'Sunshine', NULL, 1900, 'ACTIVO', 'Sunshine. Datos de demostración.', 2, 'Trinocular', '7x-45x', 'true'),
    ('EF-MIC-002-01', 'EF-MIC-002', 'RELIFE', 'RELIFE', NULL, 780, 'ACTIVO', 'RELIFE. Datos de demostración.', 2, 'Digital', '10x-200x', 'true'),
    ('EF-MIC-002-02', 'EF-MIC-002', 'Genérica', 'Genérica', NULL, 490, 'ACTIVO', 'Genérica. Datos de demostración.', 2, 'Digital', '10x-160x', 'true'),
    ('EF-MIC-003-01', 'EF-MIC-003', 'Sunshine', 'Sunshine', NULL, 220, 'ACTIVO', 'Sunshine. Datos de demostración.', 2, 'Portátil', '60x-120x', 'true'),
    ('EF-MIC-003-02', 'EF-MIC-003', 'Genérica', 'Genérica', NULL, 110, 'ACTIVO', 'Genérica. Datos de demostración.', 2, 'Portátil', '60x', 'true'),
    ('EF-MUL-001-01', 'EF-MUL-001', 'UNI-T', 'UNI-T', NULL, 280, 'ACTIVO', 'UNI-T. Datos de demostración.', 8, 'Digital', '6000', 'true'),
    ('EF-MUL-001-02', 'EF-MUL-001', 'Mechanic', 'Mechanic', NULL, 180, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Digital', '4000', 'true'),
    ('EF-MUL-002-01', 'EF-MUL-002', 'UNI-T', 'UNI-T', NULL, 130, 'ACTIVO', 'UNI-T. Datos de demostración.', 8, 'Digital', '2000', 'true'),
    ('EF-MUL-002-02', 'EF-MUL-002', 'Genérica', 'Genérica', NULL, 75, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Digital', '2000', 'true'),
    ('EF-MUL-003-01', 'EF-MUL-003', 'UNI-T', 'UNI-T', NULL, 490, 'ACTIVO', 'UNI-T. Datos de demostración.', 8, 'Digital', '10000', 'true'),
    ('EF-MUL-003-02', 'EF-MUL-003', 'Sunshine', 'Sunshine', NULL, 370, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'Digital', '6000', 'true'),
    ('EF-APE-001-01', 'EF-APE-001', 'RELIFE', 'RELIFE', NULL, 35, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Plástico', 'Púas', '6'),
    ('EF-APE-001-02', 'EF-APE-001', 'Genérica', 'Genérica', NULL, 18, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Plástico', 'Púas', '6'),
    ('EF-APE-002-01', 'EF-APE-002', 'Mechanic', 'Mechanic', NULL, 55, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Acero', 'Espátula', '3'),
    ('EF-APE-002-02', 'EF-APE-002', 'Sunshine', 'Sunshine', NULL, 45, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'Acero', 'Espátula', '3'),
    ('EF-APE-003-01', 'EF-APE-003', 'QianLi', 'QianLi', NULL, 60, 'ACTIVO', 'QianLi. Datos de demostración.', 8, 'Silicona', 'Ventosa', '1'),
    ('EF-APE-003-02', 'EF-APE-003', 'Genérica', 'Genérica', NULL, 25, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Silicona', 'Ventosa', '1'),
    ('EF-FUE-001-01', 'EF-FUE-001', 'Sunshine', 'Sunshine', NULL, 600, 'ACTIVO', 'Sunshine. Datos de demostración.', 2, '30', '5', 'DC'),
    ('EF-FUE-001-02', 'EF-FUE-001', 'Genérica', 'Genérica', NULL, 430, 'ACTIVO', 'Genérica. Datos de demostración.', 2, '30', '5', 'DC'),
    ('EF-FUE-002-01', 'EF-FUE-002', 'YIHUA', 'YIHUA', NULL, 960, 'ACTIVO', 'YIHUA. Datos de demostración.', 2, '30', '10', 'DC'),
    ('EF-FUE-002-02', 'EF-FUE-002', 'BAKU', 'BAKU', NULL, 760, 'ACTIVO', 'BAKU. Datos de demostración.', 2, '30', '10', 'DC'),
    ('EF-FUE-003-01', 'EF-FUE-003', 'Sugon', 'Sugon', NULL, 450, 'ACTIVO', 'Sugon. Datos de demostración.', 2, '15', '3', 'DC'),
    ('EF-FUE-003-02', 'EF-FUE-003', 'Genérica', 'Genérica', NULL, 290, 'ACTIVO', 'Genérica. Datos de demostración.', 2, '15', '3', 'DC'),
    ('EF-ADH-001-01', 'EF-ADH-001', 'RELIFE', 'RELIFE', NULL, 35, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Flexible', '50', 'Transparente'),
    ('EF-ADH-001-02', 'EF-ADH-001', 'Genérica', 'Genérica', NULL, 20, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Flexible', '50', 'Transparente'),
    ('EF-ADH-002-01', 'EF-ADH-002', 'Mechanic', 'Mechanic', NULL, 40, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Flexible', '50', 'Negro'),
    ('EF-ADH-002-02', 'EF-ADH-002', 'Genérica', 'Genérica', NULL, 24, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Flexible', '50', 'Negro'),
    ('EF-ADH-003-01', 'EF-ADH-003', 'Sunshine', 'Sunshine', NULL, 60, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'UV', '10', 'Transparente'),
    ('EF-ADH-003-02', 'EF-ADH-003', 'Genérica', 'Genérica', NULL, 35, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'UV', '10', 'Transparente'),
    ('EF-FLX-001-01', 'EF-FLX-001', 'Mechanic', 'Mechanic', NULL, 55, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Gel', '10', 'Jeringa'),
    ('EF-FLX-001-02', 'EF-FLX-001', 'RELIFE', 'RELIFE', NULL, 48, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Gel', '10', 'Jeringa'),
    ('EF-FLX-002-01', 'EF-FLX-002', 'Sunshine', 'Sunshine', NULL, 45, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'Pasta', '30', 'Frasco'),
    ('EF-FLX-002-02', 'EF-FLX-002', 'Genérica', 'Genérica', NULL, 20, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Pasta', '30', 'Frasco'),
    ('EF-FLX-003-01', 'EF-FLX-003', 'RELIFE', 'RELIFE', NULL, 40, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Líquido', '20', 'Frasco'),
    ('EF-FLX-003-02', 'EF-FLX-003', 'Genérica', 'Genérica', NULL, 25, 'INACTIVO', 'Genérica. Datos de demostración.', 8, 'Líquido', '20', 'Frasco'),
    ('EF-EST-001-01', 'EF-EST-001', 'Mechanic', 'Mechanic', NULL, 85, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Sn63/Pb37', '50', '0.3'),
    ('EF-EST-001-02', 'EF-EST-001', 'RELIFE', 'RELIFE', NULL, 75, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Sn63/Pb37', '50', '0.3'),
    ('EF-EST-002-01', 'EF-EST-002', 'Sunshine', 'Sunshine', NULL, 110, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'Sn63/Pb37', '100', '0.8'),
    ('EF-EST-002-02', 'EF-EST-002', 'Genérica', 'Genérica', NULL, 65, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Sn63/Pb37', '100', '0.8'),
    ('EF-LIM-001-01', 'EF-LIM-001', 'RELIFE', 'RELIFE', NULL, 25, 'ACTIVO', 'RELIFE. Datos de demostración.', 8, 'Cepillo', 'Nylon', 'Unidad'),
    ('EF-LIM-001-02', 'EF-LIM-001', 'Genérica', 'Genérica', NULL, 12, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Cepillo', 'Nylon', 'Unidad'),
    ('EF-LIM-002-01', 'EF-LIM-002', 'Mechanic', 'Mechanic', NULL, 45, 'ACTIVO', 'Mechanic. Datos de demostración.', 8, 'Paños', 'Microfibra', 'Paquete de 50'),
    ('EF-LIM-002-02', 'EF-LIM-002', 'Genérica', 'Genérica', NULL, 25, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Paños', 'Microfibra', 'Paquete de 50'),
    ('EF-CIN-001-01', 'EF-CIN-001', 'Sunshine', 'Sunshine', NULL, 40, 'ACTIVO', 'Sunshine. Datos de demostración.', 8, 'Poliimida', '10', 'Ámbar'),
    ('EF-CIN-001-02', 'EF-CIN-001', 'Genérica', 'Genérica', NULL, 22, 'ACTIVO', 'Genérica. Datos de demostración.', 8, 'Poliimida', '10', 'Ámbar'),
    ('EF-CIN-002-01', 'EF-CIN-002', 'RELIFE', 'RELIFE', NULL, 35, 'INACTIVO', 'RELIFE. Datos de demostración.', 8, 'PET', '15', 'Negro'),
    ('EF-CIN-002-02', 'EF-CIN-002', 'Genérica', 'Genérica', NULL, 18, 'INACTIVO', 'Genérica. Datos de demostración.', 8, 'PET', '15', 'Negro');

-- 04. DESCRIPCIONES COMERCIALES POR TIPO DE PRODUCTO
UPDATE ef_variante AS v
SET descripcion = concat_ws(
    E'\n\n',
    CASE p.categoria
        WHEN 'Pantallas' THEN concat(
            'Módulo de pantalla para ', p.modelo, ' en versión ', lower(v.nombre),
            ', con panel ', v.valor_1, ' de ', v.valor_2, ' pulgadas.'
        )
        WHEN 'Baterías' THEN concat(
            'Batería interna de reemplazo para ', p.modelo, ' en versión ',
            lower(v.nombre), ', con capacidad de ', v.valor_1, ' mAh.'
        )
        WHEN 'Flex y conectores' THEN concat(
            v.nombre, ' para ', p.modelo, ', con conexión ', v.valor_1,
            ' y formato de ', lower(v.valor_2), '.'
        )
        WHEN 'Cámaras' THEN concat(
            'Módulo de cámara ', lower(v.valor_1), ' ', lower(v.valor_2),
            ' para ', p.modelo, ', en versión ', lower(v.nombre), '.'
        )
        WHEN 'Carcasas y tapas' THEN concat(
            'Tapa de reemplazo para ', p.modelo, ' en versión ', lower(v.nombre),
            ', fabricada en ', lower(v.valor_1), ' de color ', lower(v.valor_2), '.'
        )
        WHEN 'Altavoces y auriculares' THEN concat(
            v.nombre, ' para ', p.modelo, ', tipo ', lower(v.valor_1),
            ' con conexión ', lower(v.valor_2), '.'
        )
        WHEN 'Botones y sensores' THEN concat(
            v.nombre, ' para ', p.modelo, ' con función de ',
            lower(v.valor_1), ' y montaje ', lower(v.valor_2), '.'
        )
        WHEN 'Bandejas SIM' THEN concat(
            'Bandeja para ', v.valor_1, ' compatible con ', p.modelo,
            ', en versión ', lower(v.nombre), '.'
        )
        WHEN 'Cristales de cámara' THEN concat(
            'Cristal de cámara para ', p.modelo, ' en versión ', lower(v.nombre),
            ', con material ', lower(v.valor_1), '.'
        )
        WHEN 'Estaciones de soldadura' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', con potencia de ',
            v.valor_1, ' W y entrada de ', v.valor_2, ' V.'
        )
        WHEN 'Destornilladores' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', con puntas ',
            lower(v.valor_1), ' y ', v.valor_3, ' piezas.'
        )
        WHEN 'Microscopios' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', tipo ',
            lower(v.valor_1), ' y aumento ', v.valor_2, '.'
        )
        WHEN 'Multímetros' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', con lectura ',
            lower(v.valor_1), ' de ', v.valor_2, ' cuentas.'
        )
        WHEN 'Herramientas de apertura' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', fabricado en ',
            lower(v.valor_1), ' e incluye ', v.valor_3, ' piezas.'
        )
        WHEN 'Fuentes de alimentación' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', con salida ',
            v.valor_1, ' V / ', v.valor_2, ' A ', v.valor_3, '.'
        )
        WHEN 'Adhesivos' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', tipo ',
            lower(v.valor_1), ', presentación de ', v.valor_2,
            ' ml y color ', lower(v.valor_3), '.'
        )
        WHEN 'Flux' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', consistencia ',
            lower(v.valor_1), ', contenido de ', v.valor_2,
            ' g en presentación ', lower(v.valor_3), '.'
        )
        WHEN 'Estaño' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', aleación ',
            v.valor_1, ', peso de ', v.valor_2, ' g y diámetro de ',
            v.valor_3, ' mm.'
        )
        WHEN 'Consumibles de limpieza' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', material ',
            lower(v.valor_2), ' en presentación ', lower(v.valor_3), '.'
        )
        WHEN 'Cintas y aislantes' THEN concat(
            p.nombre, ' de la marca ', v.marca, ', fabricada en ',
            lower(v.valor_1), ', ancho de ', v.valor_2,
            ' mm y color ', lower(v.valor_3), '.'
        )
    END,
    CASE p.categoria
        WHEN 'Pantallas' THEN concat(
            E'## Contenido incluido\n',
            '- Módulo de pantalla con digitalizador táctil',
            E'\n- Marco: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'incluido' ELSE 'no incluido' END,
            E'\n\n## Compatibilidad\n- Diseñada para ', p.modelo,
            E'\n\n## Indicaciones\n- Verifica el modelo y el conector antes de instalar.'
        )
        WHEN 'Baterías' THEN concat(
            E'## Contenido incluido\n- Una batería interna de reemplazo',
            E'\n- Capacidad: ', v.valor_1, ' mAh',
            E'\n- Voltaje nominal: ', v.valor_2, ' V',
            E'\n- Tecnología: ', v.valor_3,
            E'\n\n## Compatibilidad\n- Diseñada para ', p.modelo,
            E'\n\n## Precauciones\n- Evita doblar, perforar o exponer la batería al calor.'
        )
        WHEN 'Flex y conectores' THEN concat(
            E'## Contenido incluido\n- Un flex de reemplazo',
            E'\n- Conexión: ', v.valor_1,
            E'\n- Componente: ', v.valor_2,
            E'\n- Micrófono incluido: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñado para ', p.modelo,
            E'\n\n## Indicaciones\n- Compara la posición de los conectores con la pieza original.'
        )
        WHEN 'Cámaras' THEN concat(
            E'## Contenido incluido\n- Un módulo de cámara de reemplazo',
            E'\n- Posición: ', v.valor_1,
            E'\n- Tipo de módulo: ', v.valor_2,
            E'\n- Flex incluido: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñado para ', p.modelo,
            E'\n\n## Precauciones\n- Manipula el lente y el conector con cuidado para evitar daños.'
        )
        WHEN 'Carcasas y tapas' THEN concat(
            E'## Contenido incluido\n- Una tapa trasera de reemplazo',
            E'\n- Material: ', v.valor_1,
            E'\n- Color: ', v.valor_2,
            E'\n- Adhesivo incluido: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñada para ', p.modelo,
            E'\n\n## Indicaciones\n- Comprueba el ajuste y las aberturas antes del montaje.'
        )
        WHEN 'Altavoces y auriculares' THEN concat(
            E'## Contenido incluido\n- Un componente de audio de reemplazo',
            E'\n- Tipo: ', v.valor_1,
            E'\n- Conexión: ', v.valor_2,
            E'\n- Junta incluida: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñado para ', p.modelo,
            E'\n\n## Indicaciones\n- Revisa el contacto y la posición del componente antes de cerrar el equipo.'
        )
        WHEN 'Botones y sensores' THEN concat(
            E'## Contenido incluido\n- Un flex de reemplazo',
            E'\n- Función: ', v.valor_1,
            E'\n- Tipo de montaje: ', v.valor_2,
            E'\n- Flex incluido: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñado para ', p.modelo,
            E'\n\n## Indicaciones\n- Comprueba el recorrido y la respuesta del botón después del montaje.'
        )
        WHEN 'Bandejas SIM' THEN concat(
            E'## Contenido incluido\n- Una bandeja para tarjeta SIM',
            E'\n- Formato: ', v.valor_1,
            E'\n- Color: ', v.valor_2,
            E'\n- Material: ', v.valor_3,
            E'\n\n## Compatibilidad\n- Diseñada para ', p.modelo,
            E'\n\n## Indicaciones\n- Inserta la bandeja en la orientación correcta, sin forzarla.'
        )
        WHEN 'Cristales de cámara' THEN concat(
            E'## Contenido incluido\n- Un cristal de cámara de reemplazo',
            E'\n- Material: ', v.valor_1,
            E'\n- Color del borde: ', v.valor_2,
            E'\n- Adhesivo incluido: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Compatibilidad\n- Diseñado para ', p.modelo,
            E'\n\n## Precauciones\n- Mantén limpia la superficie y evita tocar el adhesivo durante el montaje.'
        )
        WHEN 'Estaciones de soldadura' THEN concat(
            E'## Contenido incluido\n- Una estación de soldadura',
            E'\n- Tipo: ', v.valor_3,
            E'\n- Potencia: ', v.valor_1, ' W',
            E'\n- Voltaje de entrada: ', v.valor_2, ' V',
            E'\n\n## Indicaciones\n- Ajusta la temperatura y el flujo de aire según el trabajo.',
            E'\n\n## Precauciones\n- Utiliza la estación en un área ventilada y evita tocar las superficies calientes.'
        )
        WHEN 'Destornilladores' THEN concat(
            E'## Contenido incluido\n- ', v.valor_3, ' pieza(s) de ',
            lower(p.nombre), E'\n- Tipo de punta: ', v.valor_1,
            E'\n- Material: ', v.valor_2,
            E'\n\n## Indicaciones\n- Selecciona la punta que ajuste al tornillo y aplica presión controlada.',
            E'\n\n## Precauciones\n- Guarda las puntas secas y ordenadas después de usarlas.'
        )
        WHEN 'Microscopios' THEN concat(
            E'## Contenido incluido\n- Un microscopio de inspección',
            E'\n- Tipo: ', v.valor_1,
            E'\n- Aumento: ', v.valor_2,
            E'\n- Iluminación incluida: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Indicaciones\n- Ajusta el enfoque y la iluminación antes de inspeccionar la placa.',
            E'\n\n## Precauciones\n- Evita golpes y limpia las lentes con un paño adecuado.'
        )
        WHEN 'Multímetros' THEN concat(
            E'## Contenido incluido\n- Un multímetro digital',
            E'\n- Tipo: ', v.valor_1,
            E'\n- Resolución: ', v.valor_2, ' cuentas',
            E'\n- Continuidad sonora: ',
            CASE WHEN upper(v.valor_3) = 'TRUE' THEN 'sí' ELSE 'no' END,
            E'\n\n## Indicaciones\n- Selecciona la función y el rango antes de realizar cada medición.',
            E'\n\n## Precauciones\n- No excedas los rangos de medición especificados para el equipo.'
        )
        WHEN 'Herramientas de apertura' THEN concat(
            E'## Contenido incluido\n- ', v.valor_3, ' pieza(s) de ',
            lower(p.nombre), E'\n- Material: ', v.valor_1,
            E'\n- Tipo: ', v.valor_2,
            E'\n\n## Indicaciones\n- Trabaja alrededor del borde con movimientos suaves para separar las piezas.',
            E'\n\n## Precauciones\n- Evita introducir la herramienta profundamente en el dispositivo.'
        )
        WHEN 'Fuentes de alimentación' THEN concat(
            E'## Contenido incluido\n- Una fuente de alimentación regulable',
            E'\n- Voltaje máximo: ', v.valor_1, ' V',
            E'\n- Corriente máxima: ', v.valor_2, ' A',
            E'\n- Tipo de salida: ', v.valor_3,
            E'\n\n## Indicaciones\n- Configura voltaje y límite de corriente antes de conectar la carga.',
            E'\n\n## Precauciones\n- Verifica la polaridad y no superes los límites de salida.'
        )
        WHEN 'Adhesivos' THEN concat(
            E'## Contenido incluido\n- Adhesivo tipo ', lower(v.valor_1),
            E'\n- Contenido: ', v.valor_2, ' ml',
            E'\n- Color: ', v.valor_3,
            E'\n\n## Indicaciones\n- Aplica una capa uniforme sobre una superficie limpia y seca.',
            E'\n\n## Precauciones\n- Evita el contacto con ojos y piel, y conserva el envase cerrado.'
        )
        WHEN 'Flux' THEN concat(
            E'## Contenido incluido\n- Flux de consistencia ', lower(v.valor_1),
            E'\n- Contenido: ', v.valor_2, ' g',
            E'\n- Presentación: ', v.valor_3,
            E'\n\n## Indicaciones\n- Aplica una cantidad moderada en la zona que se va a soldar.',
            E'\n\n## Precauciones\n- Trabaja con ventilación y evita el contacto directo con el producto.'
        )
        WHEN 'Estaño' THEN concat(
            E'## Contenido incluido\n- Rollo de estaño, aleación ', v.valor_1,
            E'\n- Peso: ', v.valor_2, ' g',
            E'\n- Diámetro: ', v.valor_3, ' mm',
            E'\n\n## Indicaciones\n- Selecciona el diámetro adecuado para el tamaño de la unión.',
            E'\n\n## Precauciones\n- Evita inhalar los humos y lávate las manos después de soldar.'
        )
        WHEN 'Consumibles de limpieza' THEN concat(
            E'## Contenido incluido\n- ', lower(v.valor_1),
            E'\n- Material o composición: ', v.valor_2,
            E'\n- Presentación: ', v.valor_3,
            E'\n\n## Indicaciones\n- Utiliza el consumible sobre superficies compatibles y con movimientos suaves.',
            E'\n\n## Precauciones\n- Mantén el material limpio y protegido del polvo.'
        )
        WHEN 'Cintas y aislantes' THEN concat(
            E'## Contenido incluido\n- Cinta de ', lower(v.valor_1),
            E'\n- Ancho: ', v.valor_2, ' mm',
            E'\n- Color: ', v.valor_3,
            E'\n\n## Indicaciones\n- Corta la longitud necesaria y presiona la cinta sobre una superficie limpia.',
            E'\n\n## Precauciones\n- No cubras componentes que deban disipar calor.'
        )
    END
)
FROM ef_producto AS p
WHERE p.clave = v.clave_producto;

CREATE TEMP TABLE ef_campo (
    categoria TEXT NOT NULL,
    padre TEXT NOT NULL,
    orden INTEGER NOT NULL,
    nombre TEXT NOT NULL,
    tipo_dato TEXT NOT NULL,
    unidad TEXT,
    obligatorio BOOLEAN NOT NULL,
    PRIMARY KEY (categoria, padre, orden)
) ON COMMIT DROP;

INSERT INTO ef_campo VALUES
    ('Pantallas', 'Repuestos', 1, 'Tecnología', 'TEXTO', NULL, TRUE),
    ('Pantallas', 'Repuestos', 2, 'Tamaño', 'DECIMAL', 'pulgadas', TRUE),
    ('Pantallas', 'Repuestos', 3, 'Incluye marco', 'BOOLEANO', NULL, TRUE),
    ('Baterías', 'Repuestos', 1, 'Capacidad', 'ENTERO', 'mAh', TRUE),
    ('Baterías', 'Repuestos', 2, 'Voltaje nominal', 'DECIMAL', 'V', TRUE),
    ('Baterías', 'Repuestos', 3, 'Tecnología', 'TEXTO', NULL, TRUE),
    ('Flex y conectores', 'Repuestos', 1, 'Tipo de conexión', 'TEXTO', NULL, TRUE),
    ('Flex y conectores', 'Repuestos', 2, 'Componente', 'TEXTO', NULL, TRUE),
    ('Flex y conectores', 'Repuestos', 3, 'Incluye micrófono', 'BOOLEANO', NULL, TRUE),
    ('Cámaras', 'Repuestos', 1, 'Posición', 'TEXTO', NULL, TRUE),
    ('Cámaras', 'Repuestos', 2, 'Tipo de módulo', 'TEXTO', NULL, TRUE),
    ('Cámaras', 'Repuestos', 3, 'Incluye flex', 'BOOLEANO', NULL, TRUE),
    ('Carcasas y tapas', 'Repuestos', 1, 'Material', 'TEXTO', NULL, TRUE),
    ('Carcasas y tapas', 'Repuestos', 2, 'Color', 'TEXTO', NULL, TRUE),
    ('Carcasas y tapas', 'Repuestos', 3, 'Incluye adhesivo', 'BOOLEANO', NULL, TRUE),
    ('Altavoces y auriculares', 'Repuestos', 1, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Altavoces y auriculares', 'Repuestos', 2, 'Conexión', 'TEXTO', NULL, TRUE),
    ('Altavoces y auriculares', 'Repuestos', 3, 'Incluye junta', 'BOOLEANO', NULL, TRUE),
    ('Botones y sensores', 'Repuestos', 1, 'Función', 'TEXTO', NULL, TRUE),
    ('Botones y sensores', 'Repuestos', 2, 'Tipo de montaje', 'TEXTO', NULL, TRUE),
    ('Botones y sensores', 'Repuestos', 3, 'Incluye flex', 'BOOLEANO', NULL, TRUE),
    ('Bandejas SIM', 'Repuestos', 1, 'Formato SIM', 'TEXTO', NULL, TRUE),
    ('Bandejas SIM', 'Repuestos', 2, 'Color', 'TEXTO', NULL, TRUE),
    ('Bandejas SIM', 'Repuestos', 3, 'Material', 'TEXTO', NULL, TRUE),
    ('Cristales de cámara', 'Repuestos', 1, 'Material', 'TEXTO', NULL, TRUE),
    ('Cristales de cámara', 'Repuestos', 2, 'Color del borde', 'TEXTO', NULL, TRUE),
    ('Cristales de cámara', 'Repuestos', 3, 'Incluye adhesivo', 'BOOLEANO', NULL, TRUE),
    ('Estaciones de soldadura', 'Herramientas', 1, 'Potencia', 'ENTERO', 'W', TRUE),
    ('Estaciones de soldadura', 'Herramientas', 2, 'Voltaje de entrada', 'ENTERO', 'V', TRUE),
    ('Estaciones de soldadura', 'Herramientas', 3, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Destornilladores', 'Herramientas', 1, 'Tipo de punta', 'TEXTO', NULL, TRUE),
    ('Destornilladores', 'Herramientas', 2, 'Material', 'TEXTO', NULL, TRUE),
    ('Destornilladores', 'Herramientas', 3, 'Cantidad de piezas', 'ENTERO', 'unidades', TRUE),
    ('Microscopios', 'Herramientas', 1, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Microscopios', 'Herramientas', 2, 'Aumento', 'TEXTO', NULL, TRUE),
    ('Microscopios', 'Herramientas', 3, 'Incluye iluminación', 'BOOLEANO', NULL, TRUE),
    ('Multímetros', 'Herramientas', 1, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Multímetros', 'Herramientas', 2, 'Cuentas', 'ENTERO', 'cuentas', TRUE),
    ('Multímetros', 'Herramientas', 3, 'Continuidad sonora', 'BOOLEANO', NULL, TRUE),
    ('Herramientas de apertura', 'Herramientas', 1, 'Material', 'TEXTO', NULL, TRUE),
    ('Herramientas de apertura', 'Herramientas', 2, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Herramientas de apertura', 'Herramientas', 3, 'Cantidad de piezas', 'ENTERO', 'unidades', TRUE),
    ('Fuentes de alimentación', 'Herramientas', 1, 'Voltaje máximo', 'DECIMAL', 'V', TRUE),
    ('Fuentes de alimentación', 'Herramientas', 2, 'Corriente máxima', 'DECIMAL', 'A', TRUE),
    ('Fuentes de alimentación', 'Herramientas', 3, 'Tipo de salida', 'TEXTO', NULL, TRUE),
    ('Adhesivos', 'Insumos', 1, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Adhesivos', 'Insumos', 2, 'Contenido', 'DECIMAL', 'ml', TRUE),
    ('Adhesivos', 'Insumos', 3, 'Color', 'TEXTO', NULL, TRUE),
    ('Flux', 'Insumos', 1, 'Consistencia', 'TEXTO', NULL, TRUE),
    ('Flux', 'Insumos', 2, 'Contenido', 'DECIMAL', 'g', TRUE),
    ('Flux', 'Insumos', 3, 'Presentación', 'TEXTO', NULL, TRUE),
    ('Estaño', 'Insumos', 1, 'Aleación', 'TEXTO', NULL, TRUE),
    ('Estaño', 'Insumos', 2, 'Peso', 'DECIMAL', 'g', TRUE),
    ('Estaño', 'Insumos', 3, 'Diámetro', 'DECIMAL', 'mm', TRUE),
    ('Consumibles de limpieza', 'Insumos', 1, 'Tipo', 'TEXTO', NULL, TRUE),
    ('Consumibles de limpieza', 'Insumos', 2, 'Material o composición', 'TEXTO', NULL, TRUE),
    ('Consumibles de limpieza', 'Insumos', 3, 'Presentación', 'TEXTO', NULL, TRUE),
    ('Cintas y aislantes', 'Insumos', 1, 'Material', 'TEXTO', NULL, TRUE),
    ('Cintas y aislantes', 'Insumos', 2, 'Ancho', 'DECIMAL', 'mm', TRUE),
    ('Cintas y aislantes', 'Insumos', 3, 'Color', 'TEXTO', NULL, TRUE);

-- 02. VALIDACION DE DEPENDENCIAS
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM ef_producto p
        WHERE NOT EXISTS (
            SELECT 1 FROM categoria_producto c
            JOIN categoria_producto padre ON padre.id = c.id_categoria_padre
            WHERE c.nombre = p.categoria AND padre.nombre = p.padre
              AND padre.id_categoria_padre IS NULL
        )
    ) THEN
        RAISE EXCEPTION 'Faltan categorias de 02_datos_maestros.sql';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ef_variante v
        WHERE NOT EXISTS (SELECT 1 FROM marca WHERE nombre = v.marca)
    ) THEN
        RAISE EXCEPTION 'Faltan marcas de 02_datos_maestros.sql';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ef_producto p
        WHERE p.equipo IS NOT NULL AND NOT EXISTS (
            SELECT 1 FROM equipo e
            JOIN marca m ON m.id = e.id_marca
            WHERE e.nombre = p.equipo AND m.nombre = p.marca_equipo AND e.modelo IS NULL
        )
    ) THEN
        RAISE EXCEPTION 'Faltan equipos de 02_datos_maestros.sql';
    END IF;
    IF EXISTS (SELECT 1 FROM producto p JOIN ef_producto d ON lower(p.nombre) = lower(d.nombre))
       OR EXISTS (SELECT 1 FROM variante_producto v JOIN ef_variante d ON v.codigo = d.codigo) THEN
        RAISE EXCEPTION 'El catalogo de prueba ya existe o tiene nombres/codigos en conflicto';
    END IF;
END;
$$;

-- 03. PRODUCTOS
INSERT INTO producto (nombre, modelo, descripcion, estado, id_categoria_producto)
SELECT p.nombre, p.modelo, p.descripcion, p.estado,
       (SELECT c.id
        FROM categoria_producto c
        JOIN categoria_producto padre ON padre.id = c.id_categoria_padre
        WHERE c.nombre = p.categoria AND padre.nombre = p.padre
          AND padre.id_categoria_padre IS NULL)
FROM ef_producto p
ORDER BY p.clave;

-- 04. VARIANTES (stock inicial en cero)
INSERT INTO variante_producto
    (codigo, nombre, calidad, precio, estado, descripcion, stock, stock_minimo, id_producto, id_marca)
SELECT v.codigo, v.nombre, v.calidad, v.precio, v.estado, v.descripcion,
       0, v.stock_minimo,
       (SELECT id FROM producto WHERE nombre = p.nombre),
       (SELECT id FROM marca WHERE nombre = v.marca)
FROM ef_variante v
JOIN ef_producto p ON p.clave = v.clave_producto
ORDER BY v.codigo;

-- 05. CAMPOS DINAMICOS
INSERT INTO campo_categoria (nombre, tipo_dato, unidad, obligatorio, orden, id_categoria_producto)
SELECT f.nombre, f.tipo_dato, f.unidad, f.obligatorio, f.orden,
       (SELECT c.id
        FROM categoria_producto c
        JOIN categoria_producto padre ON padre.id = c.id_categoria_padre
        WHERE c.nombre = f.categoria AND padre.nombre = f.padre
          AND padre.id_categoria_padre IS NULL)
FROM ef_campo f
ORDER BY f.categoria, f.orden;

-- 06. VALORES DE ESPECIFICACION
INSERT INTO valor_especificacion (id_variante_producto, id_campo_categoria, valor)
SELECT v.id, c.id, datos.valor
FROM ef_variante d
JOIN variante_producto v ON v.codigo = d.codigo
JOIN producto p ON p.id = v.id_producto
CROSS JOIN LATERAL (VALUES (1, d.valor_1), (2, d.valor_2), (3, d.valor_3)) AS datos(orden, valor)
JOIN campo_categoria c ON c.id_categoria_producto = p.id_categoria_producto
                       AND c.orden = datos.orden;

-- 07. COMPATIBILIDAD (solo repuestos asociados a un modelo)
INSERT INTO compatibilidad (id_producto, id_equipo, observacion)
SELECT (SELECT id FROM producto WHERE nombre = d.nombre),
       (SELECT e.id FROM equipo e
        JOIN marca m ON m.id = e.id_marca
        WHERE e.nombre = d.equipo AND m.nombre = d.marca_equipo
          AND e.modelo IS NULL),
       'Compatibilidad de demostración; verificar revisión del repuesto antes de uso real.'
FROM ef_producto d
WHERE d.equipo IS NOT NULL;

-- 08. IMAGENES TEMPORALES
-- URLs de marcadores externos. Sustituir por fotografias reales al disponer de ellas.
INSERT INTO imagen_variante (ruta_url, orden, id_variante_producto)
SELECT 'https://placehold.co/600x600/e5e7eb/374151/png?text=' || v.codigo,
       1, v.id
FROM variante_producto v
JOIN ef_variante d ON v.codigo = d.codigo;

INSERT INTO imagen_variante (ruta_url, orden, id_variante_producto)
SELECT 'https://placehold.co/600x600/dbeafe/1e40af/png?text=' || v.codigo || '+Vista+2',
       2, v.id
FROM variante_producto v
JOIN ef_variante d ON v.codigo = d.codigo
ORDER BY v.codigo
LIMIT 100;

-- 09. VERIFICACION ANTES DE CONFIRMAR
DO $$
BEGIN
    IF (SELECT COUNT(*) FROM producto p JOIN ef_producto d ON p.nombre = d.nombre) <> 120
       OR (SELECT COUNT(*) FROM variante_producto v JOIN ef_variante d ON v.codigo = d.codigo) <> 250
       OR (SELECT COUNT(*) FROM valor_especificacion e
           JOIN variante_producto v ON v.id = e.id_variante_producto
           JOIN ef_variante d ON v.codigo = d.codigo) <> 750
       OR (SELECT COUNT(*) FROM compatibilidad c JOIN producto p ON p.id = c.id_producto
           JOIN ef_producto d ON p.nombre = d.nombre) <> 90
       OR (SELECT COUNT(*) FROM imagen_variante i
           JOIN variante_producto v ON v.id = i.id_variante_producto
           JOIN ef_variante d ON v.codigo = d.codigo) <> 350 THEN
        RAISE EXCEPTION 'La carga del catalogo esta incompleta';
    END IF;
END;
$$;

COMMIT;
