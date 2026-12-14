/**
 * assets/js/validaciones.js
 * Validación en el navegador (JavaScript Vanilla) antes del envío de formularios.
 * Complementa los atributos HTML5 y las validaciones obligatorias en PHP.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Validación del formulario de inicio de sesión
    const formLogin = document.getElementById('formLogin');
    if (formLogin) {
        formLogin.addEventListener('submit', (evento) => {
            const correoInput = document.getElementById('correo');
            const claveInput = document.getElementById('clave');

            correoInput.value = correoInput.value.trim();

            if (!formLogin.checkValidity()) {
                evento.preventDefault();
                evento.stopPropagation();
            }

            formLogin.classList.add('was-validated');
        });
    }

    // 2. Validación de formularios de creación y edición de productos
    const formProducto = document.getElementById('formProducto');
    if (formProducto) {
        const codigoInput = document.getElementById('codigo');
        const nombreInput = document.getElementById('nombre');
        const precioInput = document.getElementById('precio');
        const stockActualInput = document.getElementById('stock_actual');
        const stockMinimoInput = document.getElementById('stock_minimo');
        const patronCodigo = /^[A-Z0-9-]+$/;

        if (codigoInput) {
            codigoInput.addEventListener('input', () => {
                codigoInput.value = codigoInput.value.toUpperCase().replace(/\s+/g, '');
                if (codigoInput.value !== '' && !patronCodigo.test(codigoInput.value)) {
                    codigoInput.setCustomValidity('Use solo letras mayúsculas, números y guiones.');
                } else {
                    codigoInput.setCustomValidity('');
                }
            });
        }

        formProducto.addEventListener('submit', (evento) => {
            if (codigoInput) {
                codigoInput.value = codigoInput.value.trim().toUpperCase();
                if (!patronCodigo.test(codigoInput.value)) {
                    codigoInput.setCustomValidity('Código obligatorio (solo A-Z, 0-9 y guiones).');
                } else {
                    codigoInput.setCustomValidity('');
                }
            }

            if (nombreInput) {
                nombreInput.value = nombreInput.value.trim();
                if (nombreInput.value.length < 3 || nombreInput.value.length > 100) {
                    nombreInput.setCustomValidity('El nombre debe tener entre 3 y 100 caracteres.');
                } else {
                    nombreInput.setCustomValidity('');
                }
            }

            const precio = parseFloat(precioInput ? precioInput.value : '0');
            if (precioInput && (Number.isNaN(precio) || precio < 0)) {
                precioInput.setCustomValidity('El precio debe ser mayor o igual a 0.');
            } else if (precioInput) {
                precioInput.setCustomValidity('');
            }

            const stockActual = Number(stockActualInput ? stockActualInput.value : '0');
            if (stockActualInput && (!Number.isInteger(stockActual) || stockActual < 0)) {
                stockActualInput.setCustomValidity('El stock actual debe ser un entero mayor o igual a 0.');
            } else if (stockActualInput) {
                stockActualInput.setCustomValidity('');
            }

            const stockMinimo = Number(stockMinimoInput ? stockMinimoInput.value : '0');
            if (stockMinimoInput && (!Number.isInteger(stockMinimo) || stockMinimo < 0)) {
                stockMinimoInput.setCustomValidity('El stock mínimo debe ser un entero mayor o igual a 0.');
            } else if (stockMinimoInput) {
                stockMinimoInput.setCustomValidity('');
            }

            if (!formProducto.checkValidity()) {
                evento.preventDefault();
                evento.stopPropagation();
            }

            formProducto.classList.add('was-validated');
        });
    }

    // 3. Validación dinámica del formulario de movimientos (entradas / salidas)
    const formMovimiento = document.getElementById('formMovimiento');
    if (formMovimiento) {
        const productoSelect = document.getElementById('id_producto');
        const tipoSelect = document.getElementById('tipo');
        const cantidadInput = document.getElementById('cantidad');
        const infoStockBadge = document.getElementById('infoStockDisponible');
        const feedbackCantidad = document.getElementById('feedbackCantidad');

        const obtenerStockSeleccionado = () => {
            if (!productoSelect || productoSelect.selectedIndex < 0) {
                return null;
            }
            const opcion = productoSelect.options[productoSelect.selectedIndex];
            if (!opcion || !opcion.value) {
                return null;
            }
            const stock = parseInt(opcion.dataset.stock || '0', 10);
            return Number.isNaN(stock) ? 0 : stock;
        };

        const actualizarIndicadorStock = () => {
            const stockDisponible = obtenerStockSeleccionado();
            if (infoStockBadge) {
                if (stockDisponible === null) {
                    infoStockBadge.textContent = 'Seleccione un producto para ver su stock actual';
                    infoStockBadge.className = 'badge bg-secondary-subtle text-secondary-emphasis';
                } else {
                    infoStockBadge.textContent = `Stock disponible: ${stockDisponible} unid.`;
                    infoStockBadge.className = stockDisponible > 0
                        ? 'badge bg-info-subtle text-info-emphasis'
                        : 'badge bg-danger-subtle text-danger-emphasis';
                }
            }
        };

        const validarReglaSalida = () => {
            if (!cantidadInput || !tipoSelect) {
                return;
            }
            const cantidad = Number(cantidadInput.value);
            const tipo = tipoSelect.value;
            const stockDisponible = obtenerStockSeleccionado();

            if (!Number.isInteger(cantidad) || cantidad <= 0) {
                const msg = 'Ingrese una cantidad entera mayor a 0.';
                cantidadInput.setCustomValidity(msg);
                if (feedbackCantidad) feedbackCantidad.textContent = msg;
                return;
            }

            if (tipo === 'salida' && stockDisponible !== null && cantidad > stockDisponible) {
                const msg = `La salida (${cantidad}) supera el stock disponible (${stockDisponible} unidades).`;
                cantidadInput.setCustomValidity(msg);
                if (feedbackCantidad) feedbackCantidad.textContent = msg;
                return;
            }

            cantidadInput.setCustomValidity('');
            if (feedbackCantidad) {
                feedbackCantidad.textContent = 'Ingrese una cantidad válida mayor a 0.';
            }
        };

        if (productoSelect) {
            productoSelect.addEventListener('change', () => {
                actualizarIndicadorStock();
                validarReglaSalida();
            });
            actualizarIndicadorStock();
        }

        if (tipoSelect) {
            tipoSelect.addEventListener('change', validarReglaSalida);
        }

        if (cantidadInput) {
            cantidadInput.addEventListener('input', validarReglaSalida);
        }

        formMovimiento.addEventListener('submit', (evento) => {
            validarReglaSalida();
            if (!formMovimiento.checkValidity()) {
                evento.preventDefault();
                evento.stopPropagation();
            }
            formMovimiento.classList.add('was-validated');
        });
    }

    // 4. Confirmación antes de desactivar o reactivar un producto
    const formulariosEstado = document.querySelectorAll('.form-cambiar-estado');
    formulariosEstado.forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            const mensaje = formulario.dataset.confirmacion || '¿Confirma el cambio de estado del producto?';
            if (!window.confirm(mensaje)) {
                evento.preventDefault();
            }
        });
    });
});