<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Categorías"
                  breadcrumb_action="Catálogo de Categorías"/>

        <section class="py-5 m-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-6">
                        <div class="text-center p-5 card shadow-sm border-0 bg-white rounded-3">
                            <div class="avatar-lg mx-auto mb-4">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle display-5">
                                    <i class="ri-shield-keyhole-line"></i>
                                </div>
                            </div>
                            <h2 class="text-dark fw-bold mb-2">403</h2>
                            <h4 class="text-uppercase fw-bold text-dark fs-16">Acceso denegado a este módulo del sistema.</h4>
                            <p class="text-muted mb-4 fs-13">
                                Tu usuario no dispone de los permisos requeridos para gestionar o visualizar este catálogo. Si necesitas este acceso, por favor contáctate con el administrador.
                            </p>
                            <a href="{{ route('users.profile') }}" class="btn btn-primary shadow-none px-4">
                                <i class="ri-home-5-line align-middle me-1"></i> Regresar al Inicio
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

</x-app-layout>
