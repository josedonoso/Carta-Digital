<?php

require_once "../includes/auth.php";
require_once "../includes/helpers.php";

$adminNombre = $_SESSION["admin_nombre"] ?? "Administrador";

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <title>Panel Administrador</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" href="/favicon.ico?v=1" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="../favicon-48.png?v=1">
    <link rel="icon" type="image/png" sizes="96x96" href="../favicon-96.png?v=1">
    <link rel="icon" type="image/png" sizes="512x512" href="../favicon-512.png?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="../assets/css/dashboard.css?v=2" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">

            <span class="navbar-brand" role="img" aria-label="Logo de El Arriero"></span>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>

        </div>
    </nav>

    <div class="container py-4">

        <h2>
            Hola, <?= limpiarTexto($adminNombre) ?>
        </h2>

        <p class="text-muted">
            Panel de administración de la carta.
        </p>

        <div class="row g-3 mt-3">

            <div class="col-md-6 col-lg-4">
                <a href="categorias.php" class="text-decoration-none text-dark">
                    <div class="card shadow-sm h-100 dashboard-card">
                        <div class="card-body">

                            <h4>
                                Categorías
                            </h4>

                            <p class="text-muted mb-0">
                                Administrar las secciones principales de la carta.
                            </p>

                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="subcategorias.php" class="text-decoration-none text-dark">
                    <div class="card shadow-sm h-100 dashboard-card">
                        <div class="card-body">

                            <h4>
                                Subcategorías
                            </h4>

                            <p class="text-muted mb-0">
                                Organizar productos dentro de categorías y niveles.
                            </p>

                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="productos.php" class="text-decoration-none text-dark">
                    <div class="card shadow-sm h-100 dashboard-card">
                        <div class="card-body">

                            <h4>
                                Productos
                            </h4>

                            <p class="text-muted mb-0">
                                Agregar platos, cafés, precios y disponibilidad.
                            </p>

                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="ajustes.php" class="text-decoration-none text-dark">
                    <div class="card shadow-sm h-100 dashboard-card">
                        <div class="card-body">

                            <h4>
                                Ajustes
                            </h4>

                            <p class="text-muted mb-0">
                                Activar o desactivar características y alérgenos.
                            </p>

                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="horarios.php" class="text-decoration-none text-dark">
                    <div class="card shadow-sm h-100 dashboard-card">
                        <div class="card-body">

                            <h4>
                                Horario del local
                            </h4>

                            <p class="text-muted mb-0">
                                Definir apertura, cierre y los avisos de la portada.
                            </p>

                        </div>
                    </div>
                </a>
            </div>

        </div>

        <div class="mt-4">

            <a href="<?= htmlspecialchars(PUBLIC_URL !== "" ? PUBLIC_URL . "/carta" : BASE_URL . "/carta.php", ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer" class="btn btn-warning">
                Ver carta pública
            </a>

            <a href="cambiar_password.php" class="btn btn-outline-secondary ms-2">
                Cambiar contraseña
            </a>

            <a href="codigo_qr.php" class="btn btn-outline-secondary ms-2">
                Código QR
            </a>

            <a href="generar_pdf.php" class="btn btn-outline-secondary ms-2">
                Generar PDF
            </a>

        </div>

    </div>

</body>

</html>
