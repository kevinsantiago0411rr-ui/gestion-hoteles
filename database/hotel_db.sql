CREATE DATABASE IF NOT EXISTS hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_db;

CREATE TABLE IF NOT EXISTS Habitaciones (
    habitacion_id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) NOT NULL UNIQUE,
    tipo VARCHAR(50) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL CHECK (precio >= 0),
    disponible TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_habitaciones_disponible (disponible)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Huespedes (
    huesped_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    apellido VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    telefono VARCHAR(25) NOT NULL,
    INDEX idx_huespedes_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Reservas (
    reserva_id INT AUTO_INCREMENT PRIMARY KEY,
    habitacion_id INT NOT NULL,
    huesped_id INT NOT NULL,
    fecha_entrada DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    estado ENUM('confirmada', 'finalizada', 'cancelada') NOT NULL DEFAULT 'confirmada',
    total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reservas_habitacion FOREIGN KEY (habitacion_id) REFERENCES Habitaciones(habitacion_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservas_huesped FOREIGN KEY (huesped_id) REFERENCES Huespedes(huesped_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_fechas_reserva CHECK (fecha_salida > fecha_entrada),
    INDEX idx_reservas_rango (habitacion_id, fecha_entrada, fecha_salida, estado)
) ENGINE=InnoDB;

INSERT INTO Habitaciones (numero, tipo, precio, disponible) VALUES
('101', 'Simple', 45.00, 1),
('102', 'Doble', 70.00, 1),
('201', 'Suite', 120.00, 1)
ON DUPLICATE KEY UPDATE numero = numero;
