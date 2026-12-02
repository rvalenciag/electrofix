-- ElectroFix - Operaciones comerciales de prueba
-- Ejecutar después de 04_datos_inventario.sql.
-- El plazo configurable de reservas se interpreta en horas.

BEGIN;

LOCK TABLE compra, detalle_compra, cambio_producto, pago, movimiento_stock, variante_producto
IN SHARE ROW EXCLUSIVE MODE;

-- 01. OPERACIONES Y DETALLES DE PRUEBA
CREATE TEMP TABLE ef_operacion (
    numero INTEGER PRIMARY KEY,
    tipo TEXT NOT NULL,
    estado TEXT NOT NULL,
    modalidad TEXT NOT NULL,
    minutos_atras INTEGER NOT NULL,
    correo_cliente TEXT,
    correo_vendedor TEXT,
    metodo_pos TEXT,
    cancelado_con_anticipo BOOLEAN NOT NULL,
    reintento BOOLEAN NOT NULL,
    metodo_saldo TEXT,
    saldo_qr_dinamico BOOLEAN NOT NULL,
    id_compra BIGINT
) ON COMMIT DROP;

INSERT INTO ef_operacion
    (numero, tipo, estado, modalidad, minutos_atras, correo_cliente, correo_vendedor,
     metodo_pos, cancelado_con_anticipo, reintento, metodo_saldo, saldo_qr_dinamico)
VALUES
    (1, 'POS', 'ENTREGADO', 'RETIRO', 7471, 'cliente01@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (2, 'POS', 'ENTREGADO', 'RETIRO', 26045, 'cliente02@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (3, 'POS', 'ENTREGADO', 'RETIRO', 44694, 'cliente03@electrofix.test', 'vendedor03@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (4, 'POS', 'ENTREGADO', 'RETIRO', 63372, NULL, 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (5, 'POS', 'ENTREGADO', 'RETIRO', 82204, 'cliente05@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (6, 'POS', 'ENTREGADO', 'RETIRO', 100890, 'cliente06@electrofix.test', 'vendedor01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (7, 'POS', 'ENTREGADO', 'RETIRO', 11862, 'cliente07@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (8, 'POS', 'ENTREGADO', 'RETIRO', 30384, NULL, 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (9, 'POS', 'ENTREGADO', 'RETIRO', 48977, 'cliente09@electrofix.test', 'admin01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (10, 'POS', 'ENTREGADO', 'RETIRO', 67795, 'cliente10@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (11, 'POS', 'ENTREGADO', 'RETIRO', 86746, 'cliente11@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (12, 'POS', 'ENTREGADO', 'RETIRO', 105253, NULL, 'vendedor02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (13, 'POS', 'ENTREGADO', 'RETIRO', 15967, 'cliente13@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (14, 'POS', 'ENTREGADO', 'RETIRO', 34574, 'cliente14@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (15, 'POS', 'ENTREGADO', 'RETIRO', 53632, 'cliente15@electrofix.test', 'admin02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (16, 'POS', 'ENTREGADO', 'RETIRO', 72213, NULL, 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (17, 'POS', 'ENTREGADO', 'RETIRO', 91017, 'cliente17@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (18, 'POS', 'ENTREGADO', 'RETIRO', 109712, 'cliente18@electrofix.test', 'vendedor03@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (19, 'POS', 'ENTREGADO', 'RETIRO', 20276, 'cliente19@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (20, 'POS', 'ENTREGADO', 'RETIRO', 38892, NULL, 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (21, 'POS', 'ENTREGADO', 'RETIRO', 57749, 'cliente21@electrofix.test', 'vendedor01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (22, 'POS', 'ENTREGADO', 'RETIRO', 76450, 'cliente22@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (23, 'POS', 'ENTREGADO', 'RETIRO', 95331, 'cliente23@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (24, 'POS', 'ENTREGADO', 'RETIRO', 113842, NULL, 'admin01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (25, 'POS', 'ENTREGADO', 'RETIRO', 24683, 'cliente25@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (26, 'POS', 'ENTREGADO', 'RETIRO', 43312, 'cliente26@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (27, 'POS', 'ENTREGADO', 'RETIRO', 62077, 'cliente27@electrofix.test', 'vendedor02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (28, 'POS', 'ENTREGADO', 'RETIRO', 80809, NULL, 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (29, 'POS', 'ENTREGADO', 'RETIRO', 99658, 'cliente01@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (30, 'POS', 'ENTREGADO', 'RETIRO', 10249, 'cliente02@electrofix.test', 'admin02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (31, 'POS', 'ENTREGADO', 'RETIRO', 29064, 'cliente03@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (32, 'POS', 'ENTREGADO', 'RETIRO', 47771, NULL, 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (33, 'POS', 'ENTREGADO', 'RETIRO', 66356, 'cliente05@electrofix.test', 'vendedor03@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (34, 'POS', 'ENTREGADO', 'RETIRO', 85304, 'cliente06@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (35, 'POS', 'ENTREGADO', 'RETIRO', 103990, 'cliente07@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (36, 'POS', 'ENTREGADO', 'RETIRO', 14451, NULL, 'vendedor01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (37, 'POS', 'ENTREGADO', 'RETIRO', 33441, 'cliente09@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (38, 'POS', 'ENTREGADO', 'RETIRO', 51975, 'cliente10@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (39, 'POS', 'ENTREGADO', 'RETIRO', 70628, 'cliente11@electrofix.test', 'admin01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (40, 'POS', 'ENTREGADO', 'RETIRO', 89456, NULL, 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (41, 'POS', 'ENTREGADO', 'RETIRO', 108240, 'cliente13@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (42, 'POS', 'ENTREGADO', 'RETIRO', 19045, 'cliente14@electrofix.test', 'vendedor02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (43, 'POS', 'ENTREGADO', 'RETIRO', 37550, 'cliente15@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (44, 'POS', 'ENTREGADO', 'RETIRO', 56188, NULL, 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (45, 'POS', 'ENTREGADO', 'RETIRO', 74949, 'cliente17@electrofix.test', 'admin02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (46, 'POS', 'ENTREGADO', 'RETIRO', 93744, 'cliente18@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (47, 'POS', 'ENTREGADO', 'RETIRO', 112486, 'cliente19@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (48, 'POS', 'ENTREGADO', 'RETIRO', 23127, NULL, 'vendedor03@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (49, 'POS', 'ENTREGADO', 'RETIRO', 41880, 'cliente21@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (50, 'POS', 'ENTREGADO', 'RETIRO', 60764, 'cliente22@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (51, 'POS', 'ENTREGADO', 'RETIRO', 79493, 'cliente23@electrofix.test', 'vendedor01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (52, 'POS', 'ENTREGADO', 'RETIRO', 98236, NULL, 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (53, 'POS', 'ENTREGADO', 'RETIRO', 8801, 'cliente25@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (54, 'POS', 'ENTREGADO', 'RETIRO', 27362, 'cliente26@electrofix.test', 'admin01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (55, 'POS', 'ENTREGADO', 'RETIRO', 46241, 'cliente27@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (56, 'POS', 'ENTREGADO', 'RETIRO', 65009, NULL, 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (57, 'POS', 'ENTREGADO', 'RETIRO', 83856, 'cliente01@electrofix.test', 'vendedor02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (58, 'POS', 'ENTREGADO', 'RETIRO', 102600, 'cliente02@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (59, 'POS', 'ENTREGADO', 'RETIRO', 13282, 'cliente03@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (60, 'POS', 'ENTREGADO', 'RETIRO', 31806, NULL, 'admin02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (61, 'POS', 'ENTREGADO', 'RETIRO', 50536, 'cliente05@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (62, 'POS', 'ENTREGADO', 'RETIRO', 69452, 'cliente06@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (63, 'POS', 'ENTREGADO', 'RETIRO', 88121, 'cliente07@electrofix.test', 'vendedor03@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (64, 'POS', 'ENTREGADO', 'RETIRO', 106826, NULL, 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (65, 'POS', 'ENTREGADO', 'RETIRO', 17460, 'cliente09@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (66, 'POS', 'ENTREGADO', 'RETIRO', 36330, 'cliente10@electrofix.test', 'vendedor01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (67, 'POS', 'ENTREGADO', 'RETIRO', 55074, 'cliente11@electrofix.test', 'vendedor02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (68, 'POS', 'ENTREGADO', 'RETIRO', 73570, NULL, 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (69, 'POS', 'ENTREGADO', 'RETIRO', 92428, 'cliente13@electrofix.test', 'admin01@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (70, 'POS', 'ENTREGADO', 'RETIRO', 111045, 'cliente14@electrofix.test', 'admin02@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (71, 'POS', 'ENTREGADO', 'RETIRO', 21885, 'cliente15@electrofix.test', 'vendedor01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (72, 'POS', 'ENTREGADO', 'RETIRO', 40624, NULL, 'vendedor02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (73, 'POS', 'ENTREGADO', 'RETIRO', 59075, 'cliente17@electrofix.test', 'vendedor03@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (74, 'POS', 'ENTREGADO', 'RETIRO', 77831, 'cliente18@electrofix.test', 'admin01@electrofix.test', 'EFECTIVO', FALSE, FALSE, NULL, FALSE),
    (75, 'POS', 'ENTREGADO', 'RETIRO', 96500, 'cliente19@electrofix.test', 'admin02@electrofix.test', 'QR', FALSE, FALSE, NULL, FALSE),
    (76, 'WEB', 'ENTREGADO', 'ENVIO', 7203, 'cliente20@electrofix.test', NULL, NULL, FALSE, TRUE, NULL, FALSE),
    (77, 'WEB', 'ENTREGADO', 'RETIRO', 31829, 'cliente21@electrofix.test', NULL, NULL, FALSE, TRUE, NULL, FALSE),
    (78, 'WEB', 'ENTREGADO', 'ENVIO', 56204, 'cliente22@electrofix.test', NULL, NULL, FALSE, TRUE, NULL, FALSE),
    (79, 'WEB', 'ENTREGADO', 'RETIRO', 80825, 'cliente23@electrofix.test', NULL, NULL, FALSE, TRUE, NULL, FALSE),
    (80, 'WEB', 'ENTREGADO', 'ENVIO', 105468, 'cliente24@electrofix.test', NULL, NULL, FALSE, TRUE, NULL, FALSE),
    (81, 'WEB', 'ENTREGADO', 'RETIRO', 25983, 'cliente25@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (82, 'WEB', 'ENTREGADO', 'ENVIO', 50482, 'cliente26@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (83, 'WEB', 'ENTREGADO', 'RETIRO', 75021, 'cliente27@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (84, 'WEB', 'ENTREGADO', 'ENVIO', 99577, 'cliente28@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (85, 'WEB', 'ENTREGADO', 'RETIRO', 20447, 'cliente01@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (86, 'WEB', 'ENTREGADO', 'ENVIO', 44887, 'cliente02@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (87, 'WEB', 'ENTREGADO', 'RETIRO', 69196, 'cliente03@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (88, 'WEB', 'ENTREGADO', 'ENVIO', 93906, 'cliente04@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (89, 'WEB', 'ENTREGADO', 'RETIRO', 14596, 'cliente05@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (90, 'WEB', 'ENTREGADO', 'ENVIO', 39172, 'cliente06@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (91, 'WEB', 'ENTREGADO', 'RETIRO', 63595, 'cliente07@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (92, 'WEB', 'ENTREGADO', 'ENVIO', 87877, 'cliente08@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (93, 'WEB', 'ENTREGADO', 'RETIRO', 8716, 'cliente09@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (94, 'WEB', 'ENTREGADO', 'ENVIO', 33143, 'cliente10@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (95, 'WEB', 'ENTREGADO', 'RETIRO', 57716, 'cliente11@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (96, 'WEB', 'ENTREGADO', 'ENVIO', 82176, 'cliente12@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (97, 'WEB', 'ENTREGADO', 'RETIRO', 106662, 'cliente13@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (98, 'WEB', 'ENTREGADO', 'ENVIO', 27674, 'cliente14@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (99, 'WEB', 'ENTREGADO', 'RETIRO', 51942, 'cliente15@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (100, 'WEB', 'ENTREGADO', 'ENVIO', 76467, 'cliente16@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (101, 'WEB', 'DESPACHADO', 'ENVIO', 802, 'cliente17@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (102, 'WEB', 'DESPACHADO', 'ENVIO', 600, 'cliente18@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (103, 'WEB', 'DESPACHADO', 'ENVIO', 1385, 'cliente19@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (104, 'WEB', 'DESPACHADO', 'ENVIO', 1387, 'cliente20@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (105, 'WEB', 'DESPACHADO', 'ENVIO', 1449, 'cliente21@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (106, 'WEB', 'LISTO_PARA_RETIRO', 'RETIRO', 1409, 'cliente22@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (107, 'WEB', 'LISTO_PARA_RETIRO', 'RETIRO', 1526, 'cliente23@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (108, 'WEB', 'LISTO_PARA_RETIRO', 'RETIRO', 524, 'cliente24@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (109, 'WEB', 'LISTO_PARA_RETIRO', 'RETIRO', 1205, 'cliente25@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (110, 'WEB', 'EN_PREPARACION', 'ENVIO', 1149, 'cliente26@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (111, 'WEB', 'EN_PREPARACION', 'RETIRO', 970, 'cliente27@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (112, 'WEB', 'EN_PREPARACION', 'ENVIO', 235, 'cliente28@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (113, 'WEB', 'EN_PREPARACION', 'RETIRO', 173, 'cliente01@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (114, 'WEB', 'PENDIENTE', 'ENVIO', 1625, 'cliente02@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (115, 'WEB', 'PENDIENTE', 'RETIRO', 1666, 'cliente03@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (116, 'WEB', 'PENDIENTE', 'ENVIO', 1586, 'cliente04@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (117, 'WEB', 'PENDIENTE_PAGO', 'ENVIO', 8, 'cliente05@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (118, 'WEB', 'PENDIENTE_PAGO', 'RETIRO', 3, 'cliente06@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (119, 'WEB', 'CANCELADO', 'RETIRO', 11701, 'cliente07@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (120, 'WEB', 'CANCELADO', 'RETIRO', 13212, 'cliente08@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (121, 'RESERVA', 'ENTREGADO', 'RETIRO', 11525, 'cliente09@electrofix.test', NULL, NULL, FALSE, TRUE, 'QR', TRUE),
    (122, 'RESERVA', 'ENTREGADO', 'RETIRO', 24664, 'cliente10@electrofix.test', NULL, NULL, FALSE, TRUE, 'EFECTIVO', FALSE),
    (123, 'RESERVA', 'ENTREGADO', 'RETIRO', 37592, 'cliente11@electrofix.test', NULL, NULL, FALSE, TRUE, 'QR', FALSE),
    (124, 'RESERVA', 'ENTREGADO', 'RETIRO', 50552, 'cliente12@electrofix.test', NULL, NULL, FALSE, TRUE, 'EFECTIVO', FALSE),
    (125, 'RESERVA', 'ENTREGADO', 'RETIRO', 63678, 'cliente13@electrofix.test', NULL, NULL, FALSE, TRUE, 'QR', TRUE),
    (126, 'RESERVA', 'ENTREGADO', 'RETIRO', 76525, 'cliente14@electrofix.test', NULL, NULL, FALSE, FALSE, 'EFECTIVO', FALSE),
    (127, 'RESERVA', 'ENTREGADO', 'RETIRO', 89600, 'cliente15@electrofix.test', NULL, NULL, FALSE, FALSE, 'QR', FALSE),
    (128, 'RESERVA', 'ENTREGADO', 'RETIRO', 102424, 'cliente16@electrofix.test', NULL, NULL, FALSE, FALSE, 'EFECTIVO', FALSE),
    (129, 'RESERVA', 'ENTREGADO', 'RETIRO', 21634, 'cliente17@electrofix.test', NULL, NULL, FALSE, FALSE, 'QR', TRUE),
    (130, 'RESERVA', 'ENTREGADO', 'RETIRO', 34682, 'cliente18@electrofix.test', NULL, NULL, FALSE, FALSE, 'EFECTIVO', FALSE),
    (131, 'RESERVA', 'ENTREGADO', 'RETIRO', 47684, 'cliente19@electrofix.test', NULL, NULL, FALSE, FALSE, 'QR', FALSE),
    (132, 'RESERVA', 'ENTREGADO', 'RETIRO', 60668, 'cliente20@electrofix.test', NULL, NULL, FALSE, FALSE, 'EFECTIVO', FALSE),
    (133, 'RESERVA', 'ENTREGADO', 'RETIRO', 73742, 'cliente21@electrofix.test', NULL, NULL, FALSE, FALSE, 'QR', TRUE),
    (134, 'RESERVA', 'ENTREGADO', 'RETIRO', 86646, 'cliente22@electrofix.test', NULL, NULL, FALSE, FALSE, 'EFECTIVO', FALSE),
    (135, 'RESERVA', 'LISTO_PARA_RETIRO', 'RETIRO', 316, 'cliente23@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (136, 'RESERVA', 'LISTO_PARA_RETIRO', 'RETIRO', 149, 'cliente24@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (137, 'RESERVA', 'LISTO_PARA_RETIRO', 'RETIRO', 301, 'cliente25@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (138, 'RESERVA', 'EN_PREPARACION', 'RETIRO', 313, 'cliente26@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (139, 'RESERVA', 'EN_PREPARACION', 'RETIRO', 350, 'cliente27@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (140, 'RESERVA', 'EN_PREPARACION', 'RETIRO', 298, 'cliente28@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (141, 'RESERVA', 'PENDIENTE', 'RETIRO', 66, 'cliente01@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (142, 'RESERVA', 'PENDIENTE', 'RETIRO', 236, 'cliente02@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (143, 'RESERVA', 'PENDIENTE', 'RETIRO', 116, 'cliente03@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (144, 'RESERVA', 'CANCELADO', 'RETIRO', 17404, 'cliente04@electrofix.test', NULL, NULL, TRUE, FALSE, NULL, FALSE),
    (145, 'RESERVA', 'CANCELADO', 'RETIRO', 19063, 'cliente05@electrofix.test', NULL, NULL, TRUE, FALSE, NULL, FALSE),
    (146, 'RESERVA', 'CANCELADO', 'RETIRO', 20261, 'cliente06@electrofix.test', NULL, NULL, TRUE, FALSE, NULL, FALSE),
    (147, 'RESERVA', 'CANCELADO', 'RETIRO', 21818, 'cliente07@electrofix.test', NULL, NULL, TRUE, FALSE, NULL, FALSE),
    (148, 'RESERVA', 'CANCELADO', 'RETIRO', 10242, 'cliente08@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (149, 'RESERVA', 'CANCELADO', 'RETIRO', 11540, 'cliente09@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE),
    (150, 'RESERVA', 'PENDIENTE_PAGO', 'RETIRO', 5, 'cliente10@electrofix.test', NULL, NULL, FALSE, FALSE, NULL, FALSE);

CREATE TEMP TABLE ef_detalle (
    numero INTEGER NOT NULL REFERENCES ef_operacion (numero),
    renglon INTEGER NOT NULL,
    codigo TEXT NOT NULL,
    cantidad INTEGER NOT NULL CHECK (cantidad > 0),
    precio NUMERIC(12,2) NOT NULL CHECK (precio > 0),
    PRIMARY KEY (numero, renglon),
    UNIQUE (numero, codigo)
) ON COMMIT DROP;

INSERT INTO ef_detalle VALUES
    (1, 1, 'EF-PAN-024-01', 1, 200),
    (1, 2, 'EF-CAM-002-01', 2, 230),
    (1, 3, 'EF-PAN-013-03', 3, 260),
    (2, 1, 'EF-BAT-018-02', 2, 210),
    (2, 2, 'EF-BAT-016-01', 1, 250),
    (2, 3, 'EF-PAN-009-01', 3, 460),
    (3, 1, 'EF-PAN-012-02', 1, 320),
    (3, 2, 'EF-FLX-002-02', 1, 20),
    (4, 1, 'EF-BAT-009-01', 1, 195),
    (4, 2, 'EF-PAN-025-02', 3, 100),
    (4, 3, 'EF-FLE-001-02', 1, 55),
    (5, 1, 'EF-FLE-001-01', 2, 90),
    (5, 2, 'EF-EST-001-02', 1, 75),
    (5, 3, 'EF-MIC-003-01', 1, 220),
    (6, 1, 'EF-PAN-011-03', 2, 180),
    (6, 2, 'EF-BOT-002-01', 1, 95),
    (7, 1, 'EF-PAN-010-03', 3, 195),
    (7, 2, 'EF-FLX-002-02', 1, 20),
    (7, 3, 'EF-CRI-002-01', 1, 75),
    (8, 1, 'EF-BOT-001-01', 1, 70),
    (8, 2, 'EF-CAM-002-01', 3, 230),
    (8, 3, 'EF-CAR-001-01', 1, 130),
    (9, 1, 'EF-CAM-002-02', 1, 140),
    (9, 2, 'EF-BAT-014-01', 1, 220),
    (10, 1, 'EF-PAN-007-01', 1, 430),
    (10, 2, 'EF-BAT-001-01', 2, 130),
    (10, 3, 'EF-PAN-016-01', 1, 340),
    (11, 1, 'EF-PAN-004-02', 1, 120),
    (11, 2, 'EF-SOL-002-02', 2, 460),
    (11, 3, 'EF-PAN-013-02', 1, 375),
    (12, 1, 'EF-BAT-016-01', 1, 250),
    (12, 2, 'EF-PAN-009-01', 1, 460),
    (13, 1, 'EF-DES-003-02', 1, 95),
    (13, 2, 'EF-APE-001-02', 2, 18),
    (13, 3, 'EF-FUE-001-02', 2, 430),
    (14, 1, 'EF-PAN-014-02', 3, 420),
    (14, 2, 'EF-SIM-002-02', 1, 25),
    (14, 3, 'EF-CRI-001-01', 1, 65),
    (15, 1, 'EF-BAT-011-02', 1, 105),
    (15, 2, 'EF-AUD-001-01', 1, 75),
    (16, 1, 'EF-BAT-023-01', 1, 145),
    (16, 2, 'EF-DES-003-01', 2, 120),
    (16, 3, 'EF-BAT-002-01', 1, 135),
    (17, 1, 'EF-MUL-002-02', 3, 75),
    (17, 2, 'EF-APE-003-01', 1, 60),
    (17, 3, 'EF-MUL-003-01', 1, 490),
    (18, 1, 'EF-PAN-002-02', 3, 130),
    (18, 2, 'EF-CAR-001-02', 1, 80),
    (19, 1, 'EF-PAN-025-02', 2, 100),
    (19, 2, 'EF-PAN-031-01', 1, 440),
    (19, 3, 'EF-BAT-010-02', 2, 155),
    (20, 1, 'EF-DES-002-01', 1, 35),
    (20, 2, 'EF-PAN-019-01', 2, 430),
    (20, 3, 'EF-BAT-006-02', 2, 100),
    (21, 1, 'EF-CAR-001-02', 1, 80),
    (21, 2, 'EF-PAN-021-02', 2, 440),
    (22, 1, 'EF-PAN-005-01', 2, 220),
    (22, 2, 'EF-BAT-019-01', 2, 135),
    (22, 3, 'EF-PAN-018-01', 3, 380),
    (23, 1, 'EF-PAN-034-02', 3, 120),
    (23, 2, 'EF-BAT-029-02', 3, 105),
    (23, 3, 'EF-BAT-016-01', 2, 250),
    (24, 1, 'EF-BAT-001-02', 1, 85),
    (24, 2, 'EF-MIC-003-01', 1, 220),
    (25, 1, 'EF-BAT-002-01', 1, 135),
    (25, 2, 'EF-CAM-003-01', 1, 160),
    (25, 3, 'EF-PAN-014-02', 2, 420),
    (26, 1, 'EF-PAN-002-01', 3, 220),
    (26, 2, 'EF-APE-002-02', 1, 45),
    (26, 3, 'EF-PAN-024-01', 2, 200),
    (27, 1, 'EF-BAT-029-01', 1, 165),
    (27, 2, 'EF-CRI-001-01', 2, 65),
    (28, 1, 'EF-BAT-003-02', 2, 90),
    (28, 2, 'EF-BAT-012-01', 3, 195),
    (28, 3, 'EF-BOT-002-01', 1, 95),
    (29, 1, 'EF-BOT-002-02', 3, 55),
    (29, 2, 'EF-BAT-009-02', 3, 125),
    (29, 3, 'EF-BAT-006-01', 1, 155),
    (30, 1, 'EF-MIC-003-01', 1, 220),
    (30, 2, 'EF-APE-001-02', 1, 18),
    (31, 1, 'EF-ADH-001-01', 1, 35),
    (31, 2, 'EF-BAT-028-02', 3, 100),
    (31, 3, 'EF-PAN-022-01', 1, 840),
    (32, 1, 'EF-FUE-001-01', 2, 600),
    (32, 2, 'EF-AUD-002-02', 1, 65),
    (32, 3, 'EF-APE-003-01', 1, 60),
    (33, 1, 'EF-BAT-028-02', 1, 100),
    (33, 2, 'EF-CAM-004-01', 2, 155),
    (34, 1, 'EF-PAN-018-02', 1, 220),
    (34, 2, 'EF-ADH-002-01', 2, 40),
    (34, 3, 'EF-PAN-028-01', 1, 250),
    (35, 1, 'EF-BAT-014-01', 2, 220),
    (35, 2, 'EF-BAT-019-02', 2, 90),
    (35, 3, 'EF-BAT-016-01', 1, 250),
    (36, 1, 'EF-PAN-035-02', 1, 160),
    (36, 2, 'EF-SIM-003-01', 2, 30),
    (37, 1, 'EF-LIM-001-01', 1, 25),
    (37, 2, 'EF-BOT-003-02', 3, 40),
    (37, 3, 'EF-PAN-018-02', 3, 220),
    (38, 1, 'EF-CAM-002-01', 2, 230),
    (38, 2, 'EF-PAN-006-01', 2, 240),
    (38, 3, 'EF-PAN-031-01', 2, 440),
    (39, 1, 'EF-BAT-024-02', 1, 100),
    (39, 2, 'EF-PAN-033-02', 1, 180),
    (40, 1, 'EF-BAT-021-01', 1, 150),
    (40, 2, 'EF-FUE-001-02', 1, 430),
    (40, 3, 'EF-BAT-010-01', 1, 240),
    (41, 1, 'EF-BAT-010-01', 3, 240),
    (41, 2, 'EF-BAT-008-02', 2, 105),
    (41, 3, 'EF-PAN-021-02', 1, 440),
    (42, 1, 'EF-BAT-007-01', 1, 160),
    (42, 2, 'EF-PAN-004-02', 1, 120),
    (43, 1, 'EF-CAM-001-02', 1, 130),
    (43, 2, 'EF-AUD-001-01', 1, 75),
    (43, 3, 'EF-BAT-020-02', 2, 80),
    (44, 1, 'EF-SOL-003-02', 2, 650),
    (44, 2, 'EF-PAN-012-01', 2, 550),
    (44, 3, 'EF-BAT-018-01', 1, 320),
    (45, 1, 'EF-BAT-012-01', 1, 195),
    (45, 2, 'EF-PAN-020-01', 2, 690),
    (46, 1, 'EF-BAT-018-01', 1, 320),
    (46, 2, 'EF-ADH-002-01', 1, 40),
    (46, 3, 'EF-PAN-012-01', 1, 550),
    (47, 1, 'EF-CAM-001-02', 1, 130),
    (47, 2, 'EF-CAR-004-01', 2, 145),
    (47, 3, 'EF-BAT-011-01', 1, 160),
    (48, 1, 'EF-BAT-021-01', 1, 150),
    (48, 2, 'EF-BAT-019-02', 1, 90),
    (49, 1, 'EF-BAT-011-02', 1, 105),
    (49, 2, 'EF-PAN-018-01', 1, 380),
    (49, 3, 'EF-BAT-009-01', 3, 195),
    (50, 1, 'EF-SOL-001-02', 3, 510),
    (50, 2, 'EF-BAT-003-02', 1, 90),
    (50, 3, 'EF-PAN-010-03', 2, 195),
    (51, 1, 'EF-PAN-008-03', 1, 180),
    (51, 2, 'EF-CAM-002-01', 1, 230),
    (52, 1, 'EF-BAT-012-02', 1, 125),
    (52, 2, 'EF-CAM-002-01', 1, 230),
    (52, 3, 'EF-BAT-002-01', 3, 135),
    (53, 1, 'EF-APE-003-02', 2, 25),
    (53, 2, 'EF-PAN-026-01', 1, 230),
    (53, 3, 'EF-PAN-019-01', 1, 430),
    (54, 1, 'EF-PAN-031-01', 2, 440),
    (54, 2, 'EF-BAT-026-02', 1, 120),
    (55, 1, 'EF-SOL-003-02', 3, 650),
    (55, 2, 'EF-BAT-023-01', 1, 145),
    (55, 3, 'EF-PAN-010-03', 3, 195),
    (56, 1, 'EF-FUE-003-02', 1, 290),
    (56, 2, 'EF-BAT-019-02', 1, 90),
    (56, 3, 'EF-PAN-016-02', 1, 195),
    (57, 1, 'EF-BAT-015-02', 1, 155),
    (57, 2, 'EF-CAR-004-01', 1, 145),
    (58, 1, 'EF-PAN-004-01', 3, 210),
    (58, 2, 'EF-APE-001-01', 3, 35),
    (58, 3, 'EF-AUD-001-02', 2, 45),
    (59, 1, 'EF-CAM-004-02', 1, 95),
    (59, 2, 'EF-CAR-003-02', 2, 55),
    (59, 3, 'EF-PAN-033-02', 1, 180),
    (60, 1, 'EF-CAR-003-02', 2, 55),
    (60, 2, 'EF-BAT-018-01', 1, 320),
    (61, 1, 'EF-CAR-003-01', 3, 95),
    (61, 2, 'EF-PAN-007-03', 2, 170),
    (61, 3, 'EF-PAN-031-02', 1, 255),
    (62, 1, 'EF-EST-001-02', 1, 75),
    (62, 2, 'EF-CAR-001-01', 1, 130),
    (62, 3, 'EF-ADH-002-01', 1, 40),
    (63, 1, 'EF-MUL-002-02', 1, 75),
    (63, 2, 'EF-EST-001-01', 2, 85),
    (64, 1, 'EF-EST-001-02', 1, 75),
    (64, 2, 'EF-PAN-007-01', 1, 430),
    (64, 3, 'EF-PAN-004-02', 1, 120),
    (65, 1, 'EF-PAN-033-02', 3, 180),
    (65, 2, 'EF-BAT-002-01', 2, 135),
    (65, 3, 'EF-PAN-028-01', 2, 250),
    (66, 1, 'EF-BAT-009-02', 1, 125),
    (66, 2, 'EF-LIM-001-01', 1, 25),
    (67, 1, 'EF-FLX-002-01', 2, 45),
    (67, 2, 'EF-BAT-004-01', 2, 145),
    (67, 3, 'EF-CIN-001-01', 3, 40),
    (68, 1, 'EF-BAT-011-01', 1, 160),
    (68, 2, 'EF-PAN-005-01', 1, 220),
    (68, 3, 'EF-PAN-028-01', 1, 250),
    (69, 1, 'EF-CAM-004-02', 2, 95),
    (69, 2, 'EF-BAT-014-01', 2, 220),
    (70, 1, 'EF-PAN-008-03', 1, 180),
    (70, 2, 'EF-BAT-003-02', 1, 90),
    (70, 3, 'EF-AUD-001-01', 2, 75),
    (71, 1, 'EF-SIM-002-02', 3, 25),
    (71, 2, 'EF-BAT-019-01', 3, 135),
    (71, 3, 'EF-PAN-011-02', 1, 260),
    (72, 1, 'EF-BAT-012-02', 1, 125),
    (72, 2, 'EF-FUE-003-01', 2, 450),
    (73, 1, 'EF-BAT-004-01', 2, 145),
    (73, 2, 'EF-BAT-026-02', 1, 120),
    (73, 3, 'EF-MUL-002-02', 1, 75),
    (74, 1, 'EF-PAN-026-02', 1, 135),
    (74, 2, 'EF-CAM-004-01', 1, 155),
    (74, 3, 'EF-AUD-001-01', 2, 75),
    (75, 1, 'EF-FUE-003-02', 1, 290),
    (75, 2, 'EF-FLX-001-01', 1, 55),
    (76, 1, 'EF-AUD-001-01', 3, 75),
    (76, 2, 'EF-PAN-010-03', 1, 195),
    (76, 3, 'EF-BAT-005-02', 1, 100),
    (77, 1, 'EF-PAN-009-03', 1, 185),
    (77, 2, 'EF-CAM-004-02', 1, 95),
    (77, 3, 'EF-BAT-011-02', 1, 105),
    (78, 1, 'EF-CIN-001-01', 1, 40),
    (78, 2, 'EF-PAN-006-01', 2, 240),
    (79, 1, 'EF-CAM-004-02', 1, 95),
    (79, 2, 'EF-CAR-001-01', 2, 130),
    (79, 3, 'EF-BAT-021-01', 1, 150),
    (80, 1, 'EF-SOL-003-01', 1, 820),
    (80, 2, 'EF-AUD-002-02', 1, 65),
    (80, 3, 'EF-BAT-003-02', 1, 90),
    (81, 1, 'EF-BAT-006-01', 2, 155),
    (81, 2, 'EF-FLX-003-01', 1, 40),
    (82, 1, 'EF-BOT-002-01', 1, 95),
    (82, 2, 'EF-BAT-011-01', 1, 160),
    (82, 3, 'EF-PAN-034-02', 1, 120),
    (83, 1, 'EF-FLE-004-02', 1, 55),
    (83, 2, 'EF-CAM-001-02', 1, 130),
    (83, 3, 'EF-APE-002-02', 2, 45),
    (84, 1, 'EF-PAN-033-02', 1, 180),
    (84, 2, 'EF-PAN-033-01', 3, 310),
    (85, 1, 'EF-DES-001-02', 3, 115),
    (85, 2, 'EF-BAT-023-02', 1, 95),
    (85, 3, 'EF-BAT-026-01', 1, 185),
    (86, 1, 'EF-FUE-003-02', 1, 290),
    (86, 2, 'EF-MIC-002-01', 1, 780),
    (86, 3, 'EF-BAT-001-01', 1, 130),
    (87, 1, 'EF-PAN-008-02', 1, 260),
    (87, 2, 'EF-PAN-034-02', 1, 120),
    (88, 1, 'EF-BOT-002-01', 1, 95),
    (88, 2, 'EF-AUD-003-01', 1, 65),
    (88, 3, 'EF-EST-001-02', 2, 75),
    (89, 1, 'EF-PAN-001-01', 2, 190),
    (89, 2, 'EF-BAT-017-02', 2, 180),
    (89, 3, 'EF-FLE-004-02', 1, 55),
    (90, 1, 'EF-BAT-019-01', 1, 135),
    (90, 2, 'EF-PAN-016-02', 1, 195),
    (91, 1, 'EF-PAN-016-01', 1, 340),
    (91, 2, 'EF-PAN-033-02', 2, 180),
    (91, 3, 'EF-BAT-011-01', 2, 160),
    (92, 1, 'EF-FLE-001-01', 1, 90),
    (92, 2, 'EF-PAN-004-01', 2, 210),
    (92, 3, 'EF-MIC-002-01', 2, 780),
    (93, 1, 'EF-PAN-030-02', 2, 245),
    (93, 2, 'EF-MIC-003-01', 1, 220),
    (94, 1, 'EF-PAN-034-02', 1, 120),
    (94, 2, 'EF-BOT-002-02', 1, 55),
    (94, 3, 'EF-PAN-019-01', 1, 430),
    (95, 1, 'EF-PAN-007-01', 1, 430),
    (95, 2, 'EF-BAT-024-02', 1, 100),
    (95, 3, 'EF-BAT-019-01', 1, 135),
    (96, 1, 'EF-MIC-002-01', 1, 780),
    (96, 2, 'EF-FUE-003-01', 1, 450),
    (97, 1, 'EF-PAN-004-02', 2, 120),
    (97, 2, 'EF-BAT-003-02', 3, 90),
    (97, 3, 'EF-PAN-028-01', 3, 250),
    (98, 1, 'EF-PAN-030-02', 1, 245),
    (98, 2, 'EF-PAN-014-02', 1, 420),
    (98, 3, 'EF-BAT-012-02', 1, 125),
    (99, 1, 'EF-BAT-010-01', 2, 240),
    (99, 2, 'EF-PAN-011-02', 1, 260),
    (100, 1, 'EF-AUD-001-02', 2, 45),
    (100, 2, 'EF-PAN-026-01', 1, 230),
    (100, 3, 'EF-FUE-002-01', 2, 960),
    (101, 1, 'EF-APE-002-02', 1, 45),
    (101, 2, 'EF-CAR-003-02', 2, 55),
    (101, 3, 'EF-DES-001-02', 1, 115),
    (102, 1, 'EF-FLE-001-01', 2, 90),
    (102, 2, 'EF-PAN-010-02', 1, 285),
    (103, 1, 'EF-MUL-002-01', 1, 130),
    (103, 2, 'EF-EST-001-01', 2, 85),
    (103, 3, 'EF-PAN-034-02', 2, 120),
    (104, 1, 'EF-LIM-001-02', 1, 12),
    (104, 2, 'EF-ADH-001-01', 2, 35),
    (104, 3, 'EF-FLX-002-02', 2, 20),
    (105, 1, 'EF-DES-001-02', 1, 115),
    (105, 2, 'EF-PAN-012-01', 2, 550),
    (106, 1, 'EF-BAT-001-01', 2, 130),
    (106, 2, 'EF-BAT-024-02', 1, 100),
    (106, 3, 'EF-CRI-002-01', 1, 75),
    (107, 1, 'EF-BAT-028-02', 3, 100),
    (107, 2, 'EF-PAN-011-02', 1, 260),
    (107, 3, 'EF-CAM-002-01', 1, 230),
    (108, 1, 'EF-CIN-001-01', 1, 40),
    (108, 2, 'EF-BAT-010-01', 1, 240),
    (109, 1, 'EF-ADH-002-02', 2, 24),
    (109, 2, 'EF-PAN-001-02', 1, 110),
    (109, 3, 'EF-EST-001-01', 1, 85),
    (110, 1, 'EF-PAN-021-02', 1, 440),
    (110, 2, 'EF-EST-001-02', 1, 75),
    (110, 3, 'EF-FLE-004-02', 1, 55),
    (111, 1, 'EF-BAT-013-01', 1, 205),
    (111, 2, 'EF-CAM-002-02', 2, 140),
    (112, 1, 'EF-PAN-032-01', 3, 490),
    (112, 2, 'EF-CAR-001-01', 1, 130),
    (112, 3, 'EF-ADH-001-01', 2, 35),
    (113, 1, 'EF-CAR-003-02', 1, 55),
    (113, 2, 'EF-PAN-012-01', 1, 550),
    (113, 3, 'EF-CAR-004-01', 1, 145),
    (114, 1, 'EF-MIC-002-01', 2, 780),
    (114, 2, 'EF-BAT-012-01', 2, 195),
    (115, 1, 'EF-PAN-016-01', 1, 340),
    (115, 2, 'EF-PAN-009-01', 1, 460),
    (115, 3, 'EF-PAN-025-02', 2, 100),
    (116, 1, 'EF-FUE-002-01', 3, 960),
    (116, 2, 'EF-SIM-002-02', 1, 25),
    (116, 3, 'EF-BAT-008-01', 1, 165),
    (117, 1, 'EF-MUL-003-01', 2, 490),
    (117, 2, 'EF-CAM-003-01', 1, 160),
    (118, 1, 'EF-BAT-021-01', 3, 150),
    (118, 2, 'EF-BOT-003-01', 1, 65),
    (118, 3, 'EF-BAT-011-01', 1, 160),
    (119, 1, 'EF-BAT-011-01', 1, 160),
    (119, 2, 'EF-BAT-010-02', 1, 155),
    (119, 3, 'EF-PAN-026-01', 2, 230),
    (120, 1, 'EF-BAT-014-01', 1, 220),
    (120, 2, 'EF-PAN-010-03', 1, 195),
    (121, 1, 'EF-BAT-012-01', 1, 195),
    (121, 2, 'EF-FLE-001-02', 3, 55),
    (121, 3, 'EF-LIM-001-01', 2, 25),
    (122, 1, 'EF-PAN-008-03', 2, 180),
    (122, 2, 'EF-PAN-017-03', 1, 210),
    (122, 3, 'EF-PAN-010-02', 1, 285),
    (123, 1, 'EF-PAN-018-02', 2, 220),
    (123, 2, 'EF-CAM-001-02', 1, 130),
    (124, 1, 'EF-BAT-010-01', 1, 240),
    (124, 2, 'EF-PAN-024-02', 2, 115),
    (124, 3, 'EF-PAN-012-03', 3, 220),
    (125, 1, 'EF-PAN-029-02', 1, 120),
    (125, 2, 'EF-PAN-007-01', 1, 430),
    (125, 3, 'EF-BOT-001-02', 3, 40),
    (126, 1, 'EF-CRI-001-01', 2, 65),
    (126, 2, 'EF-MUL-002-02', 1, 75),
    (127, 1, 'EF-PAN-023-01', 1, 950),
    (127, 2, 'EF-FUE-003-02', 2, 290),
    (127, 3, 'EF-FLX-001-02', 1, 48),
    (128, 1, 'EF-ADH-003-02', 2, 35),
    (128, 2, 'EF-PAN-015-01', 3, 290),
    (128, 3, 'EF-MIC-001-02', 1, 1900),
    (129, 1, 'EF-CAR-002-01', 1, 250),
    (129, 2, 'EF-PAN-020-03', 2, 275),
    (130, 1, 'EF-ADH-003-01', 2, 60),
    (130, 2, 'EF-BOT-001-01', 1, 70),
    (130, 3, 'EF-EST-001-02', 3, 75),
    (131, 1, 'EF-BAT-019-01', 2, 135),
    (131, 2, 'EF-BOT-002-01', 2, 95),
    (131, 3, 'EF-PAN-024-02', 2, 115),
    (132, 1, 'EF-BAT-017-02', 1, 180),
    (132, 2, 'EF-BAT-011-01', 1, 160),
    (133, 1, 'EF-BAT-016-01', 1, 250),
    (133, 2, 'EF-BOT-003-02', 1, 40),
    (133, 3, 'EF-BAT-025-02', 1, 110),
    (134, 1, 'EF-APE-001-02', 1, 18),
    (134, 2, 'EF-PAN-010-03', 2, 195),
    (134, 3, 'EF-BAT-029-02', 1, 105),
    (135, 1, 'EF-PAN-030-02', 1, 245),
    (135, 2, 'EF-PAN-016-01', 1, 340),
    (136, 1, 'EF-APE-001-02', 1, 18),
    (136, 2, 'EF-SOL-002-02', 3, 460),
    (136, 3, 'EF-AUD-001-02', 2, 45),
    (137, 1, 'EF-BAT-025-02', 1, 110),
    (137, 2, 'EF-PAN-030-02', 1, 245),
    (137, 3, 'EF-PAN-028-02', 1, 145),
    (138, 1, 'EF-EST-001-02', 1, 75),
    (138, 2, 'EF-CAR-002-01', 1, 250),
    (139, 1, 'EF-PAN-008-02', 1, 260),
    (139, 2, 'EF-AUD-002-02', 1, 65),
    (139, 3, 'EF-PAN-018-01', 1, 380),
    (140, 1, 'EF-BAT-008-02', 2, 105),
    (140, 2, 'EF-BAT-007-02', 1, 105),
    (140, 3, 'EF-PAN-026-01', 1, 230),
    (141, 1, 'EF-PAN-008-02', 2, 260),
    (141, 2, 'EF-FLE-003-01', 1, 180),
    (142, 1, 'EF-BAT-003-02', 1, 90),
    (142, 2, 'EF-PAN-034-01', 2, 210),
    (142, 3, 'EF-FLX-001-01', 1, 55),
    (143, 1, 'EF-SOL-001-02', 2, 510),
    (143, 2, 'EF-PAN-021-01', 2, 760),
    (143, 3, 'EF-BAT-001-01', 1, 130),
    (144, 1, 'EF-PAN-019-01', 1, 430),
    (144, 2, 'EF-APE-001-02', 1, 18),
    (145, 1, 'EF-FUE-001-02', 3, 430),
    (145, 2, 'EF-CIN-001-02', 1, 22),
    (145, 3, 'EF-BAT-026-02', 2, 120),
    (146, 1, 'EF-CAM-004-02', 1, 95),
    (146, 2, 'EF-CAM-002-01', 3, 230),
    (146, 3, 'EF-BAT-024-02', 2, 100),
    (147, 1, 'EF-FLX-002-02', 2, 20),
    (147, 2, 'EF-PAN-001-01', 1, 190),
    (148, 1, 'EF-BAT-003-02', 3, 90),
    (148, 2, 'EF-PAN-007-01', 3, 430),
    (148, 3, 'EF-PAN-024-02', 1, 115),
    (149, 1, 'EF-FLE-001-01', 1, 90),
    (149, 2, 'EF-EST-001-01', 1, 85),
    (149, 3, 'EF-BAT-005-02', 2, 100),
    (150, 1, 'EF-BAT-017-01', 3, 275),
    (150, 2, 'EF-PAN-024-02', 1, 115);

CREATE TEMP TABLE ef_cambio (
    numero INTEGER PRIMARY KEY,
    operacion INTEGER NOT NULL,
    renglon INTEGER NOT NULL,
    codigo_reemplazo TEXT NOT NULL,
    precio_reemplazo NUMERIC(12,2) NOT NULL,
    correo_responsable TEXT NOT NULL,
    metodo TEXT NOT NULL,
    dias_despues INTEGER NOT NULL,
    FOREIGN KEY (operacion, renglon) REFERENCES ef_detalle (numero, renglon)
) ON COMMIT DROP;

INSERT INTO ef_cambio VALUES
    (1, 14, 2, 'EF-SIM-002-01', 45, 'vendedor01@electrofix.test', 'EFECTIVO', 2),
    (2, 6, 1, 'EF-PAN-011-02', 260, 'vendedor02@electrofix.test', 'QR', 1),
    (3, 71, 1, 'EF-SIM-002-01', 45, 'vendedor03@electrofix.test', 'EFECTIVO', 2),
    (4, 2, 1, 'EF-BAT-018-01', 320, 'admin01@electrofix.test', 'QR', 2),
    (5, 134, 1, 'EF-APE-001-01', 35, 'admin02@electrofix.test', 'EFECTIVO', 1),
    (6, 3, 2, 'EF-FLX-002-01', 45, 'vendedor01@electrofix.test', 'QR', 3),
    (7, 52, 1, 'EF-BAT-012-01', 195, 'vendedor02@electrofix.test', 'EFECTIVO', 3),
    (8, 24, 1, 'EF-BAT-001-01', 130, 'vendedor03@electrofix.test', 'QR', 2),
    (9, 4, 3, 'EF-FLE-001-01', 90, 'admin01@electrofix.test', 'EFECTIVO', 3),
    (10, 26, 2, 'EF-APE-002-01', 55, 'admin02@electrofix.test', 'QR', 1),
    (11, 64, 2, 'EF-PAN-019-01', 430, 'vendedor01@electrofix.test', 'EFECTIVO', 1),
    (12, 10, 1, 'EF-PAN-019-01', 430, 'vendedor02@electrofix.test', 'QR', 2),
    (13, 28, 1, 'EF-BAT-019-02', 90, 'vendedor03@electrofix.test', 'EFECTIVO', 2),
    (14, 78, 2, 'EF-PAN-003-01', 240, 'admin01@electrofix.test', 'QR', 1),
    (15, 37, 2, 'EF-BOT-001-02', 40, 'admin02@electrofix.test', 'EFECTIVO', 3);

-- 02. VALIDAR DEPENDENCIAS
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM compra) OR EXISTS (SELECT 1 FROM pago)
       OR EXISTS (SELECT 1 FROM cambio_producto) THEN
        RAISE EXCEPTION 'Ya existen operaciones; ejecutar este archivo una sola vez sobre datos de prueba';
    END IF;
    IF (SELECT COUNT(*) FROM movimiento_stock m
        JOIN variante_producto v ON v.id = m.id_variante_producto
        WHERE v.codigo LIKE 'EF-%') <> 312 THEN
        RAISE EXCEPTION 'Ejecute primero 04_datos_inventario.sql';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM configuracion WHERE id = 1) THEN
        RAISE EXCEPTION 'Falta la configuracion de reserva';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ef_detalle d
        LEFT JOIN variante_producto v ON v.codigo = d.codigo
        LEFT JOIN producto p ON p.id = v.id_producto
        WHERE v.id IS NULL OR v.estado <> 'ACTIVO' OR p.estado <> 'ACTIVO'
           OR v.precio <> d.precio
    ) OR EXISTS (
        SELECT 1 FROM ef_cambio c
        LEFT JOIN variante_producto v ON v.codigo = c.codigo_reemplazo
        LEFT JOIN producto p ON p.id = v.id_producto
        WHERE v.id IS NULL OR v.estado <> 'ACTIVO' OR p.estado <> 'ACTIVO'
           OR v.precio <> c.precio_reemplazo
    ) THEN
        RAISE EXCEPTION 'Faltan variantes activas o cambiaron los precios del catalogo de prueba';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ef_operacion o
        WHERE (o.correo_cliente IS NOT NULL AND NOT EXISTS (
            SELECT 1 FROM usuario WHERE correo = o.correo_cliente
            AND estado = 1 AND rol = 'CLIENTE'
        )) OR (o.correo_vendedor IS NOT NULL AND NOT EXISTS (
            SELECT 1 FROM usuario WHERE correo = o.correo_vendedor
            AND estado = 1 AND rol IN ('VENDEDOR', 'ADMINISTRADOR')
        ))
    ) OR EXISTS (
        SELECT 1 FROM ef_cambio c
        WHERE NOT EXISTS (SELECT 1 FROM usuario
            WHERE correo = c.correo_responsable AND estado = 1
            AND rol IN ('VENDEDOR', 'ADMINISTRADOR'))
    ) THEN
        RAISE EXCEPTION 'Faltan usuarios activos de 02_datos_maestros.sql';
    END IF;
END;
$$;

-- 03. COMPRAS, PAGOS Y MOVIMIENTOS
DO $$
DECLARE
    o RECORD;
    d RECORD;
    v_id BIGINT;
    v_total NUMERIC(12,2);
    v_anticipo NUMERIC(12,2);
    v_fecha TIMESTAMPTZ;
    v_intento TIMESTAMPTZ;
    v_confirmacion TIMESTAMPTZ;
    v_vencimiento TIMESTAMPTZ;
    v_cancelacion TIMESTAMPTZ;
    v_fecha_saldo TIMESTAMPTZ;
    v_plazo INTERVAL;
    v_cliente INTEGER;
    v_vendedor INTEGER;
    v_pagado BOOLEAN;
BEGIN
    SELECT make_interval(hours => plazo_vigencia_reserva) INTO v_plazo
    FROM configuracion WHERE id = 1;

    FOR o IN SELECT * FROM ef_operacion ORDER BY minutos_atras DESC, numero LOOP
        SELECT SUM(cantidad * precio) INTO v_total
        FROM ef_detalle WHERE numero = o.numero;

        v_anticipo := CASE WHEN o.tipo = 'RESERVA' THEN ROUND(v_total * 0.50, 2) ELSE 0 END;
        v_pagado := o.estado NOT IN ('PENDIENTE_PAGO', 'CANCELADO') OR o.cancelado_con_anticipo;
        v_fecha := CURRENT_TIMESTAMP - make_interval(mins => o.minutos_atras);
        v_vencimiento := NULL;
        v_cancelacion := NULL;

        IF o.tipo = 'RESERVA' AND o.estado IN ('PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO') THEN
            v_fecha := CURRENT_TIMESTAMP - LEAST(make_interval(mins => o.minutos_atras), v_plazo / 2);
        END IF;
        IF o.cancelado_con_anticipo THEN
            v_fecha := LEAST(v_fecha, CURRENT_TIMESTAMP - v_plazo - INTERVAL '1 day');
        END IF;

        v_intento := v_fecha + CASE WHEN o.reintento THEN INTERVAL '20 minutes' ELSE INTERVAL '0 minutes' END;
        v_confirmacion := v_intento + INTERVAL '2 minutes';

        IF o.tipo = 'RESERVA' AND v_pagado THEN
            v_vencimiento := v_confirmacion + v_plazo;
        END IF;
        IF o.estado = 'CANCELADO' THEN
            v_cancelacion := CASE WHEN o.cancelado_con_anticipo
                THEN v_vencimiento ELSE v_intento + INTERVAL '16 minutes' END;
        END IF;

        SELECT id INTO v_cliente FROM usuario WHERE correo = o.correo_cliente;
        SELECT id INTO v_vendedor FROM usuario WHERE correo = o.correo_vendedor;

        INSERT INTO compra (codigo_compra, anticipo, total, estado, modalidad_entrega, datos_envio,
            fecha_hora, fecha_hora_vencimiento, fecha_hora_cancelacion, id_vendedor, id_cliente)
        VALUES (DEFAULT, v_anticipo, v_total, o.estado, o.modalidad,
            CASE WHEN o.modalidad = 'ENVIO' THEN 'Entrega externa de prueba en Santa Cruz, referencia ' || o.numero END,
            v_fecha, v_vencimiento, v_cancelacion, v_vendedor, v_cliente)
        RETURNING id INTO v_id;

        UPDATE ef_operacion SET id_compra = v_id WHERE numero = o.numero;

        INSERT INTO detalle_compra (id_compra, id_detalle, cantidad, precio_unitario, id_variante_producto)
        SELECT v_id, detalle.renglon, detalle.cantidad, detalle.precio, v.id
        FROM ef_detalle detalle JOIN variante_producto v ON v.codigo = detalle.codigo
        WHERE detalle.numero = o.numero;

        IF o.tipo = 'POS' THEN
            INSERT INTO pago (monto, metodo_pago, estado, fecha_hora, fecha_hora_confirmacion, id_compra)
            VALUES (v_total, o.metodo_pos, 'CONFIRMADO', v_fecha, v_fecha, v_id);
        ELSE
            IF o.reintento THEN
                INSERT INTO pago (monto, metodo_pago, estado, fecha_hora, fecha_vencimiento_qr, id_compra)
                VALUES (CASE WHEN o.tipo = 'RESERVA' THEN v_anticipo ELSE v_total END,
                    'QR', 'EXPIRADO', v_fecha, v_fecha + INTERVAL '15 minutes', v_id);
            END IF;

            INSERT INTO pago (monto, metodo_pago, estado, fecha_hora, fecha_vencimiento_qr,
                fecha_hora_confirmacion, id_compra)
            VALUES (CASE WHEN o.tipo = 'RESERVA' THEN v_anticipo ELSE v_total END, 'QR',
                CASE WHEN v_pagado THEN 'CONFIRMADO'
                     WHEN o.estado = 'CANCELADO' THEN 'EXPIRADO' ELSE 'PENDIENTE' END,
                v_intento, v_intento + INTERVAL '15 minutes',
                CASE WHEN v_pagado THEN v_confirmacion END, v_id);

            IF o.metodo_saldo IS NOT NULL THEN
                v_fecha_saldo := v_confirmacion + LEAST(INTERVAL '12 hours', v_plazo / 2);
                INSERT INTO pago (monto, metodo_pago, estado, fecha_hora, fecha_vencimiento_qr,
                    fecha_hora_confirmacion, id_compra)
                VALUES (v_total - v_anticipo, o.metodo_saldo, 'CONFIRMADO', v_fecha_saldo,
                    CASE WHEN o.saldo_qr_dinamico THEN v_fecha_saldo + INTERVAL '15 minutes' END,
                    CASE WHEN o.saldo_qr_dinamico THEN v_fecha_saldo + INTERVAL '2 minutes' ELSE v_fecha_saldo END, v_id);
            END IF;
        END IF;

        IF v_pagado THEN
            FOR d IN SELECT * FROM detalle_compra WHERE id_compra = v_id ORDER BY id_detalle LOOP
                INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable,
                    id_variante_producto, id_compra, id_detalle_compra)
                VALUES (-d.cantidad, CASE o.tipo WHEN 'POS' THEN 'VENTA_POS'
                    WHEN 'WEB' THEN 'VENTA_WEB' ELSE 'RESERVA' END,
                    CASE WHEN o.tipo = 'POS' THEN v_fecha ELSE v_confirmacion END,
                    v_vendedor, d.id_variante_producto, v_id, d.id_detalle);

                IF o.cancelado_con_anticipo THEN
                    INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_variante_producto,
                        id_compra, id_detalle_compra)
                    VALUES (d.cantidad, 'LIBERACION_RESERVA', v_cancelacion,
                        d.id_variante_producto, v_id, d.id_detalle);
                END IF;
            END LOOP;
        END IF;
    END LOOP;
END;
$$;

-- 04. CAMBIOS DE PRODUCTO
DO $$
DECLARE
    c RECORD;
    v_id BIGINT;
    v_compra BIGINT;
    v_original INTEGER;
    v_reemplazo INTEGER;
    v_precio_original NUMERIC(12,2);
    v_diferencia NUMERIC(12,2);
    v_responsable INTEGER;
    v_fecha TIMESTAMPTZ;
BEGIN
    FOR c IN SELECT * FROM ef_cambio ORDER BY numero LOOP
        SELECT id_compra INTO v_compra FROM ef_operacion WHERE numero = c.operacion;
        SELECT id_variante_producto, precio_unitario INTO v_original, v_precio_original
        FROM detalle_compra WHERE id_compra = v_compra AND id_detalle = c.renglon;
        SELECT id INTO v_reemplazo FROM variante_producto WHERE codigo = c.codigo_reemplazo;
        SELECT id INTO v_responsable FROM usuario WHERE correo = c.correo_responsable;
        SELECT fecha_hora + make_interval(days => c.dias_despues) INTO v_fecha
        FROM compra WHERE id = v_compra AND estado = 'ENTREGADO';

        v_diferencia := c.precio_reemplazo - v_precio_original;
        INSERT INTO cambio_producto (fecha_hora, precio_reemplazo, condicion_devuelto,
            id_usuario_responsable, id_variante_reemplazo, id_compra, id_detalle_compra)
        VALUES (v_fecha, c.precio_reemplazo, 'Sin daños, en buen estado', v_responsable,
            v_reemplazo, v_compra, c.renglon)
        RETURNING id INTO v_id;

        IF v_diferencia > 0 THEN
            INSERT INTO pago (monto, metodo_pago, estado, fecha_hora, fecha_hora_confirmacion, id_cambio_producto)
            VALUES (v_diferencia, c.metodo, 'CONFIRMADO', v_fecha, v_fecha, v_id);
        END IF;

        INSERT INTO movimiento_stock (cantidad, motivo, fecha_hora, id_usuario_responsable,
            id_cambio_producto, id_variante_producto)
        VALUES (1, 'CAMBIO_DEVOLUCION', v_fecha, v_responsable, v_id, v_original),
               (-1, 'CAMBIO_REEMPLAZO', v_fecha, v_responsable, v_id, v_reemplazo);
    END LOOP;
END;
$$;

-- 05. VERIFICACION
DO $$
BEGIN
    IF (SELECT COUNT(*) FROM compra) <> 150
       OR (SELECT COUNT(*) FROM detalle_compra) <> 400
       OR (SELECT COUNT(*) FROM cambio_producto) <> 15
       OR (SELECT COUNT(*) FROM pago) <> 184
       OR (SELECT COUNT(*) FROM movimiento_stock m
           JOIN variante_producto v ON v.id = m.id_variante_producto
           WHERE v.codigo LIKE 'EF-%') <> 734 THEN
        RAISE EXCEPTION 'Cantidad de registros incorrecta';
    END IF;
    IF EXISTS (
        SELECT 1 FROM compra c
        WHERE c.total <> (SELECT SUM(d.cantidad * d.precio_unitario)
                          FROM detalle_compra d WHERE d.id_compra = c.id)
    ) THEN
        RAISE EXCEPTION 'Total de compra incorrecto';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ef_operacion o
        JOIN compra c ON c.id = o.id_compra
        WHERE COALESCE((SELECT SUM(p.monto) FROM pago p
                        WHERE p.id_compra = c.id AND p.estado = 'CONFIRMADO'), 0)
          <> CASE WHEN c.estado = 'PENDIENTE_PAGO'
                    OR (c.estado = 'CANCELADO' AND NOT o.cancelado_con_anticipo) THEN 0
                  WHEN o.tipo = 'RESERVA' AND o.metodo_saldo IS NULL THEN c.anticipo
                  ELSE c.total END
    ) THEN
        RAISE EXCEPTION 'El monto confirmado no corresponde a la operacion';
    END IF;
    IF EXISTS (
        SELECT 1 FROM cambio_producto c
        JOIN detalle_compra d ON d.id_compra = c.id_compra AND d.id_detalle = c.id_detalle_compra
        WHERE c.precio_reemplazo < d.precio_unitario
           OR COALESCE((SELECT SUM(p.monto) FROM pago p
                        WHERE p.id_cambio_producto = c.id AND p.estado = 'CONFIRMADO'), 0)
              <> c.precio_reemplazo - d.precio_unitario
    ) THEN
        RAISE EXCEPTION 'Diferencia de cambio incorrecta';
    END IF;
    IF EXISTS (
        SELECT 1 FROM variante_producto v
        WHERE v.codigo LIKE 'EF-%' AND v.stock <> (
            SELECT COALESCE(SUM(m.cantidad), 0)
            FROM movimiento_stock m WHERE m.id_variante_producto = v.id
        )
    ) THEN
        RAISE EXCEPTION 'Stock inconsistente con el historial de movimientos';
    END IF;
    IF EXISTS (
        SELECT 1 FROM detalle_compra d
        JOIN ef_operacion o ON o.id_compra = d.id_compra
        WHERE COALESCE((SELECT SUM(m.cantidad) FROM movimiento_stock m
                        WHERE m.id_compra = d.id_compra
                          AND m.id_detalle_compra = d.id_detalle), 0)
            <> CASE WHEN o.estado IN ('PENDIENTE_PAGO', 'CANCELADO') THEN 0 ELSE -d.cantidad END
    ) THEN
        RAISE EXCEPTION 'Descuento de stock incorrecto para el detalle de compra';
    END IF;
    IF EXISTS (
        SELECT 1 FROM (
            SELECT SUM(cantidad) OVER (
                PARTITION BY id_variante_producto ORDER BY fecha_hora, id
                ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
            ) AS saldo
            FROM movimiento_stock
        ) historial WHERE saldo < 0
    ) THEN
        RAISE EXCEPTION 'El historial contiene stock negativo en alguna fecha';
    END IF;
END;
$$;

-- Ejecutar los triggers diferidos antes de confirmar.
SET CONSTRAINTS ALL IMMEDIATE;

COMMIT;
