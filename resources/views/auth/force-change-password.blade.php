<!doctype html>
<html lang="es" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg"
      data-sidebar-image="none" data-preloader="disable" data-bs-theme="light" data-layout-width="fluid"
      data-layout-position="fixed" data-layout-style="default" data-sidebar-visibility="show">
<head>

    <meta charset="utf-8" />
    <title>Actualizar Contraseña | {{ config("app.name", "Sistema de Facturación") }}</title>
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
        /* Mejoras visuales personalizadas unificadas con el Login */
        body {
            background-color: #f3f3f9;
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
        @media (max-width: 991.98px) {
            .left-panel {
                border-bottom-left-radius: 0;
                border-top-right-radius: 1.5rem;
            }
        }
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
        /* Ajuste para el borde inferior si la contraseña no coincide */
        .is-invalid-match {
            border-color: var(--vz-danger) !important;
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

                            <div class="col-lg-6 left-panel d-flex align-items-center justify-content-center border-end border-light">
                                <div class="p-4 p-lg-5 text-center">
                                    <a href="/" class="d-inline-block auth-logo mb-4">
                                        <img loading="lazy" src="{{asset('/images/logos/log_empresa.png')}}" alt="Logo Empresa" height="110" class="img-fluid drop-shadow">
                                    </a>
                                    <h4 class="text-primary fw-bold mb-1">{{ config("app.name", "Sistema de Facturación") }}</h4>
                                    <p class="text-muted fs-15 mb-0">Gestión de Seguridad de Cuenta</p>
                                </div>
                            </div>

                            <div class="col-lg-6 bg-white">
                                <div class="p-4 p-lg-5">

                                    <div class="text-center mt-2 mb-4">
                                        <div class="avatar-md mx-auto mb-3">
                                            <div class="avatar-title bg-primary-subtle text-primary display-5 rounded-circle shadow-sm">
                                                <i class="ri-shield-keyhole-line"></i>
                                            </div>
                                        </div>
                                        <h5 class="text-primary fs-20">Actualización Requerida</h5>
                                        <p class="text-muted mb-3">Debe establecer una nueva contraseña de seguridad.</p>

                                        <div class="alert alert-borderless alert-info bg-info-subtle text-start mb-0 fs-13" role="alert">
                                            <i class="ri-information-line me-2 align-middle fs-16 text-info"></i>
                                            Establezca una clave fuerte para proteger su cuenta.
                                        </div>
                                    </div>

                                    @if($errors->any())
                                        <div class="alert alert-danger border-0 mb-4 shadow-sm" role="alert">
                                            <ul class="mb-0 small ps-3">
                                                @foreach($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <div class="p-2">
                                        <form method="POST" action="{{ route('password.update.custom') }}" id="form-update-pass">
                                            @csrf
                                            @method('PUT')

                                            <div class="form-floating position-relative mb-4">
                                                <input type="password" class="form-control pe-5 @error('current_password') is-invalid @enderror"
                                                       placeholder="Ingrese clave actual" id="current_password" name="current_password" required>
                                                <label for="current_password"><i class="ri-lock-unlock-line align-middle me-1"></i> Contraseña Actual / Temporal</label>
                                                <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-addon"
                                                        type="button" onclick="togglePassword('current_password')">
                                                    <i class="ri-eye-fill fs-18" id="icon-current_password"></i>
                                                </button>
                                                @error('current_password')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="position-relative mb-4">
                                                <hr class="text-muted opacity-25">
                                            </div>

                                            <div class="mb-4">
                                                <div class="form-floating position-relative">
                                                    <input type="password" class="form-control pe-5" placeholder="Mínimo 8 caracteres"
                                                           id="password" name="password" required oninput="handlePasswordInput()">
                                                    <label for="password"><i class="ri-lock-password-line align-middle me-1"></i> Nueva Contraseña</label>
                                                    <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-addon"
                                                            type="button" onclick="togglePassword('password')">
                                                        <i class="ri-eye-fill fs-18" id="icon-password"></i>
                                                    </button>
                                                </div>
                                                <div class="mt-2 px-1">
                                                    <div class="progress password-strength-bar bg-light" style="height: 6px;">
                                                        <div id="strength-bar" class="progress-bar rounded" role="progressbar" style="width: 0%"></div>
                                                    </div>
                                                    <p id="strength-text" class="fs-11 text-muted mt-2 mb-0 text-uppercase fw-semibold">Seguridad: No definida</p>
                                                </div>
                                            </div>

                                            <div class="mb-4">
                                                <div class="form-floating position-relative">
                                                    <input type="password" class="form-control pe-5" placeholder="Repita su nueva clave"
                                                           id="password_confirmation" name="password_confirmation" required oninput="validateMatch()">
                                                    <label for="password_confirmation"><i class="ri-checkbox-circle-line align-middle me-1"></i> Confirmar Contraseña</label>
                                                    <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-addon"
                                                            type="button" onclick="togglePassword('password_confirmation')">
                                                        <i class="ri-eye-fill fs-18" id="icon-password_confirmation"></i>
                                                    </button>
                                                </div>
                                                <div id="match-error" class="text-danger fs-12 mt-2 d-none fw-medium px-1">
                                                    <i class="ri-close-circle-fill me-1 align-middle"></i> Las contraseñas no coinciden.
                                                </div>
                                                <div id="match-success" class="text-success fs-12 mt-2 d-none fw-medium px-1">
                                                    <i class="ri-checkbox-circle-fill me-1 align-middle"></i> Las contraseñas coinciden.
                                                </div>
                                            </div>

                                            <div class="mt-4 pt-2">
                                                <button class="btn btn-primary w-100 py-2 fs-15 shadow-sm rounded-3 fw-medium" type="submit" id="btn-submit">
                                                    Actualizar Contraseña
                                                </button>
                                                <button type="button" id="btn-loading" class="btn btn-primary w-100 py-2 rounded-3 d-none" disabled>
                                                    <span class="d-flex align-items-center justify-content-center">
                                                        <span class="spinner-border flex-shrink-0 me-2" role="status" style="width: 1.2rem; height: 1.2rem;"></span>
                                                        <span class="flex-grow-0 fs-15">Procesando...</span>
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
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirmation');
    const submitBtn = document.getElementById('btn-submit');
    const matchError = document.getElementById('match-error');
    const matchSuccess = document.getElementById('match-success');

    function togglePassword(id) {
        const input = document.getElementById(id);
        const icon = document.getElementById('icon-' + id);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.replace('ri-eye-fill', 'ri-eye-off-fill');
        } else {
            input.type = "password";
            icon.classList.replace('ri-eye-off-fill', 'ri-eye-fill');
        }
    }

    function validateMatch() {
        const val1 = passwordInput.value;
        const val2 = confirmInput.value;

        if (val2.length > 0 && val1 !== val2) {
            confirmInput.classList.add('is-invalid-match');
            matchError.classList.remove('d-none');
            matchSuccess.classList.add('d-none');
            return false;
        } else if (val2.length > 0 && val1 === val2) {
            confirmInput.classList.remove('is-invalid-match');
            matchError.classList.add('d-none');
            matchSuccess.classList.remove('d-none');
            return true;
        } else {
            confirmInput.classList.remove('is-invalid-match');
            matchError.classList.add('d-none');
            matchSuccess.classList.add('d-none');
        }
        return false;
    }

    function handlePasswordInput() {
        checkStrength(passwordInput.value);
        if (confirmInput.value.length > 0) validateMatch();
    }

    function checkStrength(p) {
        let s = 0;
        if (p.length >= 8) s++;
        if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
        if (/[0-9]/.test(p)) s++;
        if (/[^A-Za-z0-9]/.test(p)) s++;

        const bar = document.getElementById('strength-bar');
        const text = document.getElementById('strength-text');

        bar.classList.remove('bg-danger', 'bg-warning', 'bg-info', 'bg-success');

        const states = [
            {w: '10%', c: 'bg-danger', t: 'Muy Débil'},
            {w: '25%', c: 'bg-danger', t: 'Débil'},
            {w: '50%', c: 'bg-warning', t: 'Media'},
            {w: '75%', c: 'bg-info', t: 'Fuerte'},
            {w: '100%', c: 'bg-success', t: 'Excelente'}
        ];

        // Si el input está vacío, resetear la barra
        if(p.length === 0) {
            bar.style.width = '0%';
            text.innerText = "Seguridad: No definida";
            text.className = "fs-11 text-muted mt-2 mb-0 text-uppercase fw-semibold";
            return;
        }

        let res = states[s] || states[0];
        bar.style.width = res.w;
        bar.classList.add(res.c);
        text.innerText = "Seguridad: " + res.t;
        text.className = "fs-11 mt-2 mb-0 text-uppercase fw-semibold " + res.c.replace('bg-', 'text-');
    }

    document.getElementById('form-update-pass').addEventListener('submit', function (e) {
        if (passwordInput.value !== confirmInput.value) {
            e.preventDefault();
            validateMatch(); // Forzar visualización de error si envían sin coincidir
            return false;
        }
        submitBtn.classList.add('d-none');
        document.getElementById('btn-loading').classList.remove('d-none');
    });
</script>
</body>
</html>
