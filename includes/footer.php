<?php
declare(strict_types=1);

/**
 * includes/footer.php
 * Pie de página institucional y carga de scripts Bootstrap + JavaScript Vanilla.
 */
?>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center text-secondary small gap-2">
            <span>&copy; <?= date('Y') ?> <strong>TecnoStock</strong> &middot; Sistema de Control de Inventario</span>
            <span>PHP 8 + PDO &middot; MySQL &middot; Bootstrap 5.3</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/validaciones.js"></script>
</body>
</html>