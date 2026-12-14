<?php
declare(strict_types=1);

/**
 * login.php
 * Formulario de autenticación de usuarios para TecnoStock.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Si el usuario ya inició sesión, redirigir directamente al inventario
if (isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']) && $_SESSION['usuario_id'] > 0) {
    header('Location: index.php');
    exit;
}

$flash = null;
if (isset($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$correoPrevio = '';
if (isset($_SESSION['login_correo_previo']) && is_string($_SESSION['login_correo_previo'])) {
    $correoPrevio = $_SESSION['login_correo_previo'];
    unset($_SESSION['login_correo_previo']);
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar Sesión | TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/estilos.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-3 mb-3">
                                <i class="bi bi-cpu-fill fs-2" aria-hidden="true"></i>
                            </div>
                            <h1 class="h4 fw-bold mb-1">TecnoStock</h1>
                            <p class="text-secondary small mb-0">Sistema de Control de Inventario y Existencias</p>
                        </div>

                        <?php if ($flash !== null): ?>
                            <div class="alert alert-<?= htmlspecialchars($flash['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
                                <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                            </div>
                        <?php endif; ?>

                        <form id="formLogin" action="procesar_login.php" method="post" novalidate>
                            <div class="mb-3">
                                <label for="correo" class="form-label fw-semibold">Correo electrónico</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white">
                                        <i class="bi bi-envelope text-secondary" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        type="email"
                                        class="form-control"
                                        id="correo"
                                        name="correo"
                                        value="<?= htmlspecialchars($correoPrevio, ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="admin@tecnostock.cl"
                                        maxlength="120"
                                        autocomplete="email"
                                        required
                                    >
                                    <div class="invalid-feedback">
                                        Ingrese un correo electrónico válido (ejemplo: admin@tecnostock.cl).
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="clave" class="form-label fw-semibold">Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white">
                                        <i class="bi bi-lock text-secondary" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        type="password"
                                        class="form-control"
                                        id="clave"
                                        name="clave"
                                        placeholder="Ingrese su contraseña"
                                        minlength="6"
                                        maxlength="100"
                                        autocomplete="current-password"
                                        required
                                    >
                                    <div class="invalid-feedback">
                                        Ingrese su contraseña (mínimo 6 caracteres).
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Ingresar al sistema
                                </button>
                            </div>
                        </form>

                        <hr class="my-4">
                        <div class="bg-body-tertiary rounded-2 p-3 small text-secondary">
                            <p class="fw-semibold text-dark mb-1">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Credenciales de demostración:
                            </p>
                            <ul class="mb-0 ps-3">
                                <li><strong>Admin:</strong> <code>admin@tecnostock.cl</code> / <code>password</code></li>
                                <li><strong>Bodega:</strong> <code>bodega@tecnostock.cl</code> / <code>secret</code></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <p class="text-center text-secondary small mt-3 mb-0">
                    &copy; <?= date('Y') ?> TecnoStock &middot; Gestión de Inventario
                </p>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/validaciones.js"></script>
</body>
</html>