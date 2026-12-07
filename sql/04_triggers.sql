-- ============================================================
-- 04_triggers.sql
-- Automatización de la pastelería
-- Mínimo 3 triggers con DEFINER correcto
-- ============================================================

DELIMITER $$

-- ------------------------------------------------------------
-- 1. Descontar stock de producto al registrar un detalle de venta
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_detalle_venta_descuento_stock$$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_detalle_venta_descuento_stock
AFTER INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    DECLARE v_stock_actual INT;
    DECLARE v_estado_venta VARCHAR(20);

    -- Solo afecta si la venta está completada
    SELECT estado INTO v_estado_venta
    FROM ventas
    WHERE id_venta = NEW.id_venta;

    IF v_estado_venta = 'completada' THEN
        SELECT stock INTO v_stock_actual
        FROM productos
        WHERE id_producto = NEW.id_producto
        FOR UPDATE;

        IF v_stock_actual < NEW.cantidad THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Stock insuficiente para el producto solicitado';
        END IF;

        UPDATE productos
        SET stock = stock - NEW.cantidad
        WHERE id_producto = NEW.id_producto;
    END IF;
END$$

-- ------------------------------------------------------------
-- 2. Restaurar stock cuando se cancela una venta
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_venta_cancelada_restaura_stock$$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_venta_cancelada_restaura_stock
AFTER UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado = 'completada' AND NEW.estado = 'cancelada' THEN
        UPDATE productos p
        INNER JOIN detalle_ventas d ON d.id_producto = p.id_producto
        SET p.stock = p.stock + d.cantidad
        WHERE d.id_venta = NEW.id_venta;
    END IF;
END$$

-- ------------------------------------------------------------
-- 3. Auditoría de cambios en productos (precio o stock manual)
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_productos_auditoria$$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_productos_auditoria
AFTER UPDATE ON productos
FOR EACH ROW
BEGIN
    IF OLD.precio <> NEW.precio OR OLD.stock <> NEW.stock OR OLD.activo <> NEW.activo THEN
        INSERT INTO auditoria (
            tabla,
            id_registro,
            accion,
            datos_anteriores,
            datos_nuevos,
            usuario_bd
        ) VALUES (
            'productos',
            NEW.id_producto,
            'UPDATE',
            JSON_OBJECT(
                'nombre', OLD.nombre,
                'precio', OLD.precio,
                'stock', OLD.stock,
                'activo', OLD.activo
            ),
            JSON_OBJECT(
                'nombre', NEW.nombre,
                'precio', NEW.precio,
                'stock', NEW.stock,
                'activo', NEW.activo
            ),
            USER()
        );
    END IF;
END$$

-- ------------------------------------------------------------
-- 4. (Extra) Actualizar total de la venta al insertar detalle
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_detalle_actualiza_total$$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_detalle_actualiza_total
AFTER INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    UPDATE ventas
    SET total = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM detalle_ventas
        WHERE id_venta = NEW.id_venta
    )
    WHERE id_venta = NEW.id_venta;
END$$

DELIMITER ;
