<?php

const HORARIO_LOCAL_PREDETERMINADO = [
    "hora_por_abrir" => "08:50",
    "hora_apertura" => "09:00",
    "hora_por_cerrar" => "19:46",
    "hora_cierre" => "20:00"
];

function asegurarTablaHorarioLocal(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS horario_local (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            hora_por_abrir TIME NOT NULL,
            hora_apertura TIME NOT NULL,
            hora_por_cerrar TIME NOT NULL,
            hora_cierre TIME NOT NULL,
            actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci
    ");
}

function normalizarHoraLocal(?string $hora): string
{
    $hora = trim((string) $hora);

    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $hora)) {
        throw new InvalidArgumentException("Todas las horas deben tener un formato válido.");
    }

    return substr($hora, 0, 5);
}

function minutosHoraLocal(string $hora): int
{
    [$horas, $minutos] = array_map("intval", explode(":", normalizarHoraLocal($hora)));

    return ($horas * 60) + $minutos;
}

function validarHorarioLocal(array $horario): array
{
    $normalizado = [
        "hora_por_abrir" => normalizarHoraLocal($horario["hora_por_abrir"] ?? null),
        "hora_apertura" => normalizarHoraLocal($horario["hora_apertura"] ?? null),
        "hora_por_cerrar" => normalizarHoraLocal($horario["hora_por_cerrar"] ?? null),
        "hora_cierre" => normalizarHoraLocal($horario["hora_cierre"] ?? null)
    ];

    $porAbrir = minutosHoraLocal($normalizado["hora_por_abrir"]);
    $apertura = minutosHoraLocal($normalizado["hora_apertura"]);
    $porCerrar = minutosHoraLocal($normalizado["hora_por_cerrar"]);
    $cierre = minutosHoraLocal($normalizado["hora_cierre"]);

    if (!($porAbrir < $apertura && $apertura < $porCerrar && $porCerrar < $cierre)) {
        throw new InvalidArgumentException(
            "Las horas deben mantener este orden: Por abrir, Apertura, Por cerrar y Cierre."
        );
    }

    return $normalizado;
}

function obtenerHorarioLocal(PDO $pdo): array
{
    try {
        $stmt = $pdo->query("
            SELECT
                TIME_FORMAT(hora_por_abrir, '%H:%i') AS hora_por_abrir,
                TIME_FORMAT(hora_apertura, '%H:%i') AS hora_apertura,
                TIME_FORMAT(hora_por_cerrar, '%H:%i') AS hora_por_cerrar,
                TIME_FORMAT(hora_cierre, '%H:%i') AS hora_cierre
            FROM horario_local
            WHERE id = 1
            LIMIT 1
        ");
        $horario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($horario)) {
            return validarHorarioLocal($horario);
        }
    } catch (PDOException | InvalidArgumentException $e) {
        // Si todavía no existe la tabla o sus datos no son válidos, la portada
        // conserva el horario predeterminado hasta el primer guardado.
        error_log("[Carta Digital] No se pudo leer el horario: " . $e->getMessage());
    }

    return HORARIO_LOCAL_PREDETERMINADO;
}

function guardarHorarioLocal(PDO $pdo, array $horario): array
{
    $normalizado = validarHorarioLocal($horario);
    asegurarTablaHorarioLocal($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO horario_local (
            id,
            hora_por_abrir,
            hora_apertura,
            hora_por_cerrar,
            hora_cierre
        )
        VALUES (1, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            hora_por_abrir = VALUES(hora_por_abrir),
            hora_apertura = VALUES(hora_apertura),
            hora_por_cerrar = VALUES(hora_por_cerrar),
            hora_cierre = VALUES(hora_cierre)
    ");

    $stmt->execute([
        $normalizado["hora_por_abrir"],
        $normalizado["hora_apertura"],
        $normalizado["hora_por_cerrar"],
        $normalizado["hora_cierre"]
    ]);

    return $normalizado;
}

function calcularEstadoHorarioLocal(string $horaActual, array $horario): array
{
    $horario = validarHorarioLocal($horario);
    $actual = minutosHoraLocal($horaActual);
    $porAbrir = minutosHoraLocal($horario["hora_por_abrir"]);
    $apertura = minutosHoraLocal($horario["hora_apertura"]);
    $porCerrar = minutosHoraLocal($horario["hora_por_cerrar"]);
    $cierre = minutosHoraLocal($horario["hora_cierre"]);

    if ($actual >= $porAbrir && $actual < $apertura) {
        return ["clave" => "por-abrir", "texto" => "Por abrir"];
    }

    if ($actual >= $apertura && $actual < $porCerrar) {
        return ["clave" => "abierto", "texto" => "Abierto"];
    }

    if ($actual >= $porCerrar && $actual < $cierre) {
        return ["clave" => "por-cerrar", "texto" => "Por cerrar"];
    }

    return ["clave" => "cerrado", "texto" => "Cerrado"];
}

function horaAnteriorHorarioLocal(string $hora): string
{
    $minutos = (minutosHoraLocal($hora) - 1 + 1440) % 1440;

    return sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);
}
