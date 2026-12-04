BEGIN;

-- 01. CAMPOS ADICIONALES
ALTER TABLE pago
    ADD COLUMN IF NOT EXISTS proveedor_qr VARCHAR(30),
    ADD COLUMN IF NOT EXISTS qr_order_id VARCHAR(120),
    ADD COLUMN IF NOT EXISTS qr_checkout_id VARCHAR(120),
    ADD COLUMN IF NOT EXISTS qr_data_url TEXT;

-- 02. RESTRICCIONES
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'pago'::regclass
            AND conname = 'ck_pago_qr_proveedor'
    ) THEN
        ALTER TABLE pago
            ADD CONSTRAINT ck_pago_qr_proveedor
            CHECK (
                proveedor_qr IS NULL
                OR proveedor_qr IN ('simulador', 'pagosya_sandbox')
            );
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'pago'::regclass
            AND conname = 'ck_pago_qr_datos'
    ) THEN
        ALTER TABLE pago
            ADD CONSTRAINT ck_pago_qr_datos
            CHECK (
                CASE
                    WHEN proveedor_qr IS NULL THEN
                        qr_order_id IS NULL
                        AND qr_checkout_id IS NULL
                        AND qr_data_url IS NULL

                    WHEN proveedor_qr = 'simulador' THEN
                        metodo_pago = 'QR'
                        AND id_compra IS NOT NULL
                        AND fecha_vencimiento_qr IS NOT NULL
                        AND qr_order_id IS NULL
                        AND qr_checkout_id IS NULL
                        AND qr_data_url IS NULL

                    WHEN proveedor_qr = 'pagosya_sandbox' THEN
                        metodo_pago = 'QR'
                        AND id_compra IS NOT NULL
                        AND fecha_vencimiento_qr IS NOT NULL
                        AND qr_order_id IS NOT NULL
                        AND btrim(qr_order_id) <> ''
                        AND qr_checkout_id IS NOT NULL
                        AND btrim(qr_checkout_id) <> ''
                        AND qr_data_url IS NOT NULL
                        AND btrim(qr_data_url) <> ''
                        AND qr_data_url ~ '^data:image/[A-Za-z0-9.+-]+;base64,'

                    ELSE FALSE
                END
            );
    END IF;
END;
$$;

-- 03. INDICES
CREATE UNIQUE INDEX IF NOT EXISTS uq_pago_qr_order_id
    ON pago (proveedor_qr, qr_order_id)
    WHERE qr_order_id IS NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_pago_qr_checkout_id
    ON pago (proveedor_qr, qr_checkout_id)
    WHERE qr_checkout_id IS NOT NULL;

-- 04. PROTECCION DEL HISTORIAL DE PAGOS
CREATE OR REPLACE FUNCTION fn_pago_proteger_historial()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'Los pagos no se eliminan; conserve su historial';
    END IF;

    IF (
        NEW.monto,
        NEW.metodo_pago,
        NEW.id_compra,
        NEW.id_cambio_producto,
        NEW.fecha_hora,
        NEW.fecha_vencimiento_qr,
        NEW.proveedor_qr,
        NEW.qr_order_id,
        NEW.qr_checkout_id,
        NEW.qr_data_url
    ) IS DISTINCT FROM (
        OLD.monto,
        OLD.metodo_pago,
        OLD.id_compra,
        OLD.id_cambio_producto,
        OLD.fecha_hora,
        OLD.fecha_vencimiento_qr,
        OLD.proveedor_qr,
        OLD.qr_order_id,
        OLD.qr_checkout_id,
        OLD.qr_data_url
    ) THEN
        RAISE EXCEPTION 'Los datos esenciales del intento de pago son inmutables';
    END IF;

    IF OLD.estado = 'CONFIRMADO'
        AND (
            NEW.estado <> 'CONFIRMADO'
            OR NEW.fecha_hora_confirmacion IS DISTINCT FROM OLD.fecha_hora_confirmacion
        ) THEN
        RAISE EXCEPTION 'Un pago confirmado es inmutable';
    END IF;

    IF OLD.estado = 'EXPIRADO' AND NEW.estado = 'PENDIENTE' THEN
        RAISE EXCEPTION 'Un pago expirado no vuelve a pendiente';
    END IF;

    RETURN NEW;
END;
$$;

-- 05. COMENTARIOS
COMMENT ON COLUMN pago.proveedor_qr IS
    'Proveedor utilizado para generar el QR.';

COMMENT ON COLUMN pago.qr_order_id IS
    'Referencia unica del intento enviada por ElectroFix al proveedor QR.';

COMMENT ON COLUMN pago.qr_checkout_id IS
    'Identificador del checkout devuelto por el proveedor QR.';

COMMENT ON COLUMN pago.qr_data_url IS
    'Imagen del QR en formato Data URL proporcionada por el proveedor.';

COMMIT;
