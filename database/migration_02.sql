USE ofigo;
ALTER TABLE publicaciones
  MODIFY estado ENUM('pendiente_verificacion','publicada','en_proceso','completada','cancelada')
  NOT NULL DEFAULT 'pendiente_verificacion';
