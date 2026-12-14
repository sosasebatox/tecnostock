<?php
declare(strict_types=1);

/**
 * listar_productos.php
 * Listado general de productos con INNER JOIN a categorías, tarjetas KPI,
 * alerta visual de stock bajo y filtros por texto, categoría y estado.
 */

require_once 'verificar_sesion.php';
require_once 'conexion.php';

// Captura y saneamiento de filtros vía GET
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$categoriaFiltro = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT) ?: 0;
$estadoFiltro = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';

if (!in_array($estadoFiltro, ['todos', '1', '0'], true)) {
    $estadoFiltro = 'todos';
}

$productos = [];
$categorias = [];
$resumen = [
    'total_activos'    => 0,
    'stock_bajo'       => 0,
    'total_inactivos'  => 0,
    'valor_inventario' => 0.0,
];

try {
    // 1. Indicadores globales del inventario (tarjetas resumen superiores)
    $sqlResumen = 'SELECT
                       COALESCE(SUM(CASE WHEN estado = 1 THEN 1 ELSE 0 END), 0) AS total_activos,
                       COALESCE(SUM(CASE WHEN estado = 1 AND stock_actual < stock_minimo THEN 1 ELSE 0 END), 0) AS stock_bajo,
                       COALESCE(SUM(CASE WHEN estado = 0 THEN 1 ELSE 0 END), 0) AS total_inactivos,
                       COALESCE(SUM(CASE WHEN estado = 1 THEN precio * stock_actual ELSE 0 END), 0) AS valor_inventario
                   FROM productos';
    $filaResumen = $pdo->query($sqlResumen)->fetch();
    if ($filaResumen) {
        $resumen['total_activos']    = (int) $filaResumen['total_activos'];
        $resumen['stock_bajo']       = (int) $filaResumen['stock_bajo'];
        $resumen['total_inactivos']  = (int) $filaResumen['total_inactivos'];
        $resumen['valor_inventario'] = (float) $filaResumen['valor_inventario'];
    }

    // 2. Categorías para el selector de filtro
    $sqlCategorias = 'SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC';
    $categorias = $pdo->query($sqlCategorias)->fetchAll();

    // 3. Consulta principal con INNER JOIN y filtros dinámicos preparados
    $condiciones = [];
    $parametros = [];

    if ($busqueda !== '') {
        $condiciones[] = '(p.codigo LIKE :q_codigo OR p.nombre LIKE :q_nombre)';
        $terminoLike = '%' . $busqueda . '%';
        $parametros[':q_codigo'] = $terminoLike;
        $parametros[':q_nombre'] = $terminoLike;
    }

    if ($categoriaFiltro > 0) {
        $condiciones[] = 'p.id_categoria = :id_categoria';
        $parametros[':id_categoria'] = $categoriaFiltro;
    }

    if ($estadoFiltro === '1' || $estadoFiltro === '0') {
        $condiciones[] = 'p.estado = :estado';
        $parametros[':estado'] = (int) $estadoFiltro;
    }

    $whereSql = $condiciones !== [] ? 'WHERE ' . implode(' AND ', $condiciones) : '';

    $sqlProductos = "SELECT
                        p.id_producto,
                        p.codigo,
                        p.nombre,
                        p.descripcion,
                        p.precio,
                        p.stock_actual,
                        p.stock_minimo,
                        p.estado,
                        p.fecha_registro,
                        c.nombre AS categoria
                     FROM productos p
                     INNER JOIN categorias c ON c.id_categoria = p.id_categoria
                     {$whereSql}
                     ORDER BY p.estado DESC, (p.stock_actual < p.stock_minimo) DESC, p.id_producto DESC";

    $sentencia = $pdo->prepare($sqlProductos);
    $sentencia->execute($parametros);
    $productos = $sentencia->fetchAll();
} catch (PDOException $error) {
    error_log('Error PDO en listar_productos.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible cargar el listado de productos.');
}

$tituloPagina = 'Inventario de Productos | TecnoStock';
$paginaActiva = 'productos';
require_once 'includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Catálogo e Inventario de Productos</h1>
        <p class="text-secondary mb-0">Consulte existencias, filtre por categoría y supervise alertas de reposición.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="movimientos.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Registrar Movimiento
        </a>
        <a href="crear_producto.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Nuevo Producto
        </a>
    </div>
</div>

<!-- Tarjetas resumen (KPIs) -->
<section class="row g-3 mb-4" aria-label="Resumen de inventario">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 tarjeta-kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-secondary small text-uppercase fw-semibold mb-1">Productos Activos</p>
                    <h2 class="h3 fw-bold mb-0"><?= $resumen['total_activos'] ?></h2>
                </div>
                <span class="bg-primary-subtle text-primary rounded-3 p-3 fs-4">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 tarjeta-kpi <?= $resumen['stock_bajo'] > 0 ? 'border-start border-danger border-4' : '' ?>">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-secondary small text-uppercase fw-semibold mb-1">Alerta Stock Bajo</p>
                    <h2 class="h3 fw-bold mb-0 <?= $resumen['stock_bajo'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= $resumen['stock_bajo'] ?>
                    </h2>
                </div>
                <span class="<?= $resumen['stock_bajo'] > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> rounded-3 p-3 fs-4">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 tarjeta-kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-secondary small text-uppercase fw-semibold mb-1">Inactivos</p>
                    <h2 class="h3 fw-bold mb-0 text-secondary"><?= $resumen['total_inactivos'] ?></h2>
                </div>
                <span class="bg-secondary-subtle text-secondary rounded-3 p-3 fs-4">
                    <i class="bi bi-archive" aria-hidden="true"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 tarjeta-kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-secondary small text-uppercase fw-semibold mb-1">Valorización Activa</p>
                    <h2 class="h4 fw-bold mb-0">$<?= number_format($resumen['valor_inventario'], 0, ',', '.') ?></h2>
                </div>
                <span class="bg-success-subtle text-success rounded-3 p-3 fs-4">
                    <i class="bi bi-currency-dollar" aria-hidden="true"></i>
                </span>
            </div>
        </div>
    </div>
</section>

<!-- Barra de búsqueda y filtros -->
<section class="card border-0 shadow-sm mb-4" aria-label="Filtros de búsqueda">
    <div class="card-body">
        <form action="listar_productos.php" method="get" class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <label for="q" class="form-label fw-semibold small">Buscar por código o nombre</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-secondary" aria-hidden="true"></i></span>
                    <input
                        type="text"
                        class="form-control"
                        id="q"
                        name="q"
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Ej: TEC-001 o Mouse..."
                        maxlength="100"
                    >
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label for="categoria" class="form-label fw-semibold small">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="0">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id_categoria'] ?>" <?= $categoriaFiltro === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label for="estado" class="form-label fw-semibold small">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="1" <?= $estadoFiltro === '1' ? 'selected' : '' ?>>Activos</option>
                    <option value="0" <?= $estadoFiltro === '0' ? 'selected' : '' ?>>Inactivos</option>
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filtrar</button>
                <a href="listar_productos.php" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>
</section>

<!-- Tabla de productos -->
<section class="card border-0 shadow-sm" aria-label="Tabla de productos">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Resultados encontrados: <span class="badge bg-primary"><?= count($productos) ?></span></span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-end">Precio</th>
                    <th class="text-center">Stock Actual</th>
                    <th class="text-center">Stock Mín.</th>
                    <th class="text-center">Estado / Alerta</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($productos === []): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-secondary">
                            <i class="bi bi-inbox fs-1 d-block mb-2" aria-hidden="true"></i>
                            No se encontraron productos con los criterios seleccionados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $prod): ?>
                        <?php
                        $activo = (int) $prod['estado'] === 1;
                        $stockActual = (int) $prod['stock_actual'];
                        $stockMinimo = (int) $prod['stock_minimo'];
                        $esStockBajo = $activo && ($stockActual < $stockMinimo);

                        $claseFila = '';
                        if (!$activo) {
                            $claseFila = 'table-secondary fila-inactiva';
                        } elseif ($esStockBajo) {
                            $claseFila = 'table-warning fila-stock-bajo';
                        }
                        ?>
                        <tr class="<?= $claseFila ?>">
                            <td class="codigo-producto">
                                <?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <?php if (!empty($prod['descripcion'])): ?>
                                    <div class="text-secondary small text-truncate" style="max-width: 280px;">
                                        <?= htmlspecialchars($prod['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= htmlspecialchars($prod['categoria'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end fw-semibold">
                                $<?= number_format((float) $prod['precio'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold <?= $esStockBajo ? 'text-danger' : '' ?>">
                                    <?= $stockActual ?>
                                </span>
                            </td>
                            <td class="text-center text-secondary">
                                <?= $stockMinimo ?>
                            </td>
                            <td class="text-center">
                                <?php if (!$activo): ?>
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Inactivo
                                    </span>
                                <?php elseif ($esStockBajo): ?>
                                    <span class="badge bg-danger">
                                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Stock bajo
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Disponible
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="editar_producto.php?id=<?= (int) $prod['id_producto'] ?>" class="btn btn-sm btn-outline-primary" title="Editar producto">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        <span class="d-none d-xl-inline ms-1">Editar</span>
                                    </a>

                                    <?php if ($activo): ?>
                                        <a href="movimientos.php?producto_id=<?= (int) $prod['id_producto'] ?>" class="btn btn-sm btn-outline-success" title="Registrar entrada o salida">
                                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>

                                    <form
                                        action="cambiar_estado_producto.php"
                                        method="post"
                                        class="d-inline form-cambiar-estado"
                                        data-confirmacion="<?= $activo
                                            ? '¿Desea desactivar este producto? Conservará su historial pero no admitirá nuevos movimientos.'
                                            : '¿Desea reactivar este producto en el catálogo activo?' ?>"
                                    >
                                        <input type="hidden" name="id_producto" value="<?= (int) $prod['id_producto'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="<?= $activo ? '0' : '1' ?>">
                                        <?php if ($activo): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar producto">
                                                <i class="bi bi-archive" aria-hidden="true"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Reactivar producto">
                                                <i class="bi bi-arrow-up-circle" aria-hidden="true"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>