let modalExplosionMateriales;

document.addEventListener('DOMContentLoaded', () => {
})

document.getElementById("btnNewListaPrecio").addEventListener('click', (e) => {
    showNewListModal();
})

function showNewListModal() {
    let modal = document.getElementById("NewListModal");

    if (!modalExplosionMateriales) {
        modalExplosionMateriales = new bootstrap.Modal(modal);
    }
    modalExplosionMateriales.show();
}

document.getElementById("btnGuardarLista").addEventListener('click', async (e) => {
    const fields = document.querySelectorAll("#formListaPrecio .validate");
    let id_lista = document.getElementById("id_lista");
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
        form_data.id_lista = id_lista.value ? id_lista.value : null;
        form_data.method = id_lista.value ? 'PUT' : 'POST';

        Swal.fire({
            title: 'Procesando...',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const res = await fetch(saveOrUpdate, {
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
    }
});
