USE ofigo;

-- Si tu tabla notificaciones usa otros nombres de columnas, revisa su estructura antes de ejecutar.
-- Este archivo añade una tabla de auditoría para guardar siempre el motivo de cada cancelación.
CREATE TABLE IF NOT EXISTS cancelaciones_trabajo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT NOT NULL,
    trabajador_id INT NOT NULL,
    motivo TEXT NOT NULL,
    fecha_cancelacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cancelacion_solicitud (solicitud_id),
    CONSTRAINT fk_cancelacion_solicitud FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
    CONSTRAINT fk_cancelacion_trabajador FOREIGN KEY (trabajador_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
