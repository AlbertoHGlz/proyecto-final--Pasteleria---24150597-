-- ============================================================
-- 01_schema.sql
-- Sistema de Gestión para Pastelería - Esquema completo
-- Dominio: Pastelería / Panadería (ventas + inventario)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. categorias
-- ------------------------------------------------------------
DROP TABLE IF EXISTS categorias;
CREATE TABLE categorias (
    id_categoria    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(80)  NOT NULL,
    descripcion     VARCHAR(255) NULL,
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. productos
-- ------------------------------------------------------------
DROP TABLE IF EXISTS productos;
CREATE TABLE productos (
    id_producto     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_categoria    INT UNSIGNED NOT NULL,
    nombre          VARCHAR(120) NOT NULL,
    descripcion     TEXT         NULL,
    imagen          VARCHAR(255) NULL COMMENT 'Nombre del archivo en assets/img/productos/',
    precio          DECIMAL(10,2) NOT NULL,
    stock           INT          NOT NULL DEFAULT 0,
    stock_minimo    INT          NOT NULL DEFAULT 5,
    unidad          VARCHAR(20)  NOT NULL DEFAULT 'pieza',
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_productos_precio CHECK (precio >= 0),
    CONSTRAINT ck_productos_stock  CHECK (stock >= 0),
    CONSTRAINT ck_productos_stock_min CHECK (stock_minimo >= 0),
    INDEX idx_productos_categoria (id_categoria),
    INDEX idx_productos_nombre (nombre),
    INDEX idx_productos_activo_stock (activo, stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. clientes
-- ------------------------------------------------------------
DROP TABLE IF EXISTS clientes;
CREATE TABLE clientes (
    id_cliente      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(120) NOT NULL,
    telefono        VARCHAR(20)  NULL,
    email           VARCHAR(120) NULL,
    direccion       VARCHAR(255) NULL,
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_clientes_email UNIQUE (email),
    INDEX idx_clientes_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. empleados (usuarios de la aplicación)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS empleados;
CREATE TABLE empleados (
    id_empleado     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(120) NOT NULL,
    usuario         VARCHAR(50)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    rol             ENUM('admin','vendedor','auditor') NOT NULL DEFAULT 'vendedor',
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_empleados_usuario UNIQUE (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. ingredientes
-- ------------------------------------------------------------
DROP TABLE IF EXISTS ingredientes;
CREATE TABLE ingredientes (
    id_ingrediente  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(100) NOT NULL,
    unidad          VARCHAR(20)  NOT NULL DEFAULT 'kg',   -- kg, g, l, ml, pieza
    stock           DECIMAL(12,3) NOT NULL DEFAULT 0,
    stock_minimo    DECIMAL(12,3) NOT NULL DEFAULT 1,
    costo_unitario  DECIMAL(10,4) NOT NULL DEFAULT 0,
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_ingredientes_nombre UNIQUE (nombre),
    CONSTRAINT ck_ingredientes_stock CHECK (stock >= 0),
    CONSTRAINT ck_ingredientes_costo CHECK (costo_unitario >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. recetas (producto_ingredientes) - relación N:M
-- ------------------------------------------------------------
DROP TABLE IF EXISTS recetas;
CREATE TABLE recetas (
    id_producto     INT UNSIGNED NOT NULL,
    id_ingrediente  INT UNSIGNED NOT NULL,
    cantidad        DECIMAL(10,3) NOT NULL,
    PRIMARY KEY (id_producto, id_ingrediente),
    CONSTRAINT fk_recetas_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_recetas_ingrediente
        FOREIGN KEY (id_ingrediente) REFERENCES ingredientes(id_ingrediente)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_recetas_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. ventas
-- ------------------------------------------------------------
DROP TABLE IF EXISTS ventas;
CREATE TABLE ventas (
    id_venta        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente      INT UNSIGNED NULL,
    id_empleado     INT UNSIGNED NOT NULL,
    fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total           DECIMAL(12,2) NOT NULL DEFAULT 0,
    estado          ENUM('completada','cancelada') NOT NULL DEFAULT 'completada',
    observaciones   VARCHAR(255) NULL,
    CONSTRAINT fk_ventas_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_ventas_empleado
        FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_ventas_total CHECK (total >= 0),
    INDEX idx_ventas_fecha (fecha),
    INDEX idx_ventas_estado (estado),
    INDEX idx_ventas_empleado (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. detalle_ventas
-- ------------------------------------------------------------
DROP TABLE IF EXISTS detalle_ventas;
CREATE TABLE detalle_ventas (
    id_detalle      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta        INT UNSIGNED NOT NULL,
    id_producto     INT UNSIGNED NOT NULL,
    cantidad        INT          NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detalle_venta
        FOREIGN KEY (id_venta) REFERENCES ventas(id_venta)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT ck_detalle_precio   CHECK (precio_unitario >= 0),
    INDEX idx_detalle_venta (id_venta),
    INDEX idx_detalle_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. auditoria (para triggers de auditoría)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS auditoria;
CREATE TABLE auditoria (
    id_auditoria    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tabla           VARCHAR(50)  NOT NULL,
    id_registro     INT UNSIGNED NOT NULL,
    accion          ENUM('INSERT','UPDATE','DELETE') NOT NULL,
    datos_anteriores JSON NULL,
    datos_nuevos    JSON NULL,
    usuario_bd      VARCHAR(64)  NULL,
    fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_tabla_fecha (tabla, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Índices adicionales justificados:
-- - idx_productos_activo_stock : consultas frecuentes de productos disponibles y alertas de stock bajo
-- - idx_ventas_fecha           : reportes por rango de fechas
-- - idx_detalle_venta          : joins rápidos al consultar una venta completa
