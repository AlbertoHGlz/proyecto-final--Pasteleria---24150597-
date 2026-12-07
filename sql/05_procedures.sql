-- ============================================================
-- 05_procedures.sql
-- Procedimientos almacenados para reportes y procesos
-- Mínimo 5, con IN/OUT, JOINs, GROUP BY, cursor y SIGNAL
-- ============================================================

DELIMITER $$

-- ------------------------------------------------------------
-- 1. Reporte de ventas por rango de fechas
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_reporte_ventas_periodo$$
CREATE PROCEDURE sp_reporte_ventas_periodo(
    IN  p_fecha_inicio DATE,
    IN  p_fecha_fin    DATE,
    OUT p_total_ventas DECIMAL(14,2),
    OUT p_num_tickets  INT
)
BEGIN
    IF p_fecha_inicio IS NULL OR p_fecha_fin IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Las fechas de inicio y fin son obligatorias';
    END IF;

    IF p_fecha_inicio > p_fecha_fin THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La fecha de inicio no puede ser posterior a la fecha fin';
    END IF;

    SELECT
        COALESCE(SUM(total), 0),
        COUNT(*)
    INTO p_total_ventas, p_num_tickets
    FROM ventas
    WHERE estado = 'completada'
      AND DATE(fecha) BETWEEN p_fecha_inicio AND p_fecha_fin;

    -- Result set detallado
    SELECT
        v.id_venta,
        v.fecha,
        COALESCE(c.nombre, 'Mostrador') AS cliente,
        e.nombre AS vendedor,
        v.total,
        v.estado
    FROM ventas v
    LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
    INNER JOIN empleados e ON e.id_empleado = v.id_empleado
    WHERE v.estado = 'completada'
      AND DATE(v.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
    ORDER BY v.fecha DESC;
END$$

-- ------------------------------------------------------------
-- 2. Productos más vendidos
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_productos_mas_vendidos$$
CREATE PROCEDURE sp_productos_mas_vendidos(
    IN p_limite INT
)
BEGIN
    IF p_limite IS NULL OR p_limite <= 0 THEN
        SET p_limite = 10;
    END IF;

    SELECT
        p.id_producto,
        p.nombre,
        cat.nombre AS categoria,
        SUM(d.cantidad) AS unidades_vendidas,
        SUM(d.subtotal) AS monto_total
    FROM detalle_ventas d
    INNER JOIN productos p ON p.id_producto = d.id_producto
    INNER JOIN categorias cat ON cat.id_categoria = p.id_categoria
    INNER JOIN ventas v ON v.id_venta = d.id_venta
    WHERE v.estado = 'completada'
    GROUP BY p.id_producto, p.nombre, cat.nombre
    ORDER BY unidades_vendidas DESC
    LIMIT p_limite;
END$$

-- ------------------------------------------------------------
-- 3. Alertas de stock bajo (productos e ingredientes)
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_alertas_stock_bajo$$
CREATE PROCEDURE sp_alertas_stock_bajo()
BEGIN
    -- Productos
    SELECT
        'PRODUCTO' AS tipo,
        p.id_producto AS id,
        p.nombre,
        p.stock AS stock_actual,
        p.stock_minimo,
        (p.stock_minimo - p.stock) AS faltante
    FROM productos p
    WHERE p.activo = 1 AND p.stock <= p.stock_minimo

    UNION ALL

    -- Ingredientes
    SELECT
        'INGREDIENTE' AS tipo,
        i.id_ingrediente AS id,
        i.nombre,
        i.stock AS stock_actual,
        i.stock_minimo,
        (i.stock_minimo - i.stock) AS faltante
    FROM ingredientes i
    WHERE i.activo = 1 AND i.stock <= i.stock_minimo
    ORDER BY faltante DESC;
END$$

-- ------------------------------------------------------------
-- 4. Ventas por cliente (con cursor para resumen)
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_ventas_por_cliente$$
CREATE PROCEDURE sp_ventas_por_cliente(
    IN p_id_cliente INT
)
BEGIN
    DECLARE v_nombre VARCHAR(120);
    DECLARE v_total_cliente DECIMAL(14,2) DEFAULT 0;
    DECLARE v_num_compras INT DEFAULT 0;
    DECLARE done INT DEFAULT 0;
    DECLARE v_monto DECIMAL(12,2);

    DECLARE cur_ventas CURSOR FOR
        SELECT total
        FROM ventas
        WHERE id_cliente = p_id_cliente AND estado = 'completada';

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    IF p_id_cliente IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Debe indicar un id de cliente';
    END IF;

    SELECT nombre INTO v_nombre
    FROM clientes
    WHERE id_cliente = p_id_cliente;

    IF v_nombre IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cliente no encontrado';
    END IF;

    OPEN cur_ventas;
    read_loop: LOOP
        FETCH cur_ventas INTO v_monto;
        IF done = 1 THEN
            LEAVE read_loop;
        END IF;
        SET v_total_cliente = v_total_cliente + v_monto;
        SET v_num_compras = v_num_compras + 1;
    END LOOP;
    CLOSE cur_ventas;

    -- Resumen
    SELECT
        p_id_cliente AS id_cliente,
        v_nombre AS cliente,
        v_num_compras AS numero_compras,
        v_total_cliente AS total_gastado;

    -- Detalle
    SELECT
        v.id_venta,
        v.fecha,
        v.total,
        GROUP_CONCAT(CONCAT(p.nombre, ' x', d.cantidad) SEPARATOR ', ') AS productos
    FROM ventas v
    INNER JOIN detalle_ventas d ON d.id_venta = v.id_venta
    INNER JOIN productos p ON p.id_producto = d.id_producto
    WHERE v.id_cliente = p_id_cliente AND v.estado = 'completada'
    GROUP BY v.id_venta, v.fecha, v.total
    ORDER BY v.fecha DESC;
END$$

-- ------------------------------------------------------------
-- 5. Valor del inventario actual
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_valor_inventario$$
CREATE PROCEDURE sp_valor_inventario(
    OUT p_valor_productos DECIMAL(14,2),
    OUT p_valor_ingredientes DECIMAL(14,2)
)
BEGIN
    SELECT COALESCE(SUM(stock * precio), 0)
    INTO p_valor_productos
    FROM productos
    WHERE activo = 1;

    SELECT COALESCE(SUM(stock * costo_unitario), 0)
    INTO p_valor_ingredientes
    FROM ingredientes
    WHERE activo = 1;

    -- Result set combinado
    SELECT
        'Productos terminados' AS concepto,
        p_valor_productos AS valor
    UNION ALL
    SELECT
        'Ingredientes',
        p_valor_ingredientes
    UNION ALL
    SELECT
        'TOTAL INVENTARIO',
        p_valor_productos + p_valor_ingredientes;
END$$

-- ------------------------------------------------------------
-- 6. (Extra) Registrar venta completa de forma transaccional
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_registrar_venta$$
CREATE PROCEDURE sp_registrar_venta(
    IN  p_id_cliente   INT,
    IN  p_id_empleado  INT,
    IN  p_observaciones VARCHAR(255),
    OUT p_id_venta     INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    INSERT INTO ventas (id_cliente, id_empleado, observaciones, total, estado)
    VALUES (p_id_cliente, p_id_empleado, p_observaciones, 0, 'completada');

    SET p_id_venta = LAST_INSERT_ID();

    COMMIT;
END$$

DELIMITER ;
