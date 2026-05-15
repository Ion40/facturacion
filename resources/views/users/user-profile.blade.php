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

    </section>
</x-app-layout>
