document.addEventListener("DOMContentLoaded", function (e) {
    $('#id_estado').select2({
        placeholder: "Seleccione un estado...",
        allowClear: true,
        // CRUCIAL: Esto evita que el buscador de Select2 quede bloqueado dentro del modal de Bootstrap
        dropdownParent: $("#NewProductoModal"),
        ajax: {
            url: urlEstados, // Reemplaza por tu URL o {{ route('tu.ruta') }} si estás en un archivo .blade
            dataType: 'json',
            delay: 250,
            type:"POST",
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf_token,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            data: function (params) {
                return {
                    search: params.term, // Si deseas filtrar por texto en el backend
                    categoria: 'general' // Aquí envías la categoría fija o dinámica que requiere tu controlador
                };
            },
            processResults: function (response) {
                // Tu ApiResponseHelper retorna la data dentro de la propiedad 'data'
                return {
                    results: response.body
                };
            },
            cache: true
        }
    });
    $("#id_categoria,#id_unidad").select2({
        dropdownParent: $("#NewProductoModal")
    });
})

let NewProductoModal;
function showNewProductoModal() {
    let modal = document.getElementById("NewProductoModal");

    if (!NewProductoModal) {
        NewProductoModal = new bootstrap.Modal(modal);
    }
    NewProductoModal.show();
}

document.getElementById("btnNewProducto").addEventListener("click",  (e) => {
    showNewProductoModal()
});


// Listener al cambiar el select de categorías
$("#id_categoria").on("change", function() {
    let id_categoria = this.value;
    let inputCodigo = document.getElementById("codigo");

    if (!id_categoria) {
        inputCodigo.value = "";
        return;
    }

    // Petición POST para traer el código en tiempo real
    fetch(previsualizarCodigo, {
        method: "POST",
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf_token,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id_categoria: id_categoria })
    })
        .then(response => response.json())
        .then(response => {
            if (response.code === 200) {
                // Setea el input con 'LAC-0001' por ejemplo
                inputCodigo.value = response.body.codigo;
            } else {
                inputCodigo.value = "Error al generar";
            }
        })
        .catch(error => {
            console.error("Error:", error);
            inputCodigo.value = "Error de conexión";
        });
});

document.getElementById("btnGuardarProducto").addEventListener("click", async (e) => {
    const fields = document.querySelectorAll("#formProducto .validate");
    let id_producto = document.getElementById("id_producto");
    let isFormValid = true;
    let form_data = {};

    fields.forEach((element) => {
        // Ejecutamos validación y actualizamos el estado global del formulario
        if (element.offsetParent !== null) {
            if (!validateField(element)) {
                isFormValid = false;
            }

            form_data[element.id] = element.value;

        } else {
            //limpiar mensajes de errores si los hay
            element.classList.remove("is-invalid", "is-valid");
        }
    });

    if (isFormValid) {
        form_data.id_producto = id_producto.value ? id_producto.value : null;
        form_data.method = id_producto.value ? 'PUT' : 'POST';

        Swal.fire({
            title: 'Procesando...',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const res = await fetch(saveOrUpdateProd, {
                method: form_data.method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf_token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(form_data),
            });

            const result = await res.json();

            if (result.code === 200) {
                await Swal.fire({
                    icon: 'success',
                    text: result.body.message,
                    allowOutsideClick: false,
                });

            } else {
                let errorMsg = result.message;
                throw new Error(errorMsg);
            }

        }  catch(error) {
            Swal.fire({
                icon: 'error',
                title: 'Error en la operación',
                text: error.message,
                allowOutsideClick: false,
            });
        }
        finally {
            initDataTable();
        }
    }
})
