<?php
declare(strict_types=1);

/**
 * movimientos.php
 * Interfaz para registrar entradas/salidas de existencias y consultar el historial
 * filtrado con INNER JOIN a productos y usuarios.
 */

require_once 'verificar_sesion.php';
require_once 'conexion.php';

$productoPreseleccionado = filter_input(INPUT_GET, 'producto_id', FILTER_VALIDATE_INT) ?: 0;
$filtroProducto = filter_input(INPUT_GET, 'filtro_producto', FILTER_VALIDATE_INT) ?: 0;
$filtroTipo = isset($_GET['filtro_tipo']) && is_string($_GET['filtro_tipo']) ? trim($_GET['filtro_tipo']) : '';
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

if (!in_array($filtroTipo, ['', 'entrada', 'salida'], true)) {
    $filtroTipo = '';
}

$productosActivos = [];
$todosProductos = [];
$movimientos = [];

try {
    // Productos activos para registrar nuevos movimientos
    $sqlActivos = 'SELECT id_producto, codigo, nombre, stock_actual
                   FROM productos
                   WHERE estado = 1
                   ORDER BY nombre ASC';
    $productosActivos = $pdo->query($sqlActivos)->fetchAll();

    // Todos los productos (activos e inactivos) para filtrar historial histórico
    $sqlTodos = 'SELECT id_producto, codigo, nombre, estado
                 FROM productos
                 ORDER BY nombre ASC';
    $todosProductos = $pdo->query($sqlTodos)->fetchAll();

    // Consulta filtrable del historial de movimientos
    $condiciones = [];
    $parametros = [];

    if ($filtroProducto > 0) {
        $condiciones[] = 'm.id_producto = :id_producto';
        $parametros[':id_producto'] = $filtroProducto;
    }

    if ($filtroTipo !== '') {
        $condiciones[] = 'm.tipo = :tipo';
        $parametros[':tipo'] = $filtroTipo;
    }

    if ($busqueda !== '') {
        $condiciones[] = '(p.codigo LIKE :q_codigo OR p.nombre LIKE :q_nombre OR m.observacion LIKE :q_obs)';
        $like = '%' . $busqueda . '%';
        $parametros[':q_codigo'] = $like;
        $parametros[':q_nombre'] = $like;
        $parametros[':q_obs'] = $like;
    }

    $whereSql = $condiciones !== [] ? 'WHERE ' . implode(' AND ', $condiciones) : '';

    $sqlMovimientos = "SELECT
                            m.id_movimiento,
                            m.fecha_hora,
                            m.tipo,
                            m.cantidad,
                            m.observacion,
                            p.codigo AS producto_codigo,
                            p.nombre AS producto_nombre,
                            p.estado AS producto_estado,
                            u.nombre AS usuario_nombre
                       FROM movimientos m
                       INNER JOIN productos p ON p.id_producto = m.id_producto
                       INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
                       {$whereSql}
                       ORDER BY m.fecha_hora DESC, m.id_movimiento DESC";

    $stmtMov = $pdo->prepare($sqlMovimientos);
    $stmtMov->execute($parametros);
    $movimientos = $stmtMov->fetchAll();
} catch (PDOException $error) {
    error_log('Error PDO en movimientos.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible cargar la información de movimientos.');
}

$tituloPagina = 'Movimientos de Inventario | TecnoStock';
$paginaActiva = 'movimientos';
require_once 'includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Control de Movimientos de Inventario</h1>
    <p class="text-secondary mb-0">Registre entradas y salidas de bodega con actualización atómica de stock y trazabilidad por usuario.</p>
</div>

<div class="row g-4">
    <!-- Columna izquierda: Formulario de registro -->
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-plus-square me-1 text-primary" aria-hidden="true"></i>Registrar Movimiento
                </h2>
            </div>
            <div class="card-body">
                <?php if ($productosActivos === []): ?>
                    <div class="alert alert-warning mb-0">
                        No hay productos activos disponibles para registrar movimientos.
                    </div>
                <?php else: ?>
                    <form id="formMovimiento" action="registrar_movimiento.php" method="post" novalidate>
                        <div class="mb-3">
                            <label for="id_producto" class="form-label fw-semibold">Producto activo <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_producto" name="id_producto" required>
                                <option value="">Seleccione producto...</option>
                                <?php foreach ($productosActivos as $prod): ?>
                                    <option
                                        value="<?= (int) $prod['id_producto'] ?>"
                                        data-stock="<?= (int) $prod['stock_actual'] ?>"
                                        <?= $productoPreseleccionado === (int) $prod['id_producto'] ? 'selected' : '' ?>
                                    >
                                        [<?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?>] <?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2">
                                <span id="infoStockDisponible" class="badge bg-secondary-subtle text-secondary-emphasis">
                                    Seleccione un producto para ver su stock actual
                                </span>
                            </div>
                            <div class="invalid-feedback">Seleccione un producto activo.</div>
                        </div>

                        <div class="mb-3">
                            <label for="tipo" class="form-label fw-semibold">Tipo de operación <span class="text-danger">*</span></label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="entrada">Entrada (+ Aumentar stock)</option>
                                <option value="salida">Salida (- Descontar stock)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="cantidad" class="form-label fw-semibold">Cantidad <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="cantidad"
                                name="cantidad"
                                min="1"
                                step="1"
                                placeholder="Ej: 5"
                                required
                            >
                            <div id="feedbackCantidad" class="invalid-feedback">
                                Ingrese una cantidad válida mayor a 0.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="observacion" class="form-label fw-semibold">Observación / Motivo</label>
                            <textarea
                                class="form-control"
                                id="observacion"
                                name="observacion"
                                rows="2"
                                maxlength="255"
                                placeholder="Ej: Compra factura #450 o despacho cliente..."
                            ></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Confirmar Movimiento
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Columna derecha: Historial filtrable -->
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form action="movimientos.php" method="get" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="q" class="form-label small fw-semibold mb-1">Buscar</label>
                        <input
                            type="text"
                            class="form-control form-control-sm"
                            id="q"
                            name="q"
                            value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Código, nombre u observación..."
                        >
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <label for="filtro_producto" class="form-label small fw-semibold mb-1">Producto</label>
                        <select class="form-select form-select-sm" id="filtro_producto" name="filtro_producto">
                            <option value="0">Todos los productos</option>
                            <?php foreach ($todosProductos as $prod): ?>
                                <option value="<?= (int) $prod['id_producto'] ?>" <?= $filtroProducto === (int) $prod['id_producto'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prod['codigo'] . ' - ' . $prod['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-2">
                        <label for="filtro_tipo" class="form-label small fw-semibold mb-1">Tipo</label>
                        <select class="form-select form-select-sm" id="filtro_tipo" name="filtro_tipo">
                            <option value="" <?= $filtroTipo === '' ? 'selected' : '' ?>>Todos</option>
                            <option value="entrada" <?= $filtroTipo === 'entrada' ? 'selected' : '' ?>>Entradas</option>
                            <option value="salida" <?= $filtroTipo === 'salida' ? 'selected' : '' ?>>Salidas</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-dark btn-sm w-100">Filtrar</button>
                        <a href="movimientos.php" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Historial de Movimientos</h2>
                <span class="badge bg-secondary"><?= count($movimientos) ?> registros</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha / Hora</th>
                            <th>Producto</th>
                            <th class="text-center">Tipo</th>
                            <th class="text-center">Cantidad</th>
                            <th>Observación</th>
                            <th>Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($movimientos === []): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-secondary">
                                    No se encontraron movimientos registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimientos as $mov): ?>
                                <?php $esEntrada = $mov['tipo'] === 'entrada'; ?>
                                <tr>
                                    <td class="small text-nowrap">
                                        <?= htmlspecialchars(date('d/m/Y H:i', strtotime($mov['fecha_hora'])), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <span class="codigo-producto small">
                                            <?= htmlspecialchars($mov['producto_codigo'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div class="small fw-semibold">
                                            <?= htmlspecialchars($mov['producto_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($esEntrada): ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-arrow-down-left me-1" aria-hidden="true"></i>Entrada
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-arrow-up-right me-1" aria-hidden="true"></i>Salida
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold <?= $esEntrada ? 'text-success' : 'text-danger' ?>">
                                        <?= $esEntrada ? '+' : '-' ?><?= (int) $mov['cantidad'] ?>
                                    </td>
                                    <td class="small text-secondary">
                                        <?= $mov['observacion'] !== null && $mov['observacion'] !== ''
                                            ? htmlspecialchars($mov['observacion'], ENT_QUOTES, 'UTF-8')
                                            : '<em>Sin observación</em>' ?>
                                    </td>
                                    <td class="small">
                                        <i class="bi bi-person me-1 text-secondary" aria-hidden="true"></i>
                                        <?= htmlspecialchars($mov['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>