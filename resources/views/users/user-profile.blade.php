<x-app-layout>
    <x-page-title title="Perfil de usuario" breadcrumb="Perfil de usuario"
                  breadcrumb_action="Perfil de usuario"/>

    <section class="mt-3">
        <div class="row">
            <div class="col-xxl-3 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <div class="text-center">
                            <div class="avatar-xl mx-auto mb-3">
                                <span class="avatar-title bg-soft-{{ Auth::user()->avatar_color ?? 'primary' }} rounded-circle text-{{ Auth::user()->avatar_color ?? 'primary' }} border border-{{ Auth::user()->avatar_color ?? 'primary' }} border-opacity-10 shadow-sm fw-bold fs-1">
                                    {{ Auth::user()->initials ?? 'US' }}
                                </span>
                            </div>
                            <h5 class="fs-15 mb-1 text-uppercase fw-bold text-dark">{{ Auth::user()->nombre }}</h5>
                            <p class="text-muted mb-0 fs-13"><i class="ri-user-shared-line align-middle me-1"></i>{{ Auth::user()->login_user }}</p>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-3">
                        <h6 class="text-muted text-uppercase fw-semibold mb-3 fs-11">Estado de la Cuenta</h6>
                        <div class="mb-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fs-13">Estatus:</span>
                            <span class="badge bg-success-subtle text-success px-2 py-1 fs-11">Activo</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fs-13">Rol asignado:</span>
                            <span class="badge bg-info-subtle text-info px-2 py-1 fs-11">Administrador</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xxl-9 col-lg-8">

                @if(session('status'))
                    <div class="alert alert-success alert-borderless shadow-sm mb-3 fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="ri-shield-check-fill me-2 fs-18 text-success"></i>
                            <div class="flex-grow-1 text-dark fs-13 fw-medium">
                                {{ session('status') }}
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-borderless shadow-sm mb-3 fade show" role="alert">
                        <div class="d-flex">
                            <i class="ri-error-warning-fill me-2 fs-18 text-danger"></i>
                            <div class="flex-grow-1 text-dark fs-13">
                                <span class="fw-bold d-block mb-1">Por favor corrige los siguientes errores:</span>
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-header border-bottom bg-white p-0">
                        <ul class="nav nav-tabs-custom rounded-top card-header-tabs border-bottom-0 m-0" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active py-3" data-bs-toggle="tab" href="#personalDetails" role="tab">
                                    <i class="ri-file-user-line align-middle me-1"></i> Información Personal
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-3" data-bs-toggle="tab" href="#changePassword" role="tab">
                                    <i class="ri-lock-line align-middle me-1"></i> Cambiar Contraseña
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-4 bg-white rounded-bottom">
                        <div class="tab-content">

                            <div class="tab-pane active" id="personalDetails" role="tabpanel">
                                <form action="" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div>
                                                <label for="nombre_input" class="form-label fw-semibold text-dark fs-13">Nombre Completo</label>
                                                <input type="text" class="form-control" id="nombre_input" name="nombre"
                                                       value="{{ Auth::user()->nombre }}"
                                                       data-valid="El nombre" onkeyup="validateField(this, 3)">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div>
                                                <label for="login_user_input" class="form-label fw-semibold text-dark fs-13">Usuario (Login)</label>
                                                <input type="text" class="form-control text-muted" id="login_user_input" name="login_user"
                                                       value="{{ Auth::user()->login_user }}" readonly
                                                       style="background-color: #f3f6f9; cursor: not-allowed;">
                                            </div>
                                        </div>

                                        <!--<div class="col-12 mt-4">
                                            <div class="text-end">
                                                <button type="submit" class="btn btn-primary px-4">
                                                    <i class="ri-save-line align-middle me-1 fs-14"></i> Guardar Cambios
                                                </button>
                                            </div>
                                        </div>-->
                                    </div>
                                </form>
                            </div>
                            <div class="tab-pane" id="changePassword" role="tabpanel">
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
    </section>

    @push('scripts')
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
    @endpush
</x-app-layout>
