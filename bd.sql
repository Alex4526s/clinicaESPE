CREATE DATABASE IF NOT EXISTS citas_medicas;
USE citas_medicas;

-- Tabla de especialidades
CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

-- Tabla de usuarios con roles
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'paciente', 'doctor') NOT NULL,
    especialidad_id INT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (especialidad_id) REFERENCES especialidades(id)
);

-- Tabla de citas
CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    doctor_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado ENUM('pendiente', 'atendida', 'cancelada') DEFAULT 'pendiente',
    motivo VARCHAR(255),
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Especialidades de ejemplo
INSERT INTO especialidades (nombre) VALUES
('Medicina General'),
('Pediatría'),
('Odontología');

-- Admin por defecto (mail: admin@citas.com, pass: admin123)
INSERT INTO usuarios (nombre, email, password, rol, especialidad_id)
VALUES (
    'Administrador General',
    'admin@citas.com',
    '$2y$10$h0UhIyxL8QDk9FQCVl.iiuQH5cz1ZlG50f94YCzhdF0gVvnLvsG3q',
    'admin',
    NULL
);

-- Doctor de ejemplo (mail: doctor@citas.com, pass: doctor123)
INSERT INTO usuarios (nombre, email, password, rol, especialidad_id)
VALUES (
    'Doctor Ejemplo',
    'doctor@citas.com',
    '$2y$10$9RQLbI2AuZ0UyMTxpvQw.eiE2AIl9kWOWIiwrZSYCgnG3e1sp4PHu', -- doctor123
    'doctor',
    1
);
