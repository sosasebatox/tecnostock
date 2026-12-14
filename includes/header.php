<?php
declare(strict_types=1);

/**
 * includes/header.php
 * Encabezado HTML5 semántico, barra de navegación responsiva y renderizado de mensajes flash.
 */

$tituloPagina = $tituloPagina ?? 'TecnoStock | Control de Inventario';
$paginaActiva = $paginaActiva ?? 'productos';
$nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$flash = function_exists('obtener_flash') ? obtener_flash() : null;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/estilos.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm" aria-label="Navegación principal">
            <div class="container">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
                    <span class="bg-primary text-white rounded-2 px-2 py-1 d-inline-flex align-items-center">
                        <i class="bi bi-cpu-fill" aria-hidden="true"></i>
                    </span>
                    <span>TecnoStock</span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Alternar navegación">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= $paginaActiva === 'productos' ? 'active fw-semibold' : '' ?>" href="listar_productos.php">
                                <i class="bi bi-box-seam me-1" aria-hidden="true"></i>Inventario
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $paginaActiva === 'crear' ? 'active fw-semibold' : '' ?>" href="crear_producto.php">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Nuevo Producto
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $paginaActiva === 'movimientos' ? 'active fw-semibold' : '' ?>" href="movimientos.php">
                                <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Movimientos
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-3">
                        <span class="text-light small">
                            <i class="bi bi-person-circle me-1 text-info" aria-hidden="true"></i>
                            <?= htmlspecialchars((string) $nombreUsuario, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <form action="logout.php" method="post" class="m-0">
                            <button type="submit" class="btn btn-outline-light btn-sm">
                                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Salir
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="container py-4 flex-grow-1">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>