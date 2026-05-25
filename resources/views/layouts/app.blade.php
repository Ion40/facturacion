<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-layout="vertical" data-topbar="light"
      data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable"
      data-bs-theme="light" data-layout-width="fluid" data-layout-position="fixed" data-layout-style="default"
      data-sidebar-visibility="show">


<head>
    <meta charset="utf-8"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>{{ config('app.name', 'Laravel') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- App favicon -->
    <link rel="shortcut icon" href="{{asset('/images/logos/log_empresa.png') }}">

    <!--Swiper slider css-->
    <link href="{{asset("/css/swiper-bundle.min.css")}}" rel="stylesheet" type="text/css"/>


    <!-- dropzone css -->
    <link href="{{asset("/css/dropzone.css")}}" rel="stylesheet" type="text/css"/>

    <!-- Bootstrap Css -->
    <link href="{{asset("/css/bootstrap.min.css")}}" rel="stylesheet" type="text/css"/>
    <!-- Icons Css -->
    <link href="{{asset("/css/icons.min.css")}}" rel="stylesheet" type="text/css"/>
    <!-- App Css-->
    <link href="{{asset("/css/app.min.css")}}" rel="stylesheet" type="text/css"/>
    <!-- custom Css-->
    <link href="{{asset("/css/custom.min.css")}}" rel="stylesheet" type="text/css"/>

    <!-- SweetAlert2 -->
    <link href="{{asset("/css/sweetalert2.min.css")}}" rel="stylesheet" type="text/css"/>
    <link href="{{asset("/css/libs/select2/select2.min.css")}}" rel="stylesheet" type="text/css"/>
    <link href="{{asset("/css/libs/select2/select2-bootstrap-5-theme.min.css")}}" rel="stylesheet" type="text/css"/>
    <link href="{{asset("/css/dataTables.bootstrap5.min.css")}}" rel="stylesheet" type="text/css"/>

    <style>
        /* Estilos para el Skeleton en Sidebar Dark */
        .skeleton-icon {
            width: 1.5rem;
            height: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 0.3rem;
            margin-right: 10px;
            display: inline-block;
            vertical-align: middle;
        }

        .skeleton-text {
            width: 60%;
            height: 0.8rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 0.2rem;
            display: inline-block;
            vertical-align: middle;
        }

        /* Animación Shimmer */
        .shimmer {
            position: relative;
            overflow: hidden;
        }

        .shimmer::after {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            transform: translateX(-100%);
            background-image: linear-gradient(
                90deg,
                rgba(255, 255, 255, 0) 0,
                rgba(255, 255, 255, 0.05) 20%,
                rgba(255, 255, 255, 0.1) 60%,
                rgba(255, 255, 255, 0)
            );
            animation: shimmer-effect 2s infinite;
        }

        @keyframes shimmer-effect {
            100% {
                transform: translateX(100%);
            }
        }
    </style>

</head>

<body>
<div id="layout-wrapper">
    <header id="page-topbar">
        <div class="layout-width">
            <div class="navbar-header">
                <div class="d-flex">
                    <!-- LOGO -->
                    <div class="navbar-brand-box horizontal-logo">
                        <a href="index.html" class="logo logo-dark">
                                <span class="logo-sm">

                                </span>
                            <span class="logo-lg">

                                </span>
                        </a>

                        <a href="index.html" class="logo logo-light">
                                <span class="logo-sm">

                                </span>
                            <span class="logo-lg">

                                </span>
                        </a>
                    </div>

                    <button type="button"
                            class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger"
                            id="topnav-hamburger-icon">
                            <span class="hamburger-icon">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                    </button>


                </div>

                <div class="d-flex align-items-center">

                    <div class="dropdown d-md-none topbar-head-dropdown header-item">
                        <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle"
                                id="page-header-search-dropdown" data-bs-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                            <i class="bx bx-search fs-22"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0"
                             aria-labelledby="page-header-search-dropdown">
                            <form class="p-3">
                                <div class="form-group m-0">
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Search ..."
                                               aria-label="Recipient's username">
                                        <button class="btn btn-primary" type="submit"><i
                                                class="mdi mdi-magnify"></i></button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="ms-1 header-item d-none d-sm-flex">
                        <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle"
                                data-toggle="fullscreen">
                            <i class='bx bx-fullscreen fs-22'></i>
                        </button>
                    </div>

                    <div class="ms-1 header-item d-none d-sm-flex">
                        <button type="button"
                                class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle light-dark-mode">
                            <i class='bx bx-moon fs-22'></i>
                        </button>
                    </div>

                    <div class="dropdown ms-sm-3 header-item topbar-user">
                        <button type="button" class="btn" id="page-header-user-dropdown" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <div class="avatar-sm mx-auto">
                                        <span class="avatar-title bg-soft-{{ Auth::user()->avatar_color }} rounded-circle
                                        fw-bold border border-{{ Auth::user()->avatar_color }} border-opacity-10 shadow-sm rounded-circle fw-bold fs-4">{{ Auth::user()->initials }}</span>
                                    </div>
                                    <span class="text-start ms-xl-2">
                                        <span
                                            class="d-none d-xl-inline-block ms-1 fw-medium user-name-text text-uppercase">{{ Auth::user()->nombre }}</span>
                                        <span class="d-none d-xl-block ms-1 fs-12 user-name-sub-text text-uppercase">
                                            Area
                                    </span>
                                </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <!-- item-->
                            <h6 class="dropdown-header">Bienvenido {{ Auth::user()->username }}!</h6>
                            <a class="dropdown-item" href="pages-profile.html"><i
                                    class="mdi mdi-account-circle text-muted fs-16 align-middle me-1"></i> <span
                                    class="align-middle">Profile</span></a>
                            <a class="dropdown-item" href="apps-chat.html"><i
                                    class="mdi mdi-message-text-outline text-muted fs-16 align-middle me-1"></i>
                                <span class="align-middle">Messages</span></a>
                            <a class="dropdown-item" href="apps-tasks-kanban.html"><i
                                    class="mdi mdi-calendar-check-outline text-muted fs-16 align-middle me-1"></i>
                                <span class="align-middle">Taskboard</span></a>
                            <a class="dropdown-item" href="pages-faqs.html"><i
                                    class="mdi mdi-lifebuoy text-muted fs-16 align-middle me-1"></i> <span
                                    class="align-middle">Help</span></a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="pages-profile.html"><i
                                    class="mdi mdi-wallet text-muted fs-16 align-middle me-1"></i> <span
                                    class="align-middle">Balance : <b>$5971.67</b></span></a>
                            <a class="dropdown-item" href="pages-profile-settings.html"><span
                                    class="badge bg-success-subtle text-success mt-1 float-end">New</span><i
                                    class="mdi mdi-cog-outline text-muted fs-16 align-middle me-1"></i> <span
                                    class="align-middle">Settings</span></a>
                            <a class="dropdown-item" href="auth-lockscreen-basic.html"><i
                                    class="mdi mdi-lock text-muted fs-16 align-middle me-1"></i> <span
                                    class="align-middle">Lock screen</span></a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <a class="dropdown-item" href="{{route('logout')}}" target="_blank"
                                   onclick="event.preventDefault(); this.closest('form').submit();">
                                    <i class="mdi mdi-logout text-muted fs-16 align-middle me-1"></i>
                                    <span class="align-middle" data-key="t-logout">Cerrar Sesión</span>
                                </a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- removeNotificationModal -->
    <div id="removeNotificationModal" class="modal fade zoomIn" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                            id="NotificationModalbtn-close"></button>
                </div>
                <div class="modal-body">
                    <div class="mt-2 text-center">
                        <lord-icon src="https://cdn.lordicon.com/gsqxdxog.json" trigger="loop"
                                   colors="primary:#f7b84b,secondary:#f06548"
                                   style="width:100px;height:100px"></lord-icon>
                        <div class="mt-4 pt-2 fs-15 mx-4 mx-sm-5">
                            <h4>Are you sure ?</h4>
                            <p class="text-muted mx-4 mb-0">Are you sure you want to remove this Notification ?</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-center mt-4 mb-2">
                        <button type="button" class="btn w-sm btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn w-sm btn-danger" id="delete-notification">Yes, Delete
                            It!
                        </button>
                    </div>
                </div>

            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->
    <!-- ========== App Menu ========== -->
    <div class="app-menu navbar-menu">
        <!-- LOGO -->
        <div class="navbar-brand-box mb-2 mt-2">
            <!-- Dark Logo-->
            <a href="index.html" class="logo logo-dark">
                    <span class="logo-sm">
                        <img loading="lazy" id="menu-logo" src="{{ asset("images/logos/log_empresa.png") }}" class=""
                             width="50">
                    </span>
                <span class="logo-lg">
                        <img loading="lazy" id="menu-logo" src="{{ asset("images/logos/log_empresa.png") }}" class=""
                             width="50">
                    </span>
            </a>
            <!-- Light Logo-->
            <a href="javascript:void(0)" class="logo logo-light">
                    <span class="logo-sm">
                        <img loading="lazy" id="menu-logo" src="{{ asset("images/logos/log_empresa.png") }}" class="" width="60">
                    </span>
                <span class="logo-lg">
                        <img loading="lazy" id="menu-logo" src="{{ asset("images/logos/log_empresa.png") }}" class=""
                             width="200">
                    </span>
            </a>
            <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover"
                    id="vertical-hover">
                <i class="ri-record-circle-line"></i>
            </button>
        </div>

        <div id="scrollbar">
            <div class="container-fluid">

                <div id="two-column-menu">
                </div>
                <ul class="navbar-nav" id="navbar-nav">
                    <!--<li class="nav-item">
                        <a class="nav-link menu-link" href="#menu-primer" data-bs-toggle="collapse" role="button">
                            <i class="ri-calendar-todo-fill"></i>
                            <span>Primer</span>
                        </a>
                        <div class="collapse menu-dropdown" id="menu-primer">
                            <ul class="nav nav-sm flex-column">
                                <li class="nav-item">
                                    <a href="javascript:void(0)" class="nav-link">Submenu 1</a>
                                </li>
                                <li class="nav-item">
                                    <a href="javascript:void(0)" class="nav-link">Submenu 2</a>
                                </li>
                            </ul>
                        </div>
                    </li>-->
                    <li class="nav-item">
                        <a data-key="t-usuarios" class="nav-link menu-link" href="javascript:void(0);">
                            <i class="ri-user-3-fill"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>
                    <li class="menu-title"><span data-key="t-Productos">Productos</span></li>
                    <li class="nav-item">
                        <a data-key="t-listas-precios" class="nav-link menu-link" href="{{ route('listaPrecio') }}">
                            <i class="ri-price-tag-line"></i>
                            <span>Listas de precios</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a data-key="t-productos" class="nav-link menu-link" href="{{ route('productos') }}">
                            <i class="ri-box-2-fill"></i>
                            <span>Productos</span>
                        </a>
                    </li>
                    <li class="menu-title"><span data-key="t-Facturacion">Facturación</span></li>
                    <li class="nav-item">
                        <a data-key="t-facturacion" class="nav-link menu-link" href="{{ route('ventas') }}">
                            <i class="ri-hand-coin-line"></i>
                            <span>Facturación</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a data-key="t-lista-facturacion" class="nav-link menu-link" href="{{ route('ventas.listaVentas') }}">
                            <i class="ri-shopping-bag-3-line"></i>
                            <span>Lista de Facturas</span>
                        </a>
                    </li>
                    <li class="menu-title"><span data-key="t-Compras">Compras</span></li>
                    <li class="nav-item">
                        <a data-key="t-lista-facturacion" class="nav-link menu-link" href="{{ route('compras') }}">
                            <i class="ri-shopping-cart-line"></i>
                            <span>Registrar Compras</span>
                        </a>
                    </li>
                    <li class="menu-title"><span data-key="t-Arqueo">Arqueo</span></li>
                    <li class="nav-item">
                        <a data-key="t-arqueo-caja" class="nav-link menu-link" href="{{ route('arqueo') }}">
                            <i class="ri-money-cny-box-line"></i>
                            <span>Arqueo</span>
                        </a>
                    </li>
                </ul>
            </div>
            <!-- Sidebar -->
        </div>

        <div class="sidebar-background"></div>
    </div>
    <!-- Left Sidebar End -->
    <div class="vertical-overlay"></div>

    <div class="main-content">

        <div class="page-content">
            <div class="container-fluid">
                {{ $slot }}
            </div>
            <!-- container-fluid -->
        </div>
        <!-- End Page-content -->

        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <script>document.write(new Date().getFullYear())</script>
                        © Velzon.
                    </div>
                    <div class="col-sm-6">
                        <div class="text-sm-end d-none d-sm-block">
                            Design & Develop by Themesbrand
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <div class="vertical-overlay"></div>

</div>


<x-modal id="modal_impresion_factura" title="Previsualización de Impresión (Ticket)" size="md">
    <div class="row justify-content-center">
        <div class="col-12 d-flex flex-column align-items-center">

            <!-- Indicador superior sutil estilo Velzon -->
            <!--<div class="text-center mb-3">
            <span class="badge bg-dark-subtle text-dark fs-11 text-uppercase tracking-wide px-3 py-1.5">
                <i class="ri-eye-line me-1 align-middle"></i> Formato de Cinta Térmica 80mm
            </span>
            </div>-->

            <!-- Contenedor del Papel Térmico con sombra para simular el rollo de papel -->
            <div class="border shadow p-4 bg-white w-100"
                 id="contenedor_ticket_renderizado"
                 style="max-height: 60px; min-height: 450px; max-height: 550px; overflow-y: auto; overflow-x: hidden; border-radius: 4px;">
                <div class="text-center text-muted py-5 font-mono fs-12">
                    <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
                    <br>Generando estructura de impresión...
                </div>
            </div>

        </div>
    </div>

    <!-- Footer del Modal -->
    <x-slot name="footer">
        <div class="d-flex justify-content-end gap-2 w-100">
            <button type="button" class="btn btn-sm btn-light border fw-semibold px-3" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-sm btn-primary shadow-sm px-4 waves-effect waves-light" onclick="ejecutarImpresionFisica()">
                <i class="ri-printer-fill align-middle me-1 fs-14"></i> Imprimir
            </button>
        </div>
    </x-slot>
</x-modal>

<!-- JAVASCRIPT -->

<!-- Layout config Js -->
<script src="{{asset("/js/libs/jquery-3.7.1.min.js")}}"></script>

<script src="{{asset("/js/layout.js")}}"></script>
<script src="{{asset("/js/libs/bootstrap.bundle.min.js")}}"></script>
<script src="{{asset("/js/libs/simplebar.min.js")}}"></script>
<script src="{{asset("/js/libs/waves.min.js")}}"></script>
<script src="{{asset("/js/libs/feather.min.js")}}"></script>
<script src="{{asset("/js/lord-icon-2.1.0.js")}}"></script>
<script src="{{asset("/js/dataTables.min.js")}}"></script>
<script src="{{asset("/js/dataTables.bootstrap5.min.js")}}"></script>
{{--
<script src="{{asset(" /js/plugins.js")}}"></script> --}}

<!-- ckeditor -->
<script src="{{asset("/js/libs/ckeditor.js")}}"></script>

<!-- dropzone js -->
<script src="{{asset("/js/libs/dropzone-min.js")}}"></script>

<!--Swiper slider js-->
<script src="{{asset("/js/libs/swiper-bundle.min.js")}}"></script>

<script src="{{asset("/js/libs/cleave.min.js")}}"></script>

<!-- choices -->
<script src="{{asset("/js/libs/choices.js")}}"></script>

<!-- flatpickr -->
<script src="{{asset("/js/libs/flatpickr.js")}}"></script>
<script src="{{asset("/js/libs/flatpickr-es/es.js")}}"></script>

<!-- SweetAlert2 -->
<script src="{{asset("/js/libs/sweetalert2.min.js")}}"></script>
<script src="{{asset("/js/libs/select2/select2.min.js")}}"></script>


<!-- project-create init -->
<!--<script src="{{asset("/js/libs/project-create.init.js")}}"></script>-->


<!-- App js -->
<script src="{{asset("/js/app.js")}}"></script>

<script>
    const validateField = (element, length = null) => {
        // IMPORTANTE: Si el elemento o su contenedor están ocultos, no validamos
        if (!element.offsetParent && element.type !== 'hidden') {
            element.classList.remove("is-invalid", "is-valid");
            return true;
        }

        const value = element.value.trim();
        const fieldName = element.dataset.valid || "Este campo";
        let bandera = true,
            message = '';

        // Limpiamos estados previos
        element.classList.remove("is-invalid", "is-valid");

        // Para Select2, quitamos la clase del contenedor visual también
        if (element.classList.contains('select2-hidden-accessible')) {
            $(element).next('.select2-container').find('.select2-selection').removeClass('is-invalid is-valid');
        }

        const existingFeedback = element.parentElement.querySelector(".invalid-tooltip");
        if (existingFeedback) existingFeedback.remove();

        // --- LÓGICA DE VALIDACIÓN ---
        if (value === "" || value === null) {
            bandera = false;
            message = `${fieldName} es obligatorio`;
        } else if (length && value.length < length) { // Cambiado a < para ser más preciso
            bandera = false;
            message = `${fieldName} debe tener al menos ${length} caracteres`;
        }

        // Validación de Email
        if (bandera && element.type === 'email') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                bandera = false;
                message = "Ingresa un correo electrónico válido";
            }
        }

        // Validación de Password
        if (bandera && (element.id === 'confirm_pass_input')) {
            const password = document.getElementById("password_input").value;
            if (value !== password) {
                bandera = false;
                message = `Las contraseñas no coinciden`;
            }
        }

        // --- APLICACIÓN DE RESULTADOS ---
        if (!bandera) {
            element.classList.add("is-invalid");

            // Soporte para Select2 (resaltar el buscador)
            if (element.classList.contains('select2-hidden-accessible')) {
                $(element).next('.select2-container').find('.select2-selection').addClass('is-invalid');
            }

            // Insertar Tooltip
            element.insertAdjacentHTML("afterend", `<div class="invalid-tooltip">${message}</div>`);
            return false;
        } else {
            element.classList.add("is-valid");
            return true;
        }
    };

    const language_datatable = {
        "decimal": "",
        "emptyTable": "No hay información",
        "info": "Mostrando _START_ a _END_ de _TOTAL_ Entradas",
        "infoEmpty": "Mostrando 0 a 0 de 0 Entradas",
        "infoFiltered": "(Filtrado de _MAX_ total entradas)",
        "infoPostFix": "",
        "thousands": ",",
        "lengthMenu": "Mostrar _MENU_ Entradas",
        "loadingRecords": "Cargando...",
        "processing": "Procesando...",
        "search": "Buscar:",
        "zeroRecords": "Sin resultados encontrados",
        "paginate": {
            "first": "Primero",
            "last": "Ultimo",
            "next": "Siguiente",
            "previous": "Anterior"
        }
    };

    const header = {'X-CSRF-TOKEN': "{{csrf_token()}}"};
</script>

<script src="{{ asset("/js/impresion-global.js")  }}"></script>
<!--  -->
@stack('scripts')
</body>

</html>
