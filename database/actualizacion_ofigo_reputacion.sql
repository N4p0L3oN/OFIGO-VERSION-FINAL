USE ofigo;

-- Conserva las tablas y registros existentes. Crea la tabla puente solo si falta.
CREATE TABLE IF NOT EXISTS trabajador_categorias (
  trabajador_id INT NOT NULL,
  categoria_id INT NOT NULL,
  PRIMARY KEY (trabajador_id, categoria_id),
  CONSTRAINT fk_ofigo_tc_perfil FOREIGN KEY (trabajador_id)
    REFERENCES perfiles_trabajadores(id) ON DELETE CASCADE,
  CONSTRAINT fk_ofigo_tc_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La tabla resenas de la instalación ya contiene:
-- solicitud_id (UNIQUE), autor_id, trabajador_id, puntuacion, comentario, fecha_resena.
-- No se recrea ni se alteran sus datos.
