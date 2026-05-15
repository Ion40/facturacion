<div>

    <div class="dropdown topbar-head-dropdown ms-1 header-item" id="notificationDropdown">
        <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle"
            id="page-header-notifications-dropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside"
            aria-haspopup="true" aria-expanded="false">

            <i class='bx bx-bell fs-22'></i>

            @if($contador > 0)
                <span class="position-absolute topbar-badge fs-10 translate-middle badge rounded-pill bg-danger">
                    {{ $contador }}
                </span>
            @endif
        </button>

        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0"
            aria-labelledby="page-header-notifications-dropdown">

            <!-- HEADER -->
            <div class="dropdown-head bg-primary bg-pattern rounded-top">
                <div class="p-3">
                    <div class="row align-items-center">
                        <div class="col">
                            <h6 class="m-0 fs-16 fw-semibold text-white"> Notificaciones </h6>
                        </div>

                        @if($contador > 0)
                            <div class="col-auto dropdown-tabs">
                                <span class="badge bg-light-subtle text-body fs-13">
                                    {{ $contador }} Nuevos
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- TABS (NO TOCAR POR LIVEWIRE) -->
                <div class="px-2 pt-2" wire:ignore>
                    <ul class="nav nav-tabs dropdown-tabs nav-tabs-custom" id="notificationItemsTab" role="tablist">

                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#messages-tab" role="tab">
                                Mensajes
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#alerts-tab" role="tab">
                                Alerts
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- TAB CONTENT -->
            <div class="tab-content position-relative" id="notificationItemsTabContent">

                <!-- MENSAJES -->
                <div class="tab-pane fade show active py-2 ps-2" id="messages-tab" role="tabpanel">

                    <div data-simplebar>
                        @forelse($notificaciones as $notificacion)
                            <div class="text-reset notification-item d-block dropdown-item">
                                <div class="d-flex">
                                    <div class="avatar-xs me-3">
                                        <span class="avatar-title bg-success-subtle text-success rounded-circle fs-16">
                                            <i class="bx bx-badge-check"></i>
                                        </span>
                                    </div>

                                    <div class="flex-grow-1">
                                        <h6 class="mt-0 mb-1 fs-13 fw-semibold">
                                            {{ $notificacion['tipo_notificacion'] }}
                                        </h6>

                                        <div class="fs-13 text-muted">
                                            <p class="mb-1">
                                                {{ $notificacion['mensaje_notificacion'] }}
                                            </p>
                                        </div>

                                        <p class="mb-0 fs-11 text-muted">
                                            {{ $notificacion['created_at'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted">
                                No hay mensajes
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- ALERTS -->
                <div class="tab-pane fade p-4" id="alerts-tab" role="tabpanel" wire:ignore>

                    <div class="empty-notification-elem">
                        <div class="w-25 pt-3 mx-auto">
                            <img src="{{ asset('images/notifications/bell.svg') }}" class="img-fluid">
                        </div>
                        <div class="text-center pb-5 mt-2">
                            <h6 class="fs-18 fw-semibold">
                                No tienes alertas
                            </h6>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="notification-actions" wire:ignore>
                    <div class="d-flex text-muted justify-content-center">
                        Select
                        <div class="text-body fw-semibold px-1">0</div>
                        Result
                        <button type="button" class="btn btn-link link-danger p-0 ms-3">
                            Remove
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>