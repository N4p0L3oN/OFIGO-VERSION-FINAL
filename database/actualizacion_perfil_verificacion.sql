USE ofigo;

CREATE TABLE IF NOT EXISTS verificaciones_identidad (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    foto_rostro VARCHAR(255) NOT NULL,
    ine_frente VARCHAR(255) NOT NULL,
    ine_reverso VARCHAR(255) NOT NULL,
    estado ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    motivo_rechazo VARCHAR(500) NULL,
    revisado_por INT NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_revision DATETIME NULL,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_verificacion_usuario (usuario_id),
    INDEX idx_verificacion_estado (estado),
    CONSTRAINT fk_verificacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_verificacion_admin FOREIGN KEY (revisado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La foto de perfil ya existe como usuarios.foto_perfil en el esquema base.
