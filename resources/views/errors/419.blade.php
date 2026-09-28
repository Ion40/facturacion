<!doctype html>
<html lang="es" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-bs-theme="light" data-layout-width="fluid" data-layout-position="fixed" data-layout-style="default" data-sidebar-visibility="show">

<head>
    <meta charset="utf-8" />
    <title>419 Página Expirada | Velzon - Sistema de Facturación</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="{{ asset('js/theme-persistence.js') }}"></script>
    <!-- App CSS de tu plantilla Velzon -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/custom.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('css/dark-mode.css') }}" rel="stylesheet" type="text/css" />

    <style>
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>

<body>
<div class="auth-page-wrapper py-5 d-flex justify-content-center align-items-center min-vh-100">
    <div class="auth-page-content overflow-hidden p-0">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-7 col-lg-8">
                    <div class="text-center pt-4">
                        <!-- Icono animado o Ilustración estilo Velzon -->
                        <div class="position-relative mb-4">
                            <div class="avatar-xl mx-auto mb-2" style="width: 140px; height: 140px;">
                                <div class="avatar-title bg-warning-subtle text-warning display-1 rounded-circle">
                                    <i class="ri-time-out-line fs-80 animate-pulse"></i>
                                </div>
                            </div>
                            <h1 class="display-1 fw-bold text-primary mb-0">419</h1>
                        </div>

                        <!-- Mensaje de Error -->
                        <div>
                            <h3 class="text-uppercase fw-semibold text-dark">La sesión ha expirado</h3>
                            <p class="text-muted w-75 mx-auto fs-15">
                                Por razones de seguridad y protección de datos, tu sesión se ha cerrado automáticamente debido a un periodo prolongado de inactividad o la falta de un token CSRF válido.
                            </p>

                            <!-- Botones de Acción -->
                            <div class="mt-4 d-flex justify-content-center gap-2">
                                <button onclick="window.location.reload();" class="btn btn-primary btn-label waves-effect waves-light shadow-none">
                                    <i class="ri-refresh-line label-icon align-middle fs-16 me-2"></i>
                                    Actualizar Página
                                </button>
                                <a href="{{ url('/') }}" class="btn btn-soft-secondary btn-label waves-effect waves-light shadow-none">
                                    <i class="ri-home-4-line label-icon align-middle fs-16 me-2"></i>
                                    Ir al Inicio
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer de la página -->
    <footer class="footer start-0" style="z-index: 10;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="text-center">

                </div>
            </div>
        </div>
    </div>
    </footer>
</div>

<!-- Scripts Esenciales de Velzon -->
<script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>
<script src="{{ asset('assets/js/pages/plugins/lord-icon-2.1.0.js') }}"></script>
</body>
</html>
