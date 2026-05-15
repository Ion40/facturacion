<!-- resources/views/components/modal.blade.php -->
@props(['id', 'title', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'modal-sm',
        'md' => '', // normal
        'lg' => 'modal-lg',
        'xl' => 'modal-xl',
    ];
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" data-bs-backdrop="static" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog {{ $sizes[$size] }}">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}Label">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">
                {{ $slot }}
            </div>

            <!-- Modal Footer (opcional) -->
            @if (isset($footer))
                <div class="modal-footer border-top-0 px-0 pt-4">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>

