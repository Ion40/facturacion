<!doctype html>
<html lang="es" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg"
      data-sidebar-image="none" data-preloader="disable" data-bs-theme="light" data-layout-width="fluid"
      data-layout-position="fixed" data-layout-style="default" data-sidebar-visibility="show">
<head>

    <meta charset="utf-8" />
    <title>Iniciar Sesión | Sistema de Facturación</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <script src="{{asset('/js/theme-persistence.js')}}"></script>

    <link rel="shortcut icon" href="{{asset('/images/logos/log_empresa.png') }}">

    <script src="{{asset('/js/layout.js')}}"></script>
    <link href="{{asset('/css/bootstrap.min.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{asset('/css/icons.min.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{asset('/css/app.min.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{asset('/css/custom.min.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{asset('/css/dark-mode.css')}}" rel="stylesheet" type="text/css" />

    <style>
        /* Mejoras visuales personalizadas */
        body {
            background-color: #efeffd; /* Fondo suave para que resalte la tarjeta blanca */
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .auth-card {
            border: none;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08) !important;
        }
        .left-panel {
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
            border-top-left-radius: 1.5rem;
            border-bottom-left-radius: 1.5rem;
        }
        /* Ajuste responsivo de los bordes redondeados */
        @media (max-width: 991.98px) {
            .left-panel {
                border-bottom-left-radius: 0;
                border-top-right-radius: 1.5rem;
            }
        }
        /* Ajustes para el botón de mostrar contraseña en Floating Labels */
        .password-addon {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 1rem;
            z-index: 5;
        }
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label {
            color: var(--vz-primary);
            font-weight: 500;
        }
    </style>

</head>

<body>

<div class="auth-page-wrapper w-100">
    <div class="auth-page-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10 col-lg-8 col-xl-9">
                    <div class="card auth-card overflow-hidden">
                        <div class="row g-0 h-100">

                            <!-- LADO IZQUIERDO -->
                            <div class="col-lg-6 left-panel d-flex align-items-center justify-content-center border-end border-light">
                                <div class="p-4 p-lg-5 text-center">
                                    <a href="/" class="d-inline-block auth-logo mb-4">
                                        <img loading="lazy" src="{{asset('/images/logos/log_empresa.png')}}" alt="Logo Empresa" height="110" class="img-fluid drop-shadow">
                                    </a>
                                    <h4 class="text-primary fw-bold mb-1">Sistema de Facturación</h4>
                                    <p class="text-muted fs-15 mb-0">Gestión integral de inventario y ventas</p>
                                </div>
                            </div>

                            <!-- LADO DERECHO (FORMULARIO) -->
                            <div class="col-lg-6 bg-white">
                                <div class="p-4 p-lg-5">
                                    <div class="text-center mt-2 mb-4">
                                        <h5 class="text-primary fs-22">¡Bienvenido!</h5>
                                        <p class="text-muted">Ingrese sus credenciales para continuar.</p>
                                    </div>

                                    <div class="p-2">
                                        <form method="POST" action="{{ url('login') }}">
                                            @csrf

                                            @if($errors->any())
                                                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                                                    <div class="d-flex align-items-center">
                                                        <i class="ri-error-warning-fill fs-20 me-2"></i>
                                                        <strong>Acceso denegado</strong>
                                                    </div>
                                                    <ul class="mb-0 mt-2 ps-3 fs-13">
                                                        @foreach($errors->all() as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                                </div>
                                            @endif

                                            <div class="form-floating mb-4">
                                                <input type="text" required name="username" value="{{ old('username') }}"
                                                       class="form-control" id="username" placeholder="Ingrese su usuario">
                                                <label for="username"><i class="ri-user-3-line align-middle me-1"></i> Usuario</label>
                                            </div>

                                            <div class="form-floating position-relative mb-4">
                                                <input type="password" class="form-control pe-5 password-input"
                                                       placeholder="Ingrese su contraseña" id="password" name="password" required>
                                                <label for="password"><i class="ri-lock-2-line align-middle me-1"></i> Contraseña</label>
                                                <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-addon"
                                                        type="button" id="password-addon">
                                                    <i class="ri-eye-fill fs-18"></i>
                                                </button>
                                            </div>

                                            <div class="mt-4 pt-2">
                                                <button class="btn btn-primary w-100 py-2 fs-15 rounded-3 shadow-sm" id="btn-login" type="submit">
                                                    Ingresar al Sistema
                                                </button>
                                                <button type="button" id="btn-loading"
                                                        class="btn btn-primary btn-load w-100 py-2 rounded-3 d-none" disabled>
                                                        <span class="d-flex align-items-center justify-content-center">
                                                            <span class="spinner-border flex-shrink-0 me-2" role="status" style="width: 1.2rem; height: 1.2rem;">
                                                                <span class="visually-hidden">Cargando...</span>
                                                            </span>
                                                            <span class="flex-grow-0 fs-15">Validando credenciales...</span>
                                                        </span>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{asset('/js/libs/bootstrap.bundle.min.js')}}"></script>
<script src="{{asset('/js/libs/simplebar.min.js')}}"></script>
<script src="{{asset('/js/libs/waves.min.js')}}"></script>
<script src="{{asset('/js/libs/feather.min.js')}}"></script>
<script src="{{asset('/js/lord-icon-2.1.0.js')}}"></script>
<script src="{{asset('/js/plugins.js')}}"></script>

<script>
    document.querySelector('form').addEventListener('submit', function (e) {
        if (this.checkValidity()) {
            document.getElementById('btn-login').classList.add('d-none');
            document.getElementById('btn-loading').classList.remove('d-none');
        }
    });
</script>

<script src="{{asset('/js/password-addon.init.js')}}"></script>
</body>
</html>
