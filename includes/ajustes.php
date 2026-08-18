<?php

const AJUSTES_CARTA_PREDETERMINADOS = [
    "caracteristicas_habilitadas" => true,
    "alergenos_habilitados" => true
];

const ETIQUETAS_CARACTERISTICAS = [
    "vegetariano", "vegano", "sin-gluten", "picante"
];

const ETIQUETAS_ALERGENOS = [
    "alergeno-gluten", "alergeno-leche", "alergeno-huevo", "alergeno-soya",
    "alergeno-mani", "alergeno-frutos-secos", "alergeno-pescado",
    "alergeno-mariscos", "alergeno-sulfitos"
];

function asegurarTablaAjustes(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ajustes_carta (
            clave VARCHAR(100) NOT NULL PRIMARY KEY,
            habilitado TINYINT(1) NOT NULL DEFAULT 1,
            actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci
    ");
}

function obtenerAjustesCarta(PDO $pdo): array
{
    $ajustes = AJUSTES_CARTA_PREDETERMINADOS;

    try {
        $claves = array_keys($ajustes);
        $marcadores = implode(",", array_fill(0, count($claves), "?"));
        $stmt = $pdo->prepare("
            SELECT clave, habilitado
            FROM ajustes_carta
            WHERE clave IN ($marcadores)
        ");
        $stmt->execute($claves);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $ajustes[$fila["clave"]] = (int) $fila["habilitado"] === 1;
        }
    } catch (PDOException $e) {
        // Mientras no se haya ejecutado la migración, la carta conserva
        // el comportamiento histórico: ambas funciones permanecen activas.
        error_log("[Carta Digital] No se pudieron leer los ajustes: " . $e->getMessage());
    }

    return $ajustes;
}

function guardarAjustesCarta(PDO $pdo, array $ajustes): void
{
    asegurarTablaAjustes($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO ajustes_carta (clave, habilitado)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE habilitado = VALUES(habilitado)
    ");

    $pdo->beginTransaction();

    try {
        foreach (AJUSTES_CARTA_PREDETERMINADOS as $clave => $predeterminado) {
            $stmt->execute([$clave, !empty($ajustes[$clave]) ? 1 : 0]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

function procesarEtiquetasProducto(
    array $enviadas,
    array $existentes,
    bool $caracteristicasHabilitadas,
    bool $alergenosHabilitados
): array {
    $resultado = [];

    $resultado = array_merge(
        $resultado,
        array_values(array_intersect(
            ETIQUETAS_CARACTERISTICAS,
            $caracteristicasHabilitadas ? $enviadas : $existentes
        ))
    );

    $resultado = array_merge(
        $resultado,
        array_values(array_intersect(
            ETIQUETAS_ALERGENOS,
            $alergenosHabilitados ? $enviadas : $existentes
        ))
    );

    return array_values(array_unique($resultado));
}
