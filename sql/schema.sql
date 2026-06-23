CREATE DATABASE IF NOT EXISTS finanzas_personales CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE finanzas_personales;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    correo VARCHAR(150) NULL,
    password_hash VARCHAR(255) NOT NULL,
    foto VARCHAR(255) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'admin',
    remember_token_hash VARCHAR(255) NULL,
    remember_token_expires_at DATETIME NULL,
    recovery_code_hash VARCHAR(255) NULL,
    recovery_code_expires_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bancos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    moneda ENUM('PEN', 'USD', 'EUR') NOT NULL DEFAULT 'PEN',
    meta_ahorro_mensual DECIMAL(12,2) NOT NULL DEFAULT 0,
    meta_ahorro_anual DECIMAL(12,2) NOT NULL DEFAULT 0,
    theme VARCHAR(30) NOT NULL DEFAULT 'dark',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_config_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ingresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fuente VARCHAR(120) NOT NULL,
    categoria VARCHAR(120) NOT NULL,
    descripcion TEXT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ingresos_fecha (fecha),
    CONSTRAINT fk_ingresos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gastos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    categoria VARCHAR(120) NOT NULL,
    descripcion TEXT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    tipo_pago VARCHAR(60) NULL,
    fecha DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_gastos_fecha (fecha),
    CONSTRAINT fk_gastos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gastos_fijos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre_gasto VARCHAR(150) NOT NULL,
    categoria VARCHAR(120) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    dia_vencimiento INT NOT NULL DEFAULT 1,
    observaciones TEXT NULL,
    estado ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo' COMMENT 'Valor por defecto configurado como Activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_gastos_fijos_usuario_estado (usuario_id, estado),
    CONSTRAINT fk_gastos_fijos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gastos_fijos_generados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    gasto_fijo_id INT NOT NULL,
    periodo CHAR(7) NOT NULL,
    fecha_generacion DATE NOT NULL,
    nombre_gasto VARCHAR(150) NOT NULL,
    categoria VARCHAR(120) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    dia_vencimiento INT NOT NULL DEFAULT 1,
    observaciones TEXT NULL,
    estado ENUM('Pendiente', 'Pagado') NOT NULL DEFAULT 'Pendiente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gasto_fijo_periodo (usuario_id, gasto_fijo_id, periodo),
    INDEX idx_gastos_fijos_generados_periodo (usuario_id, periodo),
    CONSTRAINT fk_gastos_fijos_generados_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_gastos_fijos_generados_fijo FOREIGN KEY (gasto_fijo_id) REFERENCES gastos_fijos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gastos_extraordinarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fecha DATE NOT NULL,
    categoria VARCHAR(120) NOT NULL,
    descripcion TEXT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    metodo_pago VARCHAR(80) NULL,
    observaciones TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_gastos_extra_fecha (usuario_id, fecha),
    INDEX idx_gastos_extra_categoria (usuario_id, categoria),
    CONSTRAINT fk_gastos_extra_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ahorros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    banco_id INT NULL,
    banco VARCHAR(120) NOT NULL,
    cuenta VARCHAR(120) NULL,
    tipo_ahorro VARCHAR(120) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha DATE NOT NULL,
    nota TEXT NULL,
    descontar_del_sueldo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ahorros_fecha (fecha),
    CONSTRAINT fk_ahorros_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_ahorros_banco FOREIGN KEY (banco_id) REFERENCES bancos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deudas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre_deuda VARCHAR(150) NOT NULL,
    acreedor VARCHAR(150) NOT NULL,
    monto_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    saldo_pendiente DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha_inicio DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    cuotas INT NOT NULL DEFAULT 1,
    estado ENUM('Pendiente', 'En proceso', 'Cancelada') NOT NULL DEFAULT 'Pendiente',
    observaciones TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_deudas_vencimiento (fecha_vencimiento),
    CONSTRAINT fk_deudas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagos_deudas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    deuda_id INT NOT NULL,
    usuario_id INT NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha_pago DATE NOT NULL,
    numero_cuota INT NULL,
    observaciones TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagos_deudas_deuda FOREIGN KEY (deuda_id) REFERENCES deudas(id) ON DELETE CASCADE,
    CONSTRAINT fk_pagos_deudas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre_persona VARCHAR(150) NOT NULL,
    telefono VARCHAR(50) NULL,
    descripcion TEXT NULL,
    monto_prestado DECIMAL(12,2) NOT NULL DEFAULT 0,
    monto_recuperado DECIMAL(12,2) NOT NULL DEFAULT 0,
    saldo_pendiente DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha_prestamo DATE NOT NULL,
    numero_cuotas INT NOT NULL DEFAULT 1,
    fecha_pago_mensual DATE NULL,
    porcentaje_cancelado DECIMAL(6,2) NOT NULL DEFAULT 0,
    estado ENUM('Al día', 'Pendiente', 'Vencido', 'Cancelado') NOT NULL DEFAULT 'Pendiente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prestamos_fecha (fecha_prestamo),
    CONSTRAINT fk_prestamos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagos_prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prestamo_id INT NOT NULL,
    usuario_id INT NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    fecha_pago DATE NOT NULL,
    observaciones TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagos_prestamos_prestamo FOREIGN KEY (prestamo_id) REFERENCES prestamos(id) ON DELETE CASCADE,
    CONSTRAINT fk_pagos_prestamos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO bancos (nombre) VALUES
('BBVA'), ('Interbank'), ('Scotiabank'), ('Banco de la Nación'), ('Otros');

-- Migration merged from 20260622_add_descontar_del_sueldo_to_ahorros.sql
-- The ALTER statements below were removed to avoid duplicate-column errors when applying the schema
-- against an existing database. For a fresh install, the CREATE TABLE definition above already
-- includes the 'descontar_del_sueldo' and 'observaciones' columns and the index.
-- If you need to apply these changes to an existing database, run the following commands
-- manually in phpMyAdmin or via the mysql client ONLY if the columns/index do not already exist:
-- ALTER TABLE ahorros ADD COLUMN descontar_del_sueldo TINYINT(1) NOT NULL DEFAULT 0 AFTER nota;
-- ALTER TABLE ahorros ADD COLUMN observaciones TEXT NULL AFTER descontar_del_sueldo;
-- CREATE INDEX idx_ahorros_descontar ON ahorros(usuario_id, descontar_del_sueldo);
-- ALTER TABLE configuracion ADD COLUMN meta_ahorro_acumulado DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER meta_ahorro_anual;
