CREATE TABLE IF NOT EXISTS horario_local (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    hora_por_abrir TIME NOT NULL,
    hora_apertura TIME NOT NULL,
    hora_por_cerrar TIME NOT NULL,
    hora_cierre TIME NOT NULL,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

INSERT INTO horario_local (
    id,
    hora_por_abrir,
    hora_apertura,
    hora_por_cerrar,
    hora_cierre
)
VALUES (1, '08:50', '09:00', '19:46', '20:00')
ON DUPLICATE KEY UPDATE id = VALUES(id);
