/* --- VARIABLES DE CONTROL GLOBAL EN MEMORIA LOCAL --- */
let productosCatalogoLocal = [];  // Columna Izquierda (Disponibles)
let productosAsignadosLocal = []; // Columna Derecha (Asignados en la Lista)

/**
 * Carga el detalle inicial desde el backend utilizando la constante inyectada en Blade
 */
async function cargarEstructuraLista() {
    if (typeof CURRENT_LISTA_PRECIO_ID === 'undefined' || !CURRENT_LISTA_PRECIO_ID) {
        console.error("No se ha definido el ID de la lista de precios actual.");
        return;
    }

    try {
        const response = await fetch(allPriceListProd, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf_token, // Tu variable global del token CSRF
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id_lista: CURRENT_LISTA_PRECIO_ID })
        });

        const jsonResponse = await response.json();

        if (jsonResponse.code === 200 || jsonResponse.status === 'success') {
            // Sincronizamos las respuestas estructuradas del controlador
            productosCatalogoLocal = jsonResponse.body.disponibles || [];
            productosAsignadosLocal = jsonResponse.body.asignados || [];

            // Pintar los contenedores visuales por primera vez
            renderizarTodo();
            initBuscadorFiltro(); // Inicializar el comportamiento de búsqueda en vivo

        } else {
            throw new Error(jsonResponse.message || 'No se pudo sincronizar el detalle de la lista.');
        }

    } catch (error) {
        console.error("Error cargando el detalle de la lista:", error);
        document.getElementById("listaCatalogoProductos").innerHTML = `
            <div class="text-center text-danger py-4">
                <i class="ri-error-warning-line fs-24 mb-2 d-block"></i> Fallo al cargar disponibles
            </div>`;
        document.getElementById("tbodyAsignados").innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-5 text-danger">
                    <i class="ri-error-warning-line fs-20 align-middle me-1"></i> No se pudieron recuperar los productos de la lista.
                </td>
            </tr>`;
    }
}

/**
 * Ejecuta el dibujado y refresco simultáneo de ambas estructuras de la UI
 */
function renderizarTodo() {
    renderizarCatalogoDisponibles();
    renderizarProductosAsignados();
}

/**
 * 1. RENDERIZA LA COLUMNA IZQUIERDA: Catálogo de Productos Disponibles
 */
function renderizarCatalogoDisponibles(filtroTexto = "") {
    const contenedor = document.getElementById("listaCatalogoProductos");
    contenedor.innerHTML = ""; // Limpiar vista previa

    // Filtrar localmente si el usuario escribe en el buscador
    const query = filtroTexto.toLowerCase().trim();
    const productosFiltrados = productosCatalogoLocal.filter(p => {
        const codigo = String(p.codigo || '').toLowerCase();
        const codigoBarras = String(p.codigo_barras || '').toLowerCase();
        const descripcion = String(p.descripcion || '').toLowerCase();

        return codigo.includes(query) ||
            codigoBarras.includes(query) ||
            descripcion.includes(query);
    });

    if (productosFiltrados.length === 0) {
        contenedor.innerHTML = `
            <div class="text-center text-muted py-4 fs-13">
                <i class="ri-search-eye-line fs-20 text-warning d-block mb-1"></i> No se encontraron productos.
            </div>`;
        return;
    }

    // Inyectar las tarjetas utilizando estilos limpios y compactos de Velzon
    productosFiltrados.forEach(prod => {
        const itemHtml = `
            <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-light rounded-2 border-start border-3 border-secondary hover-shadow transition-all">
                <div class="flex-grow-1 overflow-hidden me-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-soft-dark text-dark font-monospace fs-11">${prod.codigo}</span>
                        <span class="text-muted fs-12 fw-medium">costo actual C$${prod.costo_actual}</span>
                    </div>
                    <h6 class="text-truncate fs-13 text-body mb-0 mt-1 fw-semibold" title="${prod.descripcion}">${prod.descripcion}</h6>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary rounded-circle shadow-sm"
                        onclick="trasladarAAsignados(${prod.id_producto})" title="Agregar a la lista">
                    <i class="ri-arrow-right-circle-line fs-18"></i>
                </button>
            </div>`;
        contenedor.insertAdjacentHTML('beforeend', itemHtml);
    });

    const lblContador = document.getElementById("contadorDisponibles");
    if (lblContador) {
        lblContador.innerText = `${productosFiltrados.length} prod.`;
    }
}

/**
 * 2. RENDERIZA LA COLUMNA DERECHA: Tabla Dinámica de Productos Asignados
 */
function renderizarProductosAsignados() {
    const tbody = document.getElementById("tbodyAsignados");
    tbody.innerHTML = ""; // Limpiar filas anteriores

    if (productosAsignadosLocal.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-5 text-muted">
                    <div class="avatar-sm mx-auto mb-3">
                        <div class="avatar-title bg-light text-muted rounded-circle fs-20">
                            <i class="ri-inbox-archive-line"></i>
                        </div>
                    </div>
                    No hay productos agregados en esta lista de precios todavía.
                </td>
            </tr>`;
        return;
    }

    // Generar las filas iterando el array reactivo en memoria
    productosAsignadosLocal.forEach(prod => {
        const filaHtml = `
            <tr id="fila_asignado_${prod.id_producto}">
                <td class="font-monospace fw-bold text-dark fs-12">${prod.codigo}</td>
                <td class="text-body fw-medium fs-13">${prod.descripcion}</td>
                <td class="text-end text-muted fw-semibold fs-13">$ ${prod.costo_actual}</td>
                <td>
                    <div class="input-group input-group-sm mx-auto shadow-sm" style="max-width: 120px;">
                        <input type="number" step="0.01" min="0" class="form-control text-center fw-bold fs-13 border-primary-subtle"
                               value="${prod.margen_ganancia}"
                               max="99.99"
                               oninput="actualizarMargenMemoria(${prod.id_producto}, this.value)"
                               placeholder="0.00">
                        <span class="input-group-text bg-primary-subtle text-primary border-primary-subtle fw-semibold">%</span>
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-icon btn-soft-danger rounded-circle"
                            onclick="removerDeAsignados(${prod.id_producto})" title="Remover de la lista">
                        <i class="ri-delete-bin-5-line fs-14"></i>
                    </button>
                </td>
            </tr>`;
        tbody.insertAdjacentHTML('beforeend', filaHtml);
    });
}

/* --- INTERACCIONES DE FLUJO REACTIVO EN CLIENTE --- */

/**
 * Traslada un producto desde el catálogo general hacia la lista de asignados
 */
function trasladarAAsignados(idProducto) {
    const indice = productosCatalogoLocal.findIndex(p => p.id_producto === idProducto);
    if (indice !== -1) {
        const producto = productosCatalogoLocal.splice(indice, 1)[0];

        // Inicializamos con margen 0 si viene del catálogo general
        producto.margen_ganancia = 0.00;

        productosAsignadosLocal.unshift(producto); // Lo inserta al inicio de la tabla
        renderizarTodo();
    }
}

/**
 * Remueve un producto de la lista asignada y lo retorna al catálogo de disponibles
 */
function removerDeAsignados(idProducto) {
    const indice = productosAsignadosLocal.findIndex(p => p.id_producto === idProducto);
    if (indice !== -1) {
        const producto = productosAsignadosLocal.splice(indice, 1)[0];

        delete producto.margen_ganancia; // Limpiamos la propiedad volátil del margen

        productosCatalogoLocal.unshift(producto); // Regresa al principio del catálogo
        renderizarTodo();
    }
}

/**
 * Actualiza el valor del margen de ganancia en memoria de manera asíncrona mientras el usuario escribe
 */
function actualizarMargenMemoria(idProducto, valor) {
    const producto = productosAsignadosLocal.find(p => p.id_producto === idProducto);
    if (producto) {
        producto.margen_ganancia = parseFloat(valor) || 0;
    }
}

/**
 * Configura el input de búsqueda en vivo para filtrar la columna izquierda de manera ágil
 */
function initBuscadorFiltro() {
    const inputBuscar = document.getElementById("searchCatalogo");
    if (inputBuscar) {
        inputBuscar.addEventListener("input", (e) => {
            renderizarCatalogoDisponibles(e.target.value);
        });
    }
}

/**
 * Envía el array de productos asignados y sus márgenes modificados al backend
 * utilizando el método sync() a través del controlador.
 */
async function guardarConfiguracionMargenes() {
    // 1. Validar que tengamos un ID de lista válido antes de proceder
    if (typeof CURRENT_LISTA_PRECIO_ID === 'undefined' || !CURRENT_LISTA_PRECIO_ID) {
        Swal.fire({
            icon: 'error',
            title: 'Error de Contexto',
            text: 'No se pudo identificar la lista de precios actual.',
            confirmButtonClass: 'btn btn-primary w-xs mt-2',
            buttonsStyling: false
        });
        return;
    }

    // 2. Mapear y estructurar el payload exactamente como lo pide el Request de Laravel
    // [{ id_producto: X, margen: Y }]
    const articulosPayload = productosAsignadosLocal.map(producto => ({
        id_producto: parseInt(producto.id_producto),
        margen: parseFloat(producto.margen_ganancia || 0)
    }));

    const margenInvalido = articulosPayload.some(articulo =>
        !Number.isFinite(articulo.margen) || articulo.margen < 0 || articulo.margen >= 100
    );
    if (margenInvalido) {
        Swal.fire({
            icon: 'warning',
            title: 'Margen no válido',
            text: 'El margen debe estar entre 0% y 99.99% para calcular el precio de venta.',
            confirmButtonClass: 'btn btn-primary w-xs mt-2',
            buttonsStyling: false
        });
        return;
    }

    // 3. Confirmación visual estética antes de impactar la Base de Datos
    const confirmacion = await Swal.fire({
        title: '¿Guardar cambios?',
        text: `Se actualizarán las tarifas de los ${articulosPayload.length} artículos en esta lista.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar',
        confirmButtonClass: 'btn btn-success w-xs me-2 mt-2',
        cancelButtonClass: 'btn btn-ghost-danger w-xs mt-2',
        buttonsStyling: true,
        allowOutsideClick: false,
    });

    if (!confirmacion.isConfirmed) return;

    // 4. Mostrar pantalla de carga (Loading) mientras procesa SQL Server la transacción
    Swal.fire({
        title: 'Procesando Tarifas...',
        text: 'Sincronizando tabla de precios por lista.',
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        // 5. Ejecutar la petición HTTP POST
        const response = await fetch(guardarMargenes, { // Ajusta la URL si tu ruta difiere
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf_token, // Asegúrate de tener mapeado tu token CSRF global
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_lista: CURRENT_LISTA_PRECIO_ID,
                articulos: articulosPayload
            })
        });

        const jsonResponse = await response.json();

        // 6. Evaluar la respuesta unificada del backend
        if (jsonResponse.code === 200 || jsonResponse.status === 'success') {

            await Swal.fire({
                icon: 'success',
                title: '¡Operación Exitosa!',
                text: jsonResponse.body.message || 'Tarifas actualizadas correctamente.',
                confirmButtonClass: 'btn btn-primary w-xs mt-2',
                buttonsStyling: true,
                allowOutsideClick: false,
            });

            // Opcional: Refrescar los datos desde el servidor para asegurar sincronía perfecta
            await cargarEstructuraLista();

        } else {
            throw new Error(jsonResponse.message || 'Error interno al sincronizar el servidor.');
        }

    } catch (error) {
        console.error("Error en guardarConfiguracionMargenes:", error);

        Swal.fire({
            icon: 'error',
            title: 'Fallo al Guardar',
            text: error.message || 'Ocurrió un error inesperado al procesar la actualización de precios.',
            confirmButtonClass: 'btn btn-primary w-xs mt-2',
            buttonsStyling: false,
            allowOutsideClick: false,
        });
    }
}

// Disparador inicial automático al cargar el árbol DOM de la vista
document.addEventListener('DOMContentLoaded', () => {
    cargarEstructuraLista();
});

document.getElementById("btnGuardarCambiosPrecios").addEventListener('click', guardarConfiguracionMargenes);
