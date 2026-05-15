
<!DOCTYPE html>
<html lang="es" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg">

<head>
    <meta charset="utf-8" />
    <title>Actualizar Contraseña | {{ config("app.name") }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Layout config Js -->
    <script src="{{asset("/js/layout.js")}}"></script>
    <!-- Bootstrap Css -->
    <link href="{{asset("/css/bootstrap.min.css")}}" rel="stylesheet" type="text/css" />
    <!-- Icons Css -->
    <link href="{{asset("/css/icons.min.css")}}" rel="stylesheet" type="text/css" />
    <!-- App Css-->
    <link href="{{asset("/css/app.min.css")}}" rel="stylesheet" type="text/css" />
    <!-- custom Css-->
    <link href="{{asset("/css/custom.min.css")}}" rel="stylesheet" type="text/css" />

</head>

<body>

<div class="auth-page-wrapper pt-5">
    <div class="auth-one-bg-position auth-one-bg" id="auth-particles">
        <div class="bg-overlay"></div>
        <div class="shape">
            <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1440 120">
                <path d="M 0,36 C 144,53.6 432,123.2 720,124 C 1008,124.8 1296,56.8 1440,40 L 1440,140 L 0,140 z"></path>
            </svg>
        </div>
    </div>

    <div class="auth-page-content">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="text-center mt-sm-5 mb-4 text-white-50">
                        <div>
                            <a href="javascript:void(0)" class="d-inline-block auth-logo">
                                <livewire:app-config :show="['logo']" height="80"/>
                            </a>
                        </div>
                        <p class="mt-3 fs-15 fw-medium text-uppercase tracking-wider">{{ config("app.name")  }}</p>
                    </div>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="card mt-4">
                        <div class="card-body p-4">
                            <div class="text-center mt-2">
                                <div class="avatar-lg mx-auto">
                                    <div class="avatar-title bg-light text-warning display-4 rounded-circle">
                                        <i class="ri-shield-user-line"></i>
                                    </div>
                                </div>
                                <h5 class="text-primary mt-4">Actualización Requerida</h5>
                                <p class="text-muted">Debe establecer una nueva contraseña de seguridad.</p>

                                <div class="alert alert-borderless alert-info text-start mb-2 mx-2" role="alert">
                                    <i class="ri-information-line me-2 align-middle fs-16"></i>
                                    <small>Establezca una clave fuerte para proteger su cuenta.</small>
                                </div>
                            </div>

                            @if($errors->any())
                                <div class="alert alert-danger border-0 mb-4" role="alert">
                                    <ul class="mb-0 small">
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

                                    <div class="mb-3">
                                        <div class="form-floating position-relative auth-pass-inputgroup">
                                            <input type="password" class="form-control pe-5 @error('current_password') is-invalid @enderror"
                                                   placeholder="Ingrese clave actual" id="current_password" name="current_password" required>
                                            <label for="current_password">Contraseña Actual / Temporal</label>
                                            <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-toggle-btn"
                                                    type="button" onclick="togglePassword('current_password')">
                                                <i class="ri-eye-fill align-middle fs-18" id="icon-current_password"></i>
                                            </button>
                                            @error('current_password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <hr class="my-4 text-muted opacity-25">

                                    <div class="mb-3">
                                        <div class="form-floating position-relative auth-pass-inputgroup">
                                            <input type="password" class="form-control pe-5" placeholder="Mínimo 8 caracteres"
                                                   id="password" name="password" required oninput="handlePasswordInput()">
                                            <label for="password">Nueva Contraseña</label>
                                            <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-toggle-btn"
                                                    type="button" onclick="togglePassword('password')">
                                                <i class="ri-eye-fill align-middle fs-18" id="icon-password"></i>
                                            </button>
                                        </div>
                                        <div class="mt-2">
                                            <div class="progress password-strength-bar bg-light">
                                                <div id="strength-bar" class="progress-bar" role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <p id="strength-text" class="fs-11 text-muted mt-2 mb-0 text-uppercase fw-semibold">Seguridad: No definida</p>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <div class="form-floating position-relative auth-pass-inputgroup">
                                            <input type="password" class="form-control pe-5" placeholder="Repita su nueva clave"
                                                   id="password_confirmation" name="password_confirmation" required oninput="validateMatch()">
                                            <label for="password_confirmation">Confirmar Nueva Contraseña</label>
                                            <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-toggle-btn"
                                                    type="button" onclick="togglePassword('password_confirmation')">
                                                <i class="ri-eye-fill align-middle fs-18" id="icon-password_confirmation"></i>
                                            </button>
                                        </div>
                                        <div id="match-error" class="text-danger fs-12 mt-1 d-none fw-medium">
                                            <i class="ri-close-circle-fill me-1"></i> Las contraseñas no coinciden.
                                        </div>
                                        <div id="match-success" class="text-success fs-12 mt-1 d-none fw-medium">
                                            <i class="ri-checkbox-circle-fill me-1"></i> Las contraseñas coinciden.
                                        </div>
                                    </div>

                                    <div class="mt-4">
                                        <button class="btn btn-success w-100 btn-label fw-bold" type="submit" id="btn-submit">
                                            <i class="ri-save-3-line label-icon align-middle fs-16 me-2"></i> ACTUALIZAR CONTRASEÑA
                                        </button>

                                        <button type="button" id="btn-loading" class="btn btn-success w-100 d-none" disabled>
                                            <span class="spinner-border spinner-border-sm me-1" role="status"></span> Procesando...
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

    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="text-center">
                        <p class="mb-0 text-muted">&copy; <script>document.write(new Date().getFullYear())</script> {{ config("app.name") }}. Creado con <i class="mdi mdi-heart text-danger"></i></p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</div>

<!-- JAVASCRIPT -->
<script src="{{asset("/js/libs/bootstrap.bundle.min.js")}}"></script>
<script src="{{asset("/js/libs/simplebar.min.js")}}"></script>
<script src="{{asset("/js/libs/waves.min.js")}}"></script>
<script src="{{asset("/js/libs/feather.min.js")}}"></script>
<script src="{{asset("/js/lord-icon-2.1.0.js")}}"></script>
<script src="{{asset("/js/plugins.js")}}"></script>

<!-- particles js -->
<script src="{{asset("/js/libs/particles.js")}}"></script>
<!-- particles app js -->
<script src="{{asset("/js/particles.app.js")}}"></script>
<!-- password-addon init -->
<script src="{{asset("/js/password-addon.init.js")}}"></script>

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

        let res = states[s] || states[0];
        bar.style.width = res.w;
        bar.classList.add(res.c);
        text.innerText = "Seguridad: " + res.t;
        text.className = "fs-11 mt-2 mb-0 text-uppercase fw-semibold " + res.c.replace('bg-', 'text-');
    }

    document.getElementById('form-update-pass').addEventListener('submit', function (e) {
        if (passwordInput.value !== confirmInput.value) {
            e.preventDefault();
            return false;
        }
        submitBtn.classList.add('d-none');
        document.getElementById('btn-loading').classList.remove('d-none');
    });
</script>
</body>
</html>
