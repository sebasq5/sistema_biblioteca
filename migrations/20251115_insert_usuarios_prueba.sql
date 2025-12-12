-- Insertar usuarios de prueba para el sistema SRB
-- Contraseña para todos: 123456789
-- Hash generado con password_hash('123456789', PASSWORD_DEFAULT)

-- Primero, asegurarse de que existen los roles
INSERT INTO roles (id, nombre, descripcion) VALUES 
(1, 'ADMIN', 'Administrador del sistema'),
(2, 'ESTUDIANTE', 'Estudiante que puede reservar cubículos')
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Insertar usuarios de prueba
-- Nota: El hash corresponde a la contraseña '123456789'
INSERT INTO usuarios (nombre, apellido, email, password_hash, role_id, estado, created_at) VALUES
-- Administrador
('Admin', 'Sistema', 'admin@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'ACTIVO', NOW()),

-- Estudiantes
('Fabricio', 'San Martín', 'fssanmartin@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Nathaly', 'Chango', 'npchango@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Pablo', 'Ortizo', 'paortizo@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Jonathan', 'Acurio', 'jonath.j.acurio.n@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Fabricio', 'Barriga', 'fabarrigar@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Jorge', 'Bermeo', 'jebermeo@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Andrés', 'Falconí', 'asfalconi@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Diana', 'Izaguirre', 'deizaf@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Javier', 'Jacome', 'jjacomeo@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Erick', 'Jiménez', 'enjimenez@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Juan Manuel', 'López', 'jmlopeze@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Diego', 'Neto', 'dsneto@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('José David', 'Ojeda', 'jdojeda@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Carlos', 'Ortega', 'caortegaca@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Carlos', 'Parreño', 'caparrenom@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('Diego', 'Quinatoa', 'drquinatoa@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW()),
('José', 'Vivero', 'jevivero@pucesa.edu.ec', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'ACTIVO', NOW())
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash),
    estado = VALUES(estado);

-- Verificar usuarios insertados
SELECT id, nombre, apellido, email, role_id, estado FROM usuarios;
