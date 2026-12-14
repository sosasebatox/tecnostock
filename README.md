# Sistema de Inventario para TecnoStock (Caso 1)

Aplicación web desarrollada en **PHP 8 nativo**, **MySQL/MariaDB (PDO)**, **HTML5**, **Bootstrap 5.3.3** y **JavaScript Vanilla** para centralizar la gestión del catálogo de productos tecnológicos y el control de entradas y salidas de bodega en **TecnoStock**.

---

## 1. Análisis del Problema y Alcance

### 1.1 Definición del Problema
TecnoStock gestionaba anteriormente su catálogo y existencias en planillas manuales, provocando códigos SKU duplicados, desfase entre el stock físico y el registrado, ausencia de trazabilidad sobre quién autorizaba cada salida y falta de alertas oportunas de reposición.

### 1.2 Alcance del MVP
El sistema cubre el ciclo operativo completo de inventario:
1. **Autenticación segura** de encargados de inventario con sesiones nativas de PHP (`$_SESSION`).
2. **Gestión de productos (CRUD + desactivación lógica):** creación, listado con filtros combinados (`GET`), edición y desactivación/reactivación sin pérdida histórica.
3. **Alertas automáticas de stock bajo:** indicadores visuales inmediatos y contador global cuando `stock_actual < stock_minimo`.
4. **Control transaccional de movimientos:** registro de `entrada` y `salida` con actualización atómica del stock, bloqueo de stock negativo y auditoría por usuario responsable.

### 1.3 Actor Principal
- **Encargado de inventario:** Usuario autenticado que administra productos, consulta existencias, supervisa alertas de stock mínimo y registra entradas/salidas de mercadería.

---

## 2. Requerimientos y Reglas de Negocio

### 2.1 Requerimientos Funcionales
| ID | Requerimiento | Descripción |
| :--- | :--- | :--- |
| **RF-01** | Inicio y cierre de sesión | Autenticar usuarios mediante correo y contraseña verificada con `password_verify()`, y cerrar sesión de forma segura. |
| **RF-02** | Protección de rutas privadas | Bloquear cualquier vista o acción si no existe una sesión válida (`verificar_sesion.php`). |
| **RF-03** | Registro de productos | Crear productos con código único, nombre, categoría, descripción, precio, stock actual y stock mínimo. |
| **RF-04** | Listado y búsqueda | Listar productos con su categoría (`INNER JOIN`) y filtrar por código/nombre, categoría y estado. |
| **RF-05** | Edición de productos | Actualizar código, nombre, descripción, categoría, precio, stock actual y stock mínimo validando integridad. |
| **RF-06** | Desactivación lógica | Desactivar o reactivar productos mediante `UPDATE` sobre `estado`, prohibiendo el `DELETE` físico. |
| **RF-07** | Registro de movimientos | Registrar entradas y salidas de productos activos con cantidad positiva, observación y usuario responsable. |
| **RF-08** | Actualización atómica de stock | Recalcular `productos.stock_actual` automáticamente dentro de una transacción PDO (`beginTransaction` / `commit` / `rollBack`). |
| **RF-09** | Historial de movimientos | Consultar movimientos históricos filtrables por producto, tipo o texto con usuario responsable y fecha/hora. |
| **RF-10** | Alerta de stock bajo | Destacar visualmente en tabla y tarjetas resumen todo producto activo donde `stock_actual < stock_minimo`. |

### 2.2 Requerimientos No Funcionales
| ID | Requerimiento | Implementación Técnica |
| :--- | :--- | :--- |
| **RNF-01** | Stack sin frameworks | PHP 8 puro, MySQL (`utf8mb4`), Bootstrap 5.3.3 CDN y JavaScript Vanilla. |
| **RNF-02** | Prevención de Inyección SQL | Conexión PDO con `ATTR_EMULATE_PREPARES => false` y consultas preparadas (`prepare()` + `execute()`). |
| **RNF-03** | Prevención de XSS | Escape sistemático mediante `htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')` en toda salida HTML. |
| **RNF-04** | Seguridad de credenciales | Almacenamiento con `password_hash()` (bcrypt) y manejo de errores sin exponer `$error->getMessage()`. |
| **RNF-05** | Integridad HTTP y PRG | Escrituras restringidas a `POST` (`405` si no corresponde) y patrón Post-Redirect-Get con mensajes flash. |
| **RNF-06** | Validación en dos capas | Validación HTML5 + JavaScript Vanilla en cliente y validación estricta en PHP en el servidor. |

### 2.3 Reglas de Negocio
- **RN-01 (Unicidad de código):** El `codigo` de producto es único (`UNIQUE`) y sigue el patrón `^[A-Z0-9-]+$`.
- **RN-02 (No negatividad):** `precio >= 0`, `stock_actual >= 0`, `stock_minimo >= 0` y `cantidad > 0`.
- **RN-03 (Trazabilidad obligatoria):** Todo movimiento registra fecha/hora, tipo (`entrada` o `salida`), cantidad, producto y `id_usuario` en sesión.
- **RN-04 (Prohibición de stock negativo):** Una `salida` cuya `cantidad` supere el `stock_actual` es rechazada antes de confirmar la transacción.
- **RN-05 (Integridad histórica):** Los productos nunca se eliminan con `DELETE`; se desactivan lógicamente (`estado = 0`).
- **RN-06 (Automatización de existencias):** Cada movimiento válido actualiza `productos.stock_actual` de forma inmediata y atómica.

---

## 3. Matriz de Trazabilidad Archivo – Requisito

| Archivo | Responsabilidad Principal | Requerimientos / Reglas Cubiertos |
| :--- | :--- | :--- |
| `base_datos.sql` | Esquema relacional `utf8mb4`, `PK`/`FK`, `UNIQUE`, `CHECK` y datos semilla | RN-01, RN-02, RN-03, RN-05 |
| `conexion.php` | Instancia PDO centralizada y captura segura de errores | RNF-02, RNF-04 |
| `verificar_sesion.php` | Control de acceso a vistas privadas y helpers flash PRG | RF-02, RNF-05 |
| `login.php` / `procesar_login.php` | Autenticación con `password_verify()` y regeneración de sesión | RF-01, RNF-04, RNF-05 |
| `logout.php` | Destrucción segura de sesión y cookie vía `POST` | RF-01, RNF-05 |
| `index.php` / `listar_productos.php` | KPIs, listado `INNER JOIN`, búsqueda `GET` y alertas de stock bajo | RF-04, RF-10, RNF-03 |
| `crear_producto.php` / `guardar_producto.php` | Alta de productos con validación doble y captura SQLSTATE `23000` | RF-03, RN-01, RN-02, RNF-06 |
| `editar_producto.php` / `actualizar_producto.php` | Modificación segura de productos existentes | RF-05, RN-01, RN-02, RNF-06 |
| `cambiar_estado_producto.php` | Desactivación y reactivación lógica vía `POST` (`UPDATE`) | RF-06, RN-05, RNF-05 |
| `movimientos.php` / `registrar_movimiento.php` | Registro transaccional (`FOR UPDATE`) e historial `INNER JOIN` | RF-07, RF-08, RF-09, RN-03, RN-04, RN-06 |
| `assets/js/validaciones.js` | Validación en navegador y bloqueo preventivo de salidas excesivas | RNF-06, RN-04 |

---

## 4. Despliegue Paso a Paso en XAMPP

1. **Instalar/Abrir XAMPP** y encender los módulos **Apache** y **MySQL**.
2. **Copiar la carpeta del proyecto** en `C:\xampp\htdocs\tecnostock\`.
3. **Importar la base de datos:**
   - Abrir `http://localhost/phpmyadmin`.
   - Ir a la pestaña **Importar** (o **SQL**), seleccionar `C:\xampp\htdocs\tecnostock\base_datos.sql` y ejecutar.
   - Se creará automáticamente la base de datos `tecnostock` con sus 4 tablas y datos iniciales.
4. **Verificar credenciales en `conexion.php`:** Por defecto utiliza `host = localhost`, `usuario = root` y `clave = ''` (estándar en XAMPP).
5. **Ejecutar la aplicación en el navegador:**
   - Abrir `http://localhost/tecnostock/`.
   - Iniciar sesión con cualquiera de los usuarios semilla:
     - **Administrador:** `admin@tecnostock.cl` / Contraseña: `password`
     - **Bodega:** `bodega@tecnostock.cl` / Contraseña: `secret`

---

## 5. Guía Sugerida de Commits Atómicos para GitHub

```bash
git init
git add base_datos.sql README.md
git commit -m "feat(db): crear esquema relacional tecnostock con restricciones y datos semilla"

git add conexion.php verificar_sesion.php login.php procesar_login.php logout.php
git commit -m "feat(auth): implementar conexion PDO y autenticacion segura con sesiones nativas"

git add includes/ assets/ index.php listar_productos.php
git commit -m "feat(productos): construir interfaz base, KPIs y listado filtrable con alerta de stock bajo"

git add crear_producto.php guardar_producto.php editar_producto.php actualizar_producto.php cambiar_estado_producto.php
git commit -m "feat(productos): agregar alta, edicion y desactivacion logica con validacion doble"

git add movimientos.php registrar_movimiento.php
git commit -m "feat(movimientos): implementar registro transaccional de stock e historial auditable"
```

---

## 6. Matriz de Casos de Prueba

| ID | Categoría | Caso de Prueba | Datos de Entrada | Resultado Esperado | Estado |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **CP-01** | Flujo Normal | Inicio de sesión válido | Correo: `admin@tecnostock.cl`, Clave: `password` | Autenticación exitosa, regeneración de sesión y redirección a `index.php`. | Aprobado |
| **CP-02** | Flujo Normal | Registro de producto válido | Código: `TEC-007`, Nombre: `Webcam Logitech C920`, Cat: `Periféricos`, Precio: `54990`, Stock: `10`, Mín: `3` | Inserción en MySQL, redirección PRG a `listar_productos.php` y mensaje de éxito. | Aprobado |
| **CP-03** | Flujo Normal | Entrada de inventario | Producto: `TEC-002` (stock 3), Tipo: `entrada`, Cantidad: `6` | Stock de `TEC-002` sube automáticamente a `9`, desaparece alerta de stock bajo y queda registrado en historial. | Aprobado |
| **CP-04** | Flujo Normal | Salida válida de inventario | Producto: `TEC-001` (stock 15), Tipo: `salida`, Cantidad: `4` | Stock de `TEC-001` baja a `11` y se registra movimiento con usuario en sesión. | Aprobado |
| **CP-05** | Caso Límite | Activación de alerta de stock bajo | Producto `TEC-003` (stock `2`, mínimo `5`) | Fila destacada en amarillo/rojo, badge `Stock bajo` visible y contador KPI incrementa. | Aprobado |
| **CP-06** | Caso Límite | Desactivación lógica con historial | Pulsar `Desactivar` en `TEC-001` (con movimientos previos) | `estado` pasa a `0` vía `UPDATE`, no se elimina de BD y conserva su historial en `movimientos.php`. | Aprobado |
| **CP-07** | Negativo / Regla | Código SKU duplicado | Registrar producto con código existente `TEC-001` | Captura `SQLSTATE 23000`, evita fallo fatal y muestra mensaje claro conservando datos del formulario. | Aprobado |
| **CP-08** | Negativo / Regla | Precio o stock negativo | Enviar `precio = -500` o `stock_actual = -2` (omitiendo HTML5) | El servidor PHP rechaza la petición y retorna alerta sin modificar la base de datos. | Aprobado |
| **CP-09** | Negativo / Regla | Salida mayor al stock disponible | Producto `TEC-003` (stock `2`), Tipo: `salida`, Cantidad: `5` | JS bloquea en navegador; si se fuerza `POST`, PHP ejecuta `rollBack()` y rechaza sin dejar stock negativo. | Aprobado |
| **CP-10** | Seguridad (XSS) | Inyección de script en nombre/observación | Nombre: `<script>alert(1)</script>` | Se guarda como texto plano y se renderiza escapado con `htmlspecialchars()`, sin ejecutar JavaScript. | Aprobado |
| **CP-11** | Seguridad (SQLi) | Intento de SQL Injection en login y búsqueda | Correo: `' OR '1'='1` / Búsqueda: `%' OR 1=1 --` | Las consultas preparadas PDO tratan la cadena como literal sin alterar la lógica SQL. | Aprobado |
| **CP-12** | Seguridad (Auth/HTTP) | Acceso sin sesión y método GET en escritura | Abrir `listar_productos.php` sin login; abrir `guardar_producto.php` vía `GET` | Sin sesión redirige a `login.php`; `guardar_producto.php` por `GET` responde HTTP `405 Método no permitido`. | Aprobado |