//EVITAR CALLBACKS DUPLICADOS
/*
 {
        "banco": "BAC",
        "cuenta": "123456789",
        "tipo": "Corriente",
        "moneda": "NIO"
    }
*/

let previewTemplate;
let dropzone;
let editorClassic = null;

// ================= CKEDITOR =================
const ckeditorElement = document.querySelector("#ckeditor-classic");

if (ckeditorElement) {
    ClassicEditor
        .create(ckeditorElement)
        .then(editor => {
            editorClassic = editor;
            editor.ui.view.editable.element.style.height = "200px";
        })
        .catch(error => {
            console.error("CKEditor error:", error);
        });
}

// ================= DROPZONE =================
const dropzonePreviewNode = document.querySelector("#dropzone-preview-list");

if (dropzonePreviewNode) {
    dropzonePreviewNode.id = "";

    previewTemplate = dropzonePreviewNode.parentNode.innerHTML;
    dropzonePreviewNode.parentNode.removeChild(dropzonePreviewNode);

    dropzone = new Dropzone(".dropzone", {
        url: "https://httpbin.org/post",
        method: "post",
        previewTemplate: previewTemplate,
        previewsContainer: "#dropzone-preview"
    });
}

(function () {
    //initPhoneMask();
})();

function initPhoneMask() {
    let cleavePhones = {};

    const phoneConfigs = {
        NI: { prefix: "(+505)", blocks: [6, 4, 4] },
        CR: { prefix: "(+506)", blocks: [6, 4, 4] },
        SV: { prefix: "(+503)", blocks: [6, 4, 4] },
        GT: { prefix: "(+502)", blocks: [6, 4, 4] },
        HN: { prefix: "(+504)", blocks: [6, 4, 4] },
        PA: { prefix: "(+507)", blocks: [6, 4, 4] }
    };


    function initPhoneMask(countryCode, inputIds = []) {
        const config = phoneConfigs[countryCode];
        if (!config) return;

        inputIds.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;

            if (cleavePhones[id]) {
                cleavePhones[id].destroy();
            }

            cleavePhones[id] = new Cleave(el, {
                prefix: config.prefix,
                delimiters: [" "],
                blocks: config.blocks,
                numericOnly: true,
                noImmediatePrefix: true
            });

            el.value = "";
        });
    }


    // Inicializar con país por defecto
    document.addEventListener("DOMContentLoaded", () => {
        const countrySelect = document.getElementById("country");
        if (!countrySelect) return;

        const countryCode = countrySelect.value;
        initPhoneMask(countryCode, ["telefono", "telefono_celular"]);

        countrySelect.addEventListener("change", () => {
            initPhoneMask(countrySelect.value, ["telefono", "telefono_celular"]);
        });
    });
}

let id = 0;

document.getElementById("addAccount").addEventListener("click", () => {
    const parent = document.getElementById("clonParent");
    const element = document.querySelector(".clonElement");

    const clon = element.cloneNode(true);
    clon.removeAttribute("style");

    parent.insertBefore(clon, parent.lastElementChild);

    reindexRows();
});

document.addEventListener("click", (e) => {
    if (e.target.matches(".remove-item")) {
        e.target.closest(".clonElement").remove();
        reindexRows();
    }
});

function reindexRows() {
    const rows = document.querySelectorAll("#clonParent .clonElement");

    rows.forEach((row, index) => {
        const newId = index;

        row.id = `row${newId}`;

        // Columna número
        row.children[0].id = `accountIndex${newId}`;
        row.children[0].innerHTML = newId;

        // Banco
        row.children[1].children[0].id = `accountBank${newId}`;

        // Cuenta
        row.children[2].children[0].id = `accountNumber${newId}`;

        // Botón eliminar
        row.children[3].children[0].id = newId;
    });

    id = rows.length + 1;
}

function getCuentasBancarias() {
    const cuentas = [];

    document.querySelectorAll("#clonParent .clonElement").forEach(row => {
        const banco = row.querySelector(".account-bank")?.value || "";
        const cuenta = row.querySelector(".account-number")?.value || "";

        if (banco && cuenta) {
            cuentas.push({
                banco,
                cuenta
            });
        }
    });

    return cuentas;
}

function guardarConfiguracion() {
    Swal.fire({
        title: "Guardando configuración...",
        html: `<span class="spinner-border flex-shrink-0" role="status">
            <span class="visually-hidden">Loading...</span>
        </span>`,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false
    });

    const cuentasBancarias = getCuentasBancarias();

    const config = {
        url_web: document.getElementById("url").value,
        nombre_cheques: document.getElementById("cheque").value,
        telefono_oficina: document.getElementById("telefono").value,
        telefono_celular: document.getElementById("telefono_celular").value,
        logo: document.getElementById("logoPreview").src,
        direccion: editorClassic ? editorClassic.getData() : "",
        ruc: document.getElementById("ruc").value,
        cuentas_bancarias: cuentasBancarias
    };

    fetch(apiSaveConfiguration, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrf_token,
            "X-Requested-With": "fetch"
        },
        body: JSON.stringify(config)
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                Swal.fire({
                    icon: "success",
                    title: "Configuración guardada",
                    text: "Proceso completado"
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "No se pudo guardar"
                });
            }
        })
        .catch(error => {
            console.error("Error:", error);
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "Error de conexión"
            });
        });
}

document.getElementById("saveConfig").addEventListener("click", () => {
    guardarConfiguracion();
});
