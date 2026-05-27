<x-app-layout>
    <x-page-title title="Perfil de usuario" breadcrumb="Perfil de usuario"
                  breadcrumb_action="Perfil de usuario"/>

    @if(session('status'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="ri-shield-check-fill me-2 fs-18"></i>
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <section>
        <!-- Cabecera del Perfil (Cover) -->
        <div class="position-relative mx-n4 mt-n4">
            <div class="profile-wid-bg profile-setting-img">
                <!-- Puedes usar una imagen de fondo o un color sólido de Velzon -->
                <img src="{{ asset('images/profile-bg.jpg') }}" class="profile-wid-img" alt="" style="height: 260px; width: 100%; object-fit: cover;">
                <div class="overlay-content">
                    <div class="text-end p-3">
                        <div class="p-0 ms-auto rounded-circle profile-photo-edit">
                            <input id="profile-foreground-img-file-input" type="file" class="profile-foreground-img-file-input">
                            <label for="profile-foreground-img-file-input" class="profile-photo-edit btn btn-light">
                                <i class="ri-image-edit-line align-bottom me-1"></i> Cambiar Portada
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- TARJETA LATERAL: Info del Usuario -->
            <div class="col-xxl-3">
                <div class="card mt-n5">
                    <div class="card-body p-4">
                        <div class="text-center">
                            <div class="profile-user position-relative d-inline-block mx-auto mb-4">
                                <!-- Círculo con Iniciales o Avatar -->
                                <div class="avatar-xl">
                            <span class="avatar-title bg-soft-{{ Auth::user()->avatar_color ?? 'primary' }} rounded-circle text-{{ Auth::user()->avatar_color ?? 'primary' }} border border-{{ Auth::user()->avatar_color ?? 'primary' }} border-opacity-10 shadow-sm fw-bold fs-1">
                                {{ Auth::user()->initials ?? 'US' }}
                            </span>
                                </div>
                                <div class="avatar-xs p-0 rounded-circle profile-photo-edit">
                                    <input id="profile-img-file-input" type="file" class="profile-img-file-input">
                                    <label for="profile-img-file-input" class="profile-photo-edit avatar-xs">
                                <span class="avatar-title rounded-circle bg-light text-body shadow">
                                    <i class="ri-camera-fill"></i>
                                </span>
                                    </label>
                                </div>
                            </div>
                            <h5 class="fs-16 mb-1 text-uppercase">{{ Auth::user()->nombre }}</h5>
                            <p class="text-muted mb-0">{{ Auth::user()->login_user }}</p>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta de Estado de Cuenta (Opcional) -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-4">
                            <div class="flex-grow-1">
                                <h5 class="card-title mb-0">Estado de la Cuenta</h5>
                            </div>
                        </div>
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <span class="fw-medium">Estado:</span>
                            <span class="badge bg-success-subtle text-success fs-12">Activo</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-medium">Rol:</span>
                            <span class="badge bg-info-subtle text-info fs-12">Administrador</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- FIN TARJETA LATERAL -->

            <!-- PANEL PRINCIPAL: Pestañas -->
            <div class="col-xxl-9">
                <div class="card mt-xxl-n5">
                    <div class="card-header">
                        <ul class="nav nav-tabs-custom rounded card-header-tabs border-bottom-0" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#personalDetails" role="tab">
                                    <i class="ri-file-user-line align-middle me-1"></i> Información Personal
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#changePassword" role="tab">
                                    <i class="ri-lock-line align-middle me-1"></i> Cambiar Contraseña
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-4">
                        <div class="tab-content">

                            <!-- PESTAÑA 1: DATOS PERSONALES -->
                            <div class="tab-pane active" id="personalDetails" role="tabpanel">
                                <form action="" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label for="nombre_input" class="form-label">Nombre Completo</label>
                                                <input type="text" class="form-control" id="nombre_input" name="nombre"
                                                       value="{{ Auth::user()->nombre }}"
                                                       data-valid="El nombre" onkeyup="validateField(this, 3)">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label for="login_user_input" class="form-label">Usuario (Login)</label>
                                                <input type="text" class="form-control" id="login_user_input" name="login_user"
                                                       value="{{ Auth::user()->login_user }}" readonly
                                                       style="background-color: #f3f6f9;">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label for="email_input" class="form-label">Correo Electrónico</label>
                                                <input type="email" class="form-control" id="email_input" name="email"
                                                       value="{{ Auth::user()->email ?? '' }}"
                                                       data-valid="El correo" onkeyup="validateField(this)">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label for="telefono_input" class="form-label">Teléfono</label>
                                                <input type="text" class="form-control" id="telefono_input" name="telefono"
                                                       value="{{ Auth::user()->telefono ?? '' }}">
                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-3">
                                            <div class="text-end">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="ri-save-line align-middle me-1"></i> Guardar Cambios
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <!-- FIN PESTAÑA 1 -->

                            <!-- PESTAÑA 2: CONTRASEÑA -->
                            <div class="tab-pane" id="changePassword" role="tabpanel">
                                <form action="" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <!-- Alerta de recomendación de Velzon -->
                                    <div class="alert alert-borderless alert-warning text-center mb-4 mx-2" role="alert">
                                        Tu contraseña debe contener al menos 8 caracteres, incluyendo letras, números y símbolos.
                                    </div>

                                    <div class="row g-2 justify-content-center">
                                        <div class="col-lg-8">
                                            <div class="mb-3">
                                                <label for="current_password" class="form-label">Contraseña Actual</label>
                                                <input type="password" class="form-control" id="current_password" name="current_password"
                                                       placeholder="Ingresa tu contraseña actual"
                                                       data-valid="La contraseña actual" onkeyup="validateField(this)">
                                            </div>
                                        </div>

                                        <div class="col-lg-8">
                                            <div class="mb-3">
                                                <label for="password_input" class="form-label">Nueva Contraseña</label>
                                                <div class="position-relative auth-pass-inputgroup">
                                                    <input type="password" class="form-control pe-5" id="password_input" name="password"
                                                           placeholder="Ingresa la nueva contraseña"
                                                           data-valid="La nueva contraseña" onkeyup="validateField(this, 8)">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-8">
                                            <div class="mb-3">
                                                <label for="confirm_pass_input" class="form-label">Confirmar Contraseña</label>
                                                <input type="password" class="form-control" id="confirm_pass_input" name="password_confirmation"
                                                       placeholder="Confirma la nueva contraseña"
                                                       data-valid="La confirmación" onkeyup="validateField(this)">
                                            </div>
                                        </div>

                                        <div class="col-lg-8 mt-3">
                                            <div class="text-end">
                                                <button type="button" class="btn btn-soft-danger me-2">Cancelar</button>
                                                <button type="submit" class="btn btn-success">
                                                    <i class="ri-lock-password-line align-middle me-1"></i> Actualizar Contraseña
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <!-- FIN PESTAÑA 2 -->

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
