USE ofigo;

-- No modificar verificaciones_identidad: tu instalación ya usa tipo + ruta_privada.
-- Esta tabla guarda el motivo obligatorio cuando un trabajador cancela un trabajo aceptado.
CREATE TABLE IF NOT EXISTS cancelaciones_trabajo (
 id INT AUTO_INCREMENT PRIMARY KEY,
 solicitud_id INT NOT NULL,
 trabajador_id INT NOT NULL,
 motivo TEXT NOT NULL,
 fecha_cancelacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_panel_cancelacion_solicitud(solicitud_id),
 CONSTRAINT fk_panel_cancelacion_solicitud FOREIGN KEY(solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
 CONSTRAINT fk_panel_cancelacion_trabajador FOREIGN KEY(trabajador_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
