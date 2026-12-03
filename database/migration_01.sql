USE ofigo;

ALTER TABLE usuarios
  ADD COLUMN telefono_verificado TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN verificacion_identidad ENUM('no_iniciada','pendiente','aprobada','rechazada') NOT NULL DEFAULT 'no_iniciada';

CREATE TABLE IF NOT EXISTS verificaciones_identidad (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  tipo ENUM('ine_cliente','ine_trabajador','foto_trabajador') NOT NULL,
  ruta_privada VARCHAR(500) NOT NULL,
  estado ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  observaciones TEXT NULL,
  revisado_por INT NULL,
  fecha_envio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_revision TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_verif_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_verif_revisor FOREIGN KEY (revisado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_verif_usuario_estado (usuario_id, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reportes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reportante_id INT NOT NULL,
  reportado_id INT NOT NULL,
  solicitud_id INT NULL,
  motivo VARCHAR(120) NOT NULL,
  descripcion TEXT NOT NULL,
  estado ENUM('pendiente','en_revision','resuelto','descartado') NOT NULL DEFAULT 'pendiente',
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reportes_reportante FOREIGN KEY (reportante_id) REFERENCES usuarios(id),
  CONSTRAINT fk_reportes_reportado FOREIGN KEY (reportado_id) REFERENCES usuarios(id),
  CONSTRAINT fk_reportes_solicitud FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE SET NULL,
  INDEX idx_reportes_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE publicaciones
  ADD COLUMN telefono_contacto VARCHAR(20) NULL;

