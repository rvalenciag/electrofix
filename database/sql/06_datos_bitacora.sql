-- ElectroFix - Bitácora de prueba
-- Ejecutar después de 05_datos_operaciones.sql.
-- Los eventos históricos se derivan de los datos existentes.

BEGIN;

LOCK TABLE bitacora IN SHARE ROW EXCLUSIVE MODE;

-- 01. VALIDAR DEPENDENCIAS
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM bitacora) THEN
        RAISE EXCEPTION 'La bitacora ya contiene registros; no ejecutar la carga nuevamente';
    END IF;

    IF (SELECT COUNT(*) FROM compra) <> 150
       OR (SELECT COUNT(*) FROM pago) <> 184
       OR (SELECT COUNT(*) FROM cambio_producto) <> 15
       OR (SELECT COUNT(*) FROM movimiento_stock m
           JOIN variante_producto v ON v.id = m.id_variante_producto
           WHERE v.codigo LIKE 'EF-%') <> 734
       OR (SELECT COUNT(DISTINCT id_producto) FROM variante_producto
           WHERE codigo LIKE 'EF-%') <> 120
       OR (SELECT COUNT(*) FROM usuario
           WHERE correo ~ '^(cliente[0-9]{2}|admin0[12]|vendedor0[1-4])@electrofix[.]test$') <> 36
       OR NOT EXISTS (SELECT 1 FROM configuracion WHERE id = 1) THEN
        RAISE EXCEPTION 'Faltan datos de los archivos 02, 03, 04 o 05';
    END IF;
END;
$$;

-- 02. DATOS MAESTROS Y CATALOGO
-- Estos registros no tienen fecha de creación en el esquema.
-- Se asignan fechas de prueba anteriores al primer movimiento de inventario.

INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_usuario)
SELECT fecha.inicio - CASE
            WHEN u.correo = 'admin01@electrofix.test' THEN INTERVAL '3 days'
            WHEN u.rol = 'CLIENTE' THEN INTERVAL '1 day'
            ELSE INTERVAL '2 days' END,
       'Usuarios',
       CASE WHEN u.rol = 'CLIENTE' THEN 'REGISTRAR_CLIENTE' ELSE 'REGISTRAR_PERSONAL' END,
       FORMAT('Usuario %s (%s), rol: %s', u.codigo_usuario, u.correo, u.rol),
       CASE WHEN u.rol = 'CLIENTE' THEN u.id
            WHEN u.correo = 'admin01@electrofix.test' THEN NULL
            ELSE (SELECT id FROM usuario WHERE correo = 'admin01@electrofix.test') END
FROM usuario u
CROSS JOIN (SELECT MIN(m.fecha_hora) AS inicio
            FROM movimiento_stock m
            JOIN variante_producto v ON v.id = m.id_variante_producto
            WHERE v.codigo LIKE 'EF-%') fecha
WHERE u.correo ~ '^(cliente[0-9]{2}|admin0[12]|vendedor0[1-4])@electrofix[.]test$';

INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_usuario)
SELECT fecha.inicio - INTERVAL '1 day',
       'Configuración', 'CONFIGURAR_PLAZO_RESERVA',
       FORMAT('Plazo de vigencia inicial: %s horas', configuracion.plazo_vigencia_reserva),
       (SELECT id FROM usuario WHERE correo = 'admin01@electrofix.test')
FROM configuracion
CROSS JOIN (SELECT MIN(m.fecha_hora) AS inicio
            FROM movimiento_stock m
            JOIN variante_producto v ON v.id = m.id_variante_producto
            WHERE v.codigo LIKE 'EF-%') fecha
WHERE configuracion.id = 1;

INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_usuario)
SELECT fecha.inicio - INTERVAL '1 hour',
       'Productos', 'REGISTRAR_PRODUCTO',
       FORMAT('Producto #%s: %s; categoría: %s; variantes: %s',
              p.id, p.nombre, c.nombre, COUNT(v.id)),
       (SELECT id FROM usuario WHERE correo = 'admin02@electrofix.test')
FROM producto p
JOIN categoria_producto c ON c.id = p.id_categoria_producto
JOIN variante_producto v ON v.id_producto = p.id
CROSS JOIN (SELECT MIN(m.fecha_hora) AS inicio
            FROM movimiento_stock m
            JOIN variante_producto vp ON vp.id = m.id_variante_producto
            WHERE vp.codigo LIKE 'EF-%') fecha
WHERE v.codigo LIKE 'EF-%'
GROUP BY p.id, p.nombre, c.nombre, fecha.inicio;

-- 03. REGISTRO DE COMPRAS
INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_compra, id_usuario)
SELECT c.fecha_hora,
       CASE WHEN c.id_vendedor IS NOT NULL THEN 'Ventas POS'
            WHEN c.anticipo > 0 THEN 'Reservas' ELSE 'Pedidos web' END,
       CASE WHEN c.id_vendedor IS NOT NULL THEN 'REGISTRAR_VENTA_POS'
            WHEN c.anticipo > 0 THEN 'REGISTRAR_RESERVA' ELSE 'REGISTRAR_PEDIDO_WEB' END,
       FORMAT('Compra #%s; total: Bs %s; anticipo: Bs %s; modalidad: %s',
              c.id, c.total, c.anticipo, c.modalidad_entrega),
       c.id, COALESCE(c.id_vendedor, c.id_cliente)
FROM compra c;

-- 04. PAGOS
INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_compra, id_usuario)
SELECT CASE p.estado
           WHEN 'CONFIRMADO' THEN p.fecha_hora_confirmacion
           WHEN 'EXPIRADO' THEN p.fecha_vencimiento_qr
           ELSE p.fecha_hora END,
       'Pagos',
       CASE p.estado
           WHEN 'CONFIRMADO' THEN 'CONFIRMAR_PAGO'
           WHEN 'EXPIRADO' THEN 'EXPIRAR_QR'
           ELSE 'GENERAR_QR' END,
       FORMAT('Pago #%s; %s; Bs %s; estado: %s%s',
              p.id, p.metodo_pago, p.monto, p.estado,
              CASE WHEN p.id_cambio_producto IS NOT NULL
                   THEN FORMAT('; cambio #%s', p.id_cambio_producto) ELSE '' END),
       COALESCE(p.id_compra, cp.id_compra),
       CASE WHEN p.estado = 'EXPIRADO' THEN NULL
            WHEN p.estado = 'PENDIENTE' THEN c.id_cliente
            WHEN p.id_cambio_producto IS NOT NULL THEN cp.id_usuario_responsable
            WHEN c.id_vendedor IS NOT NULL THEN c.id_vendedor
            ELSE NULL END
FROM pago p
LEFT JOIN compra c ON c.id = p.id_compra
LEFT JOIN cambio_producto cp ON cp.id = p.id_cambio_producto;

-- 05. CANCELACIONES
INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_compra)
SELECT c.fecha_hora_cancelacion,
       CASE WHEN c.anticipo > 0 THEN 'Reservas' ELSE 'Pedidos web' END,
       CASE WHEN c.anticipo > 0 AND cobro.monto > 0
            THEN 'CANCELAR_RESERVA_VENCIDA' ELSE 'CANCELAR_PEDIDO_SIN_PAGO' END,
       CASE WHEN c.anticipo > 0 AND cobro.monto > 0
            THEN FORMAT('Compra #%s: reserva vencida; anticipo de Bs %s conservado', c.id, cobro.monto)
            ELSE FORMAT('Compra #%s: cancelada sin pago confirmado', c.id) END,
       c.id
FROM compra c
CROSS JOIN LATERAL (
    SELECT COALESCE(SUM(p.monto), 0) AS monto
    FROM pago p WHERE p.id_compra = c.id AND p.estado = 'CONFIRMADO'
) cobro
WHERE c.estado = 'CANCELADO';

-- 06. CAMBIOS DE PRODUCTOS
INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_compra, id_usuario)
SELECT cp.fecha_hora, 'Cambios', 'REGISTRAR_CAMBIO',
       FORMAT('Cambio #%s; compra #%s; devuelto: %s; reemplazo: %s; diferencia: Bs %s; condición: %s',
              cp.id, cp.id_compra, original.codigo, reemplazo.codigo,
              cp.precio_reemplazo - d.precio_unitario, cp.condicion_devuelto),
       cp.id_compra, cp.id_usuario_responsable
FROM cambio_producto cp
JOIN detalle_compra d ON d.id_compra = cp.id_compra AND d.id_detalle = cp.id_detalle_compra
JOIN variante_producto original ON original.id = d.id_variante_producto
JOIN variante_producto reemplazo ON reemplazo.id = cp.id_variante_reemplazo;

-- 07. MOVIMIENTOS DE INVENTARIO
INSERT INTO bitacora (fecha_hora, modulo, accion, detalle, id_compra, id_usuario, id_movimiento_stock)
SELECT m.fecha_hora, 'Inventario', m.motivo,
       FORMAT('Variante %s; cantidad: %s%s%s',
              v.codigo,
              CASE WHEN m.cantidad > 0 THEN '+' || m.cantidad::TEXT ELSE m.cantidad::TEXT END,
              CASE WHEN m.id_compra IS NOT NULL THEN FORMAT('; compra #%s, detalle #%s', m.id_compra, m.id_detalle_compra)
                   ELSE '' END,
              CASE WHEN m.id_cambio_producto IS NOT NULL THEN FORMAT('; cambio #%s', m.id_cambio_producto)
                   ELSE '' END),
       COALESCE(m.id_compra, cp.id_compra),
       m.id_usuario_responsable, m.id
FROM movimiento_stock m
JOIN variante_producto v ON v.id = m.id_variante_producto
LEFT JOIN cambio_producto cp ON cp.id = m.id_cambio_producto
WHERE v.codigo LIKE 'EF-%';

-- 08. VERIFICACION
DO $$
BEGIN
    IF (SELECT COUNT(*) FROM bitacora) <> 1248
       OR (SELECT COUNT(*) FROM bitacora WHERE id_movimiento_stock IS NOT NULL) <> 734
       OR (SELECT COUNT(DISTINCT id_movimiento_stock) FROM bitacora) <> 734 THEN
        RAISE EXCEPTION 'Cantidad de registros de bitacora incorrecta';
    END IF;

    IF EXISTS (
        SELECT 1 FROM bitacora b
        JOIN movimiento_stock m ON m.id = b.id_movimiento_stock
        LEFT JOIN cambio_producto cp ON cp.id = m.id_cambio_producto
        WHERE b.fecha_hora IS DISTINCT FROM m.fecha_hora
           OR b.id_usuario IS DISTINCT FROM m.id_usuario_responsable
           OR b.id_compra IS DISTINCT FROM COALESCE(m.id_compra, cp.id_compra)
           OR b.accion IS DISTINCT FROM m.motivo
    ) THEN
        RAISE EXCEPTION 'La bitacora no coincide con el historial de inventario';
    END IF;

    IF EXISTS (SELECT 1 FROM bitacora WHERE fecha_hora > CURRENT_TIMESTAMP) THEN
        RAISE EXCEPTION 'La bitacora contiene eventos futuros';
    END IF;
END;
$$;

COMMIT;
