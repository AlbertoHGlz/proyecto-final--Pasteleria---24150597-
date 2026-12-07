-- ============================================================
-- 02_seed.sql
-- Datos iniciales de la Pastelería
-- ============================================================

SET NAMES utf8mb4;

-- Categorías
INSERT INTO categorias (nombre, descripcion) VALUES
('Pasteles', 'Pasteles completos y porciones'),
('Panadería', 'Pan dulce, bolillos y variedades'),
('Galletas', 'Galletas artesanales y surtidos'),
('Postres individuales', 'Cupcakes, brownies, flanes'),
('Bebidas', 'Café, chocolate y refrescos');

-- Productos
INSERT INTO productos (id_categoria, nombre, descripcion, precio, stock, stock_minimo, unidad) VALUES
(1, 'Pastel de Chocolate 3 leches', 'Pastel de 8 porciones con crema de 3 leches y chocolate', 450.00, 12, 3, 'pieza'),
(1, 'Pastel de Vainilla con Fresas', 'Pastel de vainilla relleno de crema y fresas frescas', 420.00, 8, 3, 'pieza'),
(1, 'Pastel de Tres Leches Clásico', 'El favorito de la casa, 10 porciones', 380.00, 15, 4, 'pieza'),
(2, 'Concha de Vainilla', 'Pan dulce tradicional', 18.00, 80, 20, 'pieza'),
(2, 'Oreja de Hojaldre', 'Hojaldre con azúcar', 22.00, 45, 15, 'pieza'),
(2, 'Bolillo', 'Pan de caja tradicional', 8.00, 120, 30, 'pieza'),
(3, 'Galleta de Mantequilla', 'Galleta clásica de mantequilla', 12.00, 200, 50, 'pieza'),
(3, 'Galleta de Avena y Pasas', 'Galleta saludable', 15.00, 90, 25, 'pieza'),
(4, 'Cupcake de Red Velvet', 'Cupcake individual con frosting', 35.00, 40, 10, 'pieza'),
(4, 'Brownie de Chocolate', 'Brownie denso con nuez', 28.00, 55, 12, 'pieza'),
(5, 'Café Americano', 'Café de grano recién molido', 35.00, 999, 0, 'taza'),
(5, 'Chocolate Caliente', 'Chocolate artesanal', 40.00, 999, 0, 'taza');

-- Clientes
INSERT INTO clientes (nombre, telefono, email, direccion) VALUES
('María González', '5512345678', 'maria.gonzalez@email.com', 'Av. Reforma 123, CDMX'),
('Carlos Ramírez', '5587654321', 'carlos.r@email.com', 'Calle Juárez 45, Guadalajara'),
('Ana López', '5511223344', 'ana.lopez@email.com', 'Col. Centro, Monterrey'),
('Pedro Martínez', '5599887766', NULL, 'Calle Hidalgo 78'),
('Cliente Mostrador', NULL, NULL, 'Venta de mostrador');

-- Empleados (contraseña de demostración: "password", hasheada con password_hash de PHP)
INSERT INTO empleados (nombre, usuario, password_hash, rol) VALUES
('Administrador Sistema', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Laura Vendedora', 'laura', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendedor'),
('Roberto Auditor', 'auditor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'auditor');

-- Nota: el hash anterior es el de "password" (común en demos). 
-- En utilities/01_generate_password.php puedes generar el tuyo.
-- Para pruebas rápidas usa: admin / password

-- Ingredientes
INSERT INTO ingredientes (nombre, unidad, stock, stock_minimo, costo_unitario) VALUES
('Harina de trigo', 'kg', 50.000, 10.000, 18.5000),
('Azúcar refinada', 'kg', 30.000, 8.000, 22.0000),
('Mantequilla', 'kg', 15.000, 4.000, 95.0000),
('Huevos', 'pieza', 200.000, 50.000, 3.5000),
('Chocolate cobertura', 'kg', 8.000, 2.000, 180.0000),
('Leche entera', 'l', 40.000, 10.000, 18.0000),
('Crema para batir', 'l', 12.000, 3.000, 65.0000),
('Fresas frescas', 'kg', 5.000, 1.500, 85.0000),
('Polvo para hornear', 'kg', 3.000, 0.500, 45.0000),
('Vainilla', 'ml', 500.000, 100.000, 0.1500);

-- Recetas (ejemplo para algunos productos)
INSERT INTO recetas (id_producto, id_ingrediente, cantidad) VALUES
-- Pastel de Chocolate 3 leches (id 1)
(1, 1, 0.800),  -- harina
(1, 2, 0.400),  -- azúcar
(1, 3, 0.250),  -- mantequilla
(1, 4, 6.000),  -- huevos
(1, 5, 0.300),  -- chocolate
(1, 6, 0.500),  -- leche
(1, 7, 0.400),  -- crema
-- Pastel de Vainilla con Fresas (id 2)
(2, 1, 0.700),
(2, 2, 0.350),
(2, 3, 0.200),
(2, 4, 5.000),
(2, 6, 0.400),
(2, 7, 0.350),
(2, 8, 0.400),
(2, 10, 10.000),
-- Concha de Vainilla (id 4) - cantidad aproximada por pieza
(4, 1, 0.050),
(4, 2, 0.020),
(4, 3, 0.015),
(4, 4, 0.500);

-- Ventas de ejemplo
INSERT INTO ventas (id_cliente, id_empleado, fecha, total, estado) VALUES
(1, 2, '2025-11-28 10:15:00', 485.00, 'completada'),
(2, 2, '2025-11-29 16:40:00', 140.00, 'completada'),
(5, 2, '2025-11-30 09:20:00',  90.00, 'completada'),
(3, 2, '2025-12-01 14:05:00', 420.00, 'completada'),
(1, 2, '2025-12-02 11:30:00',  63.00, 'completada');

INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 1, 450.00, 450.00),
(1, 11, 1, 35.00, 35.00),
(2, 9, 2, 35.00, 70.00),
(2, 10, 1, 28.00, 28.00),
(2, 7, 2, 12.00, 24.00),  -- ajustado mentalmente, total real se recalcula en app
(3, 4, 5, 18.00, 90.00),
(4, 2, 1, 420.00, 420.00),
(5, 4, 2, 18.00, 36.00),
(5, 7, 1, 12.00, 12.00),
(5, 6, 1, 8.00, 8.00),
(5, 11, 1, 35.00, 35.00);

-- Nota: los totales de las ventas de ejemplo son aproximados.
-- En la aplicación real el total se calcula desde los detalles.
