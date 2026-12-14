-- ============================================================================
-- SISTEMA DE INVENTARIO TECNOSTOCK (CASO 1)
-- Archivo: base_datos.sql
-- Motor: MySQL / MariaDB (XAMPP)
-- Codificación: utf8mb4 / utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS tecnostock
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tecnostock;

-- Eliminar tablas en orden inverso de dependencia para permitir reimportación limpia
DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

-- ============================================================================
-- 1. TABLA: usuarios
-- Almacena los encargados de inventario autorizados para operar el sistema.
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL,
    clave VARCHAR(255) NOT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_usuarios_correo UNIQUE (correo),
    CONSTRAINT chk_usuarios_estado CHECK (estado IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. TABLA: categorias
-- Clasificación lógica del catálogo de productos tecnológicos.
-- ============================================================================
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    descripcion VARCHAR(255) NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT chk_categorias_estado CHECK (estado IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. TABLA: productos
-- Catálogo principal de artículos con control de stock mínimo y estado lógico.
-- ============================================================================
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL,
    precio DECIMAL(10, 2) NOT NULL,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 0,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_categoria INT NOT NULL,
    CONSTRAINT uq_productos_codigo UNIQUE (codigo),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_productos_precio CHECK (precio >= 0),
    CONSTRAINT chk_productos_stock_actual CHECK (stock_actual >= 0),
    CONSTRAINT chk_productos_stock_minimo CHECK (stock_minimo >= 0),
    CONSTRAINT chk_productos_estado CHECK (estado IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TABLA: movimientos
-- Historial auditable de entradas y salidas vinculadas a producto y usuario.
-- ============================================================================
CREATE TABLE movimientos (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo ENUM('entrada', 'salida') NOT NULL,
    cantidad INT NOT NULL,
    observacion VARCHAR(255) NULL,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_movimientos_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS SEMILLA (SEED DATA)
-- ============================================================================

-- Usuarios de prueba (Hashes reales generados con password_hash(..., PASSWORD_BCRYPT)):
-- 1) Correo: admin@tecnostock.cl   | Contraseña: password
-- 2) Correo: bodega@tecnostock.cl  | Contraseña: secret
INSERT INTO usuarios (id_usuario, nombre, correo, clave, estado) VALUES
(1, 'Administrador TecnoStock', 'admin@tecnostock.cl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
(2, 'Camila Rojas (Encargada Bodega)', 'bodega@tecnostock.cl', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 1);

-- 4 Categorías base
INSERT INTO categorias (id_categoria, nombre, descripcion, estado) VALUES
(1, 'Accesorios', 'Cables, adaptadores, soportes, cargadores y complementos.', 1),
(2, 'Almacenamiento', 'Unidades SSD, discos duros externos, pendrives y memorias.', 1),
(3, 'Conectividad', 'Routers, switches, repetidores Wi-Fi, hubs y tarjetas de red.', 1),
(4, 'Periféricos', 'Teclados, mouses, audífonos, cámaras web y micrófonos.', 1);

-- 6 Productos tecnológicos de ejemplo:
-- * TEC-002 y TEC-003 tienen stock_actual < stock_minimo (activan alerta de stock bajo)
-- * TEC-006 tiene estado = 0 (producto desactivado lógicamente)
INSERT INTO productos (id_producto, codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
(1, 'TEC-001', 'Mouse Inalámbrico Logitech M185', 'Mouse óptico inalámbrico 2.4 GHz con receptor nano USB.', 12990.00, 15, 5, 1, 4),
(2, 'TEC-002', 'SSD Kingston NV2 500GB M.2 NVMe', 'Unidad de estado sólido PCIe 4.0 NVMe lectura hasta 3500 MB/s.', 38990.00, 3, 8, 1, 2),
(3, 'TEC-003', 'Router TP-Link Archer C6 AC1200', 'Router Gigabit Dual Band con 4 antenas externas y MU-MIMO.', 34990.00, 2, 5, 1, 3),
(4, 'TEC-004', 'Cable HDMI 2.1 Ultra Alta Velocidad 2m', 'Cable mallado certificado 8K@60Hz / 4K@120Hz con conectores dorados.', 7990.00, 24, 10, 1, 1),
(5, 'TEC-005', 'Teclado Mecánico Redragon Kumara K552', 'Teclado compacto TKL switches Outemu Blue retroiluminado RGB.', 42990.00, 9, 4, 1, 4),
(6, 'TEC-006', 'Pendrive USB 2.0 16GB Modelo Legacy', 'Memoria flash USB 2.0 descontinuada por renovación de catálogo.', 4990.00, 0, 5, 0, 2);

-- 4 Movimientos iniciales coherentes con el stock actual de los productos:
-- * TEC-001: +20 (entrada) - 5 (salida) = 15 unidades actuales
-- * TEC-002: +10 (entrada) - 7 (salida) = 3 unidades actuales
INSERT INTO movimientos (id_movimiento, fecha_hora, tipo, cantidad, observacion, id_producto, id_usuario) VALUES
(1, '2026-12-01 09:30:00', 'entrada', 20, 'Recepción inicial de proveedor mayorista', 1, 1),
(2, '2026-12-03 15:15:00', 'salida', 5, 'Despacho pedido corporativo #104', 1, 2),
(3, '2026-12-05 11:00:00', 'entrada', 10, 'Compra lote mensual almacenamiento SSD', 2, 1),
(4, '2026-12-08 17:40:00', 'salida', 7, 'Salida por armado de estaciones de trabajo', 2, 2);
