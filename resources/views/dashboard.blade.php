<x-app-layout>
    <h1 class="mt-4">Dashboard</h1>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

                    <button class="btn btn-primary" onclick="solicitarCambioPrecio()">
                        Solicitar Cambio de Precio
                    </button>

                    <p class="mt-3 text-muted">
                        Presiona el botón y revisa el icono de notificaciones 🔔
                    </p>

                </div>
            </div>
        </div>
    </div>

    <script>
        function solicitarCambioPrecio() {
            fetch("{{ route('solicitarCambioPrecio') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Accept": "application/json",
                    "Content-Type": "application/json"
                }
            })
                .then(res => res.json())
                .then(data => {
                    console.log('Notificación enviada', data);
                })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', function () {
            console.log('DOMContentLoaded');
            if (window.Echo) {
                console.log('Echo está definido');
                /*Echo.channel('notificaciones')
                    .listen('.seller.request', e => {
                        console.log('🔥 EVENTO RECIBIDO:', e);
                    });*/
            } else {
                console.error('Echo no está definido. ¿Cargaste app.js correctamente con Vite?');
            }
        });
    </script>
</x-app-layout>