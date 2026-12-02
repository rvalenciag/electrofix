-- ElectroFix - Verificación integral de los datos de prueba.
-- Ejecutar después de los archivos 01 a 06; no modifica datos.
-- Los recuentos esperados corresponden a una base vacía antes del llenado.

BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY;

-- 01. RECUENTO DE TABLAS
WITH conteo(orden, tabla, esperado, actual) AS (
    VALUES
        (1,  'usuario',             36,   (SELECT COUNT(*) FROM usuario)),
        (2,  'marca',               25,   (SELECT COUNT(*) FROM marca)),
        (3,  'categoria_producto', 23,   (SELECT COUNT(*) FROM categoria_producto)),
        (4,  'equipo',              80,   (SELECT COUNT(*) FROM equipo)),
        (5,  'producto',            120,  (SELECT COUNT(*) FROM producto)),
        (6,  'variante_producto',   250,  (SELECT COUNT(*) FROM variante_producto)),
        (7,  'campo_categoria',     60,   (SELECT COUNT(*) FROM campo_categoria)),
        (8,  'valor_especificacion',750,  (SELECT COUNT(*) FROM valor_especificacion)),
        (9,  'compatibilidad',      90,   (SELECT COUNT(*) FROM compatibilidad)),
        (10, 'imagen_variante',     350,  (SELECT COUNT(*) FROM imagen_variante)),
        (11, 'configuracion',       1,    (SELECT COUNT(*) FROM configuracion)),
        (12, 'compra',              150,  (SELECT COUNT(*) FROM compra)),
        (13, 'detalle_compra',      400,  (SELECT COUNT(*) FROM detalle_compra)),
        (14, 'cambio_producto',     15,   (SELECT COUNT(*) FROM cambio_producto)),
        (15, 'pago',                184,  (SELECT COUNT(*) FROM pago)),
        (16, 'movimiento_stock',    734,  (SELECT COUNT(*) FROM movimiento_stock)),
        (17, 'bitacora',            1248, (SELECT COUNT(*) FROM bitacora))
),
resultado AS (
    SELECT * FROM conteo
    UNION ALL
    SELECT 18, 'TOTAL', SUM(esperado), SUM(actual) FROM conteo
)
SELECT tabla, esperado, actual, actual - esperado AS diferencia,
       CASE WHEN actual = esperado THEN 'OK' ELSE 'REVISAR' END AS resultado
FROM resultado
ORDER BY orden;

-- 02. CONTROLES DE INTEGRIDAD
-- En esta sección todas las incidencias deberían ser cero.
WITH RECURSIVE jerarquia AS (
    SELECT id AS origen, id_categoria_padre AS siguiente,
           ARRAY[id] AS ruta, FALSE AS ciclo
    FROM categoria_producto
    UNION ALL
    SELECT j.origen, c.id_categoria_padre, j.ruta || c.id, c.id = ANY(j.ruta)
    FROM jerarquia j
    JOIN categoria_producto c ON c.id = j.siguiente
    WHERE NOT j.ciclo
),
totales_detalle AS (
    SELECT id_compra, COUNT(*) AS detalles, SUM(cantidad * precio_unitario) AS total
    FROM detalle_compra GROUP BY id_compra
),
cobros AS (
    SELECT id_compra, SUM(monto) FILTER (WHERE estado = 'CONFIRMADO') AS confirmado
    FROM pago WHERE id_compra IS NOT NULL GROUP BY id_compra
),
compras AS (
    SELECT c.*,
           CASE WHEN c.id_vendedor IS NOT NULL THEN 'POS'
                WHEN c.anticipo > 0 THEN 'RESERVA' ELSE 'WEB' END AS tipo,
           COALESCE(p.confirmado, 0) AS cobrado
    FROM compra c LEFT JOIN cobros p ON p.id_compra = c.id
),
historial AS (
    SELECT id, id_variante_producto, fecha_hora,
           SUM(cantidad) OVER (
               PARTITION BY id_variante_producto ORDER BY fecha_hora, id
               ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
           ) AS saldo
    FROM movimiento_stock
),
controles(orden, control, incidencias) AS (
    SELECT 1, 'Código de usuario no corresponde a ID y rol', COUNT(*)
    FROM usuario u
    WHERE u.codigo_usuario <> (CASE WHEN u.rol = 'CLIENTE' THEN 'CLI-' ELSE 'PER-' END)
                              || (u.id::BIGINT + 350999)::TEXT

    UNION ALL
    SELECT 2, 'Cuentas de prueba sin formato bcrypt', COUNT(*)
    FROM usuario
    WHERE correo LIKE '%@electrofix.test'
      AND contrasena !~ '^[$]2[aby][$][0-9]{2}[$][./A-Za-z0-9]{53}$'

    UNION ALL
    SELECT 3, 'Ciclos en categorías', COUNT(DISTINCT origen)
    FROM jerarquia WHERE ciclo

    UNION ALL
    SELECT 4, 'Variantes activas con producto inactivo', COUNT(*)
    FROM variante_producto v JOIN producto p ON p.id = v.id_producto
    WHERE v.estado = 'ACTIVO' AND p.estado = 'INACTIVO'

    UNION ALL
    SELECT 5, 'Especificaciones de categoría incorrecta', COUNT(*)
    FROM valor_especificacion e
    JOIN campo_categoria c ON c.id = e.id_campo_categoria
    JOIN variante_producto v ON v.id = e.id_variante_producto
    JOIN producto p ON p.id = v.id_producto
    WHERE c.id_categoria_producto <> p.id_categoria_producto

    UNION ALL
    SELECT 6, 'Campos obligatorios sin valor', COUNT(*)
    FROM variante_producto v
    JOIN producto p ON p.id = v.id_producto
    JOIN campo_categoria c ON c.id_categoria_producto = p.id_categoria_producto
    LEFT JOIN valor_especificacion e ON e.id_variante_producto = v.id
                                  AND e.id_campo_categoria = c.id
    WHERE c.obligatorio AND e.id_campo_categoria IS NULL

    UNION ALL
    SELECT 7, 'Formato de especificación incompatible con tipo', COUNT(*)
    FROM valor_especificacion e JOIN campo_categoria c ON c.id = e.id_campo_categoria
    WHERE NOT CASE c.tipo_dato
        WHEN 'ENTERO' THEN e.valor ~ '^[+-]?[0-9]+$'
        WHEN 'DECIMAL' THEN e.valor ~ '^[+-]?[0-9]+([.][0-9]+)?$'
        WHEN 'BOOLEANO' THEN lower(e.valor) IN ('true', 'false')
        WHEN 'FECHA' THEN e.valor ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
        ELSE btrim(e.valor) <> ''
    END

    UNION ALL
    SELECT 8, 'Repuestos de prueba sin compatibilidad', COUNT(*)
    FROM producto p
    JOIN categoria_producto c ON c.id = p.id_categoria_producto
    JOIN categoria_producto padre ON padre.id = c.id_categoria_padre
    WHERE padre.nombre = 'Repuestos'
      AND NOT EXISTS (SELECT 1 FROM compatibilidad e WHERE e.id_producto = p.id)

    UNION ALL
    SELECT 9, 'Herramientas o insumos con compatibilidad de prueba', COUNT(*)
    FROM compatibilidad e JOIN producto p ON p.id = e.id_producto
    JOIN categoria_producto c ON c.id = p.id_categoria_producto
    JOIN categoria_producto padre ON padre.id = c.id_categoria_padre
    WHERE padre.nombre IN ('Herramientas', 'Insumos')

    UNION ALL
    SELECT 10, 'Variantes sin imagen principal de prueba', COUNT(*)
    FROM variante_producto v
    WHERE NOT EXISTS (SELECT 1 FROM imagen_variante i
                      WHERE i.id_variante_producto = v.id AND i.orden = 1)

    UNION ALL
    SELECT 11, 'Compra sin detalles o con total incorrecto', COUNT(*)
    FROM compras c LEFT JOIN totales_detalle d ON d.id_compra = c.id
    WHERE d.id_compra IS NULL OR c.total <> d.total

    UNION ALL
    SELECT 12, 'Cliente de compra con rol incorrecto', COUNT(*)
    FROM compra c JOIN usuario u ON u.id = c.id_cliente
    WHERE u.rol <> 'CLIENTE'

    UNION ALL
    SELECT 13, 'Vendedor de compra con rol incorrecto', COUNT(*)
    FROM compra c JOIN usuario u ON u.id = c.id_vendedor
    WHERE u.rol NOT IN ('VENDEDOR', 'ADMINISTRADOR')

    UNION ALL
    SELECT 14, 'Venta POS con datos o estado incompatibles con el llenado', COUNT(*)
    FROM compras
    WHERE tipo = 'POS' AND (anticipo <> 0 OR estado <> 'ENTREGADO'
                             OR modalidad_entrega <> 'RETIRO')

    UNION ALL
    SELECT 15, 'Compra con modalidad de entrega incompatible', COUNT(*)
    FROM compra
    WHERE (modalidad_entrega = 'RETIRO' AND datos_envio IS NOT NULL)
       OR (modalidad_entrega = 'ENVIO' AND NULLIF(btrim(datos_envio), '') IS NULL)
       OR (estado = 'DESPACHADO' AND modalidad_entrega <> 'ENVIO')
       OR (estado = 'LISTO_PARA_RETIRO' AND modalidad_entrega <> 'RETIRO')

    UNION ALL
    SELECT 16, 'Compra con cobro insuficiente, indebido o excesivo', COUNT(*)
    FROM compras
    WHERE cobrado > total
       OR (estado = 'PENDIENTE_PAGO' AND cobrado <> 0)
       OR (estado = 'CANCELADO' AND (
              (tipo <> 'RESERVA' AND cobrado <> 0)
              OR (tipo = 'RESERVA' AND cobrado NOT IN (0, anticipo))))
       OR (estado NOT IN ('PENDIENTE_PAGO', 'CANCELADO')
           AND (cobrado < CASE WHEN tipo = 'RESERVA' THEN anticipo ELSE total END))
       OR (estado IN ('ENTREGADO', 'DESPACHADO') AND cobrado <> total)

    UNION ALL
    SELECT 17, 'Reserva con importe o fechas incoherentes', COUNT(*)
    FROM compras c
    WHERE tipo = 'RESERVA' AND (
        anticipo <> ROUND(total * 0.50, 2)
        OR (cobrado = 0 AND fecha_hora_vencimiento IS NOT NULL)
        OR (cobrado > 0 AND fecha_hora_vencimiento IS NULL)
        OR (cobrado > 0 AND NOT EXISTS (
            SELECT 1 FROM pago p
            WHERE p.id_compra = c.id AND p.estado = 'CONFIRMADO'
              AND p.monto = c.anticipo AND p.metodo_pago = 'QR'
              AND p.fecha_vencimiento_qr IS NOT NULL
              AND p.fecha_hora_confirmacion < c.fecha_hora_vencimiento
        ))
        OR (estado = 'CANCELADO' AND cobrado > 0
            AND fecha_hora_cancelacion < fecha_hora_vencimiento)
    )

    UNION ALL
    SELECT 18, 'Pago POS no confirmado o con QR dinámico', COUNT(*)
    FROM pago p JOIN compras c ON c.id = p.id_compra
    WHERE c.tipo = 'POS' AND (p.estado <> 'CONFIRMADO' OR p.fecha_vencimiento_qr IS NOT NULL)

    UNION ALL
    SELECT 19, 'Pago de compra web directa sin QR dinámico', COUNT(*)
    FROM pago p JOIN compras c ON c.id = p.id_compra
    WHERE c.tipo = 'WEB' AND (p.metodo_pago <> 'QR' OR p.fecha_vencimiento_qr IS NULL)

    UNION ALL
    SELECT 20, 'Pago presencial de saldo sin anticipo previo', COUNT(*)
    FROM pago p JOIN compras c ON c.id = p.id_compra
    WHERE c.tipo = 'RESERVA' AND p.fecha_vencimiento_qr IS NULL AND (
        p.estado <> 'CONFIRMADO' OR p.monto <> c.total - c.anticipo
        OR NOT EXISTS (SELECT 1 FROM pago previo
                       WHERE previo.id_compra = c.id AND previo.id <> p.id
                         AND previo.estado = 'CONFIRMADO' AND previo.monto = c.anticipo
                         AND previo.metodo_pago = 'QR' AND previo.fecha_vencimiento_qr IS NOT NULL
                         AND previo.fecha_hora_confirmacion <= p.fecha_hora)
    )

    UNION ALL
    SELECT 21, 'Confirmación de pago anterior a emisión o posterior a expiración', COUNT(*)
    FROM pago
    WHERE estado = 'CONFIRMADO' AND (
        fecha_hora_confirmacion < fecha_hora
        OR (fecha_vencimiento_qr IS NOT NULL AND fecha_hora_confirmacion > fecha_vencimiento_qr)
    )

    UNION ALL
    SELECT 22, 'Pagos generados antes de la compra o del cambio', COUNT(*)
    FROM pago p LEFT JOIN compra c ON c.id = p.id_compra
    LEFT JOIN cambio_producto cp ON cp.id = p.id_cambio_producto
    WHERE p.fecha_hora < COALESCE(c.fecha_hora, cp.fecha_hora)

    UNION ALL
    SELECT 23, 'Cambio con precio, estado, responsable o diferencia indebida', COUNT(*)
    FROM cambio_producto cp
    JOIN detalle_compra d ON d.id_compra = cp.id_compra AND d.id_detalle = cp.id_detalle_compra
    JOIN compra c ON c.id = cp.id_compra
    JOIN usuario u ON u.id = cp.id_usuario_responsable
    WHERE cp.precio_reemplazo < d.precio_unitario
       OR c.estado <> 'ENTREGADO' OR cp.fecha_hora < c.fecha_hora
       OR u.rol NOT IN ('VENDEDOR', 'ADMINISTRADOR')
       OR COALESCE((SELECT SUM(p.monto) FROM pago p
                    WHERE p.id_cambio_producto = cp.id AND p.estado = 'CONFIRMADO'), 0)
         <> cp.precio_reemplazo - d.precio_unitario
       OR EXISTS (SELECT 1 FROM pago p WHERE p.id_cambio_producto = cp.id
                  AND (p.estado <> 'CONFIRMADO' OR p.fecha_vencimiento_qr IS NOT NULL))

    UNION ALL
    SELECT 24, 'Cantidad de cambios superior a las unidades compradas', COUNT(*)
    FROM detalle_compra d
    WHERE (SELECT COUNT(*) FROM cambio_producto cp
           WHERE cp.id_compra = d.id_compra AND cp.id_detalle_compra = d.id_detalle) > d.cantidad

    UNION ALL
    SELECT 25, 'Stock actual diferente a la suma de movimientos', COUNT(*)
    FROM variante_producto v
    WHERE v.stock <> COALESCE((SELECT SUM(m.cantidad) FROM movimiento_stock m
                              WHERE m.id_variante_producto = v.id), 0)

    UNION ALL
    SELECT 26, 'Saldo histórico de stock negativo', COUNT(*)
    FROM historial WHERE saldo < 0

    UNION ALL
    SELECT 27, 'Movimiento de compra asociado a una variante incorrecta', COUNT(*)
    FROM movimiento_stock m
    JOIN detalle_compra d ON d.id_compra = m.id_compra AND d.id_detalle = m.id_detalle_compra
    WHERE m.id_variante_producto <> d.id_variante_producto

    UNION ALL
    SELECT 28, 'Descuento neto de stock distinto al detalle de compra', COUNT(*)
    FROM detalle_compra d JOIN compras c ON c.id = d.id_compra
    WHERE COALESCE((SELECT SUM(m.cantidad) FROM movimiento_stock m
                    WHERE m.id_compra = d.id_compra AND m.id_detalle_compra = d.id_detalle), 0)
       <> CASE WHEN c.estado IN ('PENDIENTE_PAGO', 'CANCELADO') THEN 0 ELSE -d.cantidad END

    UNION ALL
    SELECT 29, 'Motivo de movimiento incompatible con la operación', COUNT(*)
    FROM movimiento_stock m JOIN compras c ON c.id = m.id_compra
    WHERE NOT (
        (c.tipo = 'POS' AND m.motivo = 'VENTA_POS')
        OR (c.tipo = 'WEB' AND m.motivo = 'VENTA_WEB')
        OR (c.tipo = 'RESERVA' AND m.motivo = 'RESERVA')
        OR (c.tipo = 'RESERVA' AND c.estado = 'CANCELADO' AND m.motivo = 'LIBERACION_RESERVA')
    )

    UNION ALL
    SELECT 30, 'Reserva cancelada pagada sin descuento y liberación completos', COUNT(*)
    FROM detalle_compra d JOIN compras c ON c.id = d.id_compra
    WHERE c.tipo = 'RESERVA' AND c.estado = 'CANCELADO' AND c.cobrado > 0
      AND (
        COALESCE((SELECT SUM(m.cantidad) FROM movimiento_stock m
                  WHERE m.id_compra = d.id_compra AND m.id_detalle_compra = d.id_detalle
                    AND m.motivo = 'RESERVA'), 0) <> -d.cantidad
        OR COALESCE((SELECT SUM(m.cantidad) FROM movimiento_stock m
                     WHERE m.id_compra = d.id_compra AND m.id_detalle_compra = d.id_detalle
                       AND m.motivo = 'LIBERACION_RESERVA'), 0) <> d.cantidad
      )

    UNION ALL
    SELECT 31, 'Pedido no pagado con movimiento de stock', COUNT(*)
    FROM movimiento_stock m JOIN compras c ON c.id = m.id_compra
    WHERE c.cobrado = 0

    UNION ALL
    SELECT 32, 'Cambio sin devolución y reemplazo correctos', COUNT(*)
    FROM cambio_producto cp
    JOIN detalle_compra d ON d.id_compra = cp.id_compra AND d.id_detalle = cp.id_detalle_compra
    WHERE (SELECT COUNT(*) FROM movimiento_stock m WHERE m.id_cambio_producto = cp.id) <> 2
       OR NOT EXISTS (SELECT 1 FROM movimiento_stock m WHERE m.id_cambio_producto = cp.id
                      AND m.motivo = 'CAMBIO_DEVOLUCION' AND m.cantidad = 1
                      AND m.id_variante_producto = d.id_variante_producto)
       OR NOT EXISTS (SELECT 1 FROM movimiento_stock m WHERE m.id_cambio_producto = cp.id
                      AND m.motivo = 'CAMBIO_REEMPLAZO' AND m.cantidad = -1
                      AND m.id_variante_producto = cp.id_variante_reemplazo)

    UNION ALL
    SELECT 33, 'Movimiento manual con responsable de rol incorrecto', COUNT(*)
    FROM movimiento_stock m LEFT JOIN usuario u ON u.id = m.id_usuario_responsable
    WHERE m.motivo IN ('STOCK_INICIAL', 'REPOSICION', 'AJUSTE', 'DANO')
      AND (u.id IS NULL OR u.rol NOT IN ('VENDEDOR', 'ADMINISTRADOR'))

    UNION ALL
    SELECT 34, 'Movimiento sin registro único en bitácora', COUNT(*)
    FROM movimiento_stock m
    WHERE (SELECT COUNT(*) FROM bitacora b WHERE b.id_movimiento_stock = m.id) <> 1

    UNION ALL
    SELECT 35, 'Bitácora de movimiento con datos incompatibles', COUNT(*)
    FROM bitacora b JOIN movimiento_stock m ON m.id = b.id_movimiento_stock
    LEFT JOIN cambio_producto cp ON cp.id = m.id_cambio_producto
    WHERE b.fecha_hora IS DISTINCT FROM m.fecha_hora
       OR b.accion IS DISTINCT FROM m.motivo
       OR b.id_usuario IS DISTINCT FROM m.id_usuario_responsable
       OR b.id_compra IS DISTINCT FROM COALESCE(m.id_compra, cp.id_compra)

    UNION ALL
    SELECT 36, 'Compra sin evento de registro en bitácora', COUNT(*)
    FROM compra c
    WHERE NOT EXISTS (SELECT 1 FROM bitacora b WHERE b.id_compra = c.id
                      AND b.accion IN ('REGISTRAR_VENTA_POS', 'REGISTRAR_PEDIDO_WEB', 'REGISTRAR_RESERVA'))

    UNION ALL
    SELECT 37, 'Eventos futuros en bitácora', COUNT(*)
    FROM bitacora WHERE fecha_hora > CURRENT_TIMESTAMP

    UNION ALL
    SELECT 38, 'Código de compra no corresponde al ID', COUNT(*)
    FROM compra
    WHERE codigo_compra IS NULL
       OR codigo_compra !~ '^PED-[0-9]{12}$'
       OR codigo_compra <> 'PED-' || (id + 102033999999)::TEXT
)
SELECT control, incidencias,
       CASE WHEN incidencias = 0 THEN 'OK' ELSE 'REVISAR' END AS resultado
FROM controles ORDER BY orden;

-- 03. ALERTAS TEMPORALES (no son errores del llenado)
SELECT 'QR pendiente cuya vigencia terminó' AS alerta, COUNT(*) AS cantidad
FROM pago WHERE estado = 'PENDIENTE' AND fecha_vencimiento_qr <= CURRENT_TIMESTAMP
UNION ALL
SELECT 'Reserva activa cuyo plazo terminó', COUNT(*)
FROM compra c
WHERE c.anticipo > 0 AND c.estado IN ('PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO')
  AND c.fecha_hora_vencimiento <= CURRENT_TIMESTAMP;

-- 04. RESUMEN COMERCIAL
SELECT CASE WHEN c.id_vendedor IS NOT NULL THEN 'POS'
            WHEN c.anticipo > 0 THEN 'RESERVA' ELSE 'WEB' END AS tipo,
       c.estado, COUNT(*) AS cantidad, SUM(c.total) AS importe_pedidos
FROM compra c
GROUP BY 1, c.estado
ORDER BY 1, c.estado;

SELECT estado, metodo_pago, COUNT(*) AS cantidad, SUM(monto) AS importe
FROM pago
GROUP BY estado, metodo_pago
ORDER BY estado, metodo_pago;

-- Ingresos reconocidos por pagos confirmados: no sumar el total de las compras.
WITH ingresos AS (
    SELECT CASE WHEN p.id_cambio_producto IS NOT NULL THEN 'CAMBIOS'
                WHEN c.id_vendedor IS NOT NULL THEN 'POS'
                WHEN c.anticipo > 0 THEN 'RESERVA' ELSE 'WEB' END AS origen,
           p.monto
    FROM pago p LEFT JOIN compra c ON c.id = p.id_compra
    WHERE p.estado = 'CONFIRMADO'
), totales AS (
    SELECT origen, SUM(monto) AS actual FROM ingresos GROUP BY origen
), esperado(origen, importe) AS (
    VALUES ('POS', 61484.00), ('WEB', 33840.00),
           ('RESERVA', 17065.00), ('CAMBIOS', 432.00)
), resultado AS (
    SELECT e.origen, e.importe AS esperado, COALESCE(t.actual, 0) AS actual
    FROM esperado e LEFT JOIN totales t ON t.origen = e.origen
)
SELECT origen, esperado, actual, actual - esperado AS diferencia
FROM (
    SELECT * FROM resultado
    UNION ALL SELECT 'TOTAL', SUM(esperado), SUM(actual) FROM resultado
) r
ORDER BY CASE WHEN origen = 'TOTAL' THEN 1 ELSE 0 END, origen;

-- 05. RESUMEN DEL INVENTARIO Y MOVIMIENTOS
SELECT CASE WHEN estado = 'INACTIVO' THEN 'INACTIVAS'
            WHEN stock = 0 THEN 'AGOTADAS'
            WHEN stock <= stock_minimo THEN 'STOCK BAJO'
            ELSE 'STOCK SUFICIENTE' END AS estado_inventario,
       COUNT(*) AS variantes, SUM(stock) AS unidades
FROM variante_producto
GROUP BY 1 ORDER BY 1;

SELECT motivo, COUNT(*) AS movimientos, SUM(cantidad) AS variacion_neta
FROM movimiento_stock
GROUP BY motivo ORDER BY motivo;

SELECT 5226 AS unidades_esperadas, COALESCE(SUM(stock), 0) AS unidades_actuales,
       CASE WHEN COALESCE(SUM(stock), 0) = 5226 THEN 'OK' ELSE 'REVISAR' END AS resultado
FROM variante_producto;

-- 06. RESUMEN DE BITACORA
SELECT modulo, accion, COUNT(*) AS registros
FROM bitacora
GROUP BY modulo, accion ORDER BY modulo, accion;

COMMIT;
