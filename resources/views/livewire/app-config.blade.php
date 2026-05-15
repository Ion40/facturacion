<div>
    {{-- MOSTRAR DATOS EN EL FORMULARIO DEL CONFIGURADOR --}}
    @if(isset($show) && is_array($show))
        <div>
            @foreach ($show as $item)
                @switch($item)
                    @case('logo_preview')
                        <ul class="list-unstyled mb-0" id="">
                            <li class="mt-2 dz-processing dz-image-preview dz-success dz-complete" id="">
                                <!-- This is used as the file preview template -->
                                <div class="border">
                                    <div class="d-flex p-2">
                                        <div class="flex-shrink-0 me-3">
                                            <div class="avatar-md bg-light">
                                                <img id=""
                                                     src="{{ Storage::url($config['logo']) }}"
                                                     alt="{{ Storage::url($config['logo']) }}"
                                                     data-dz-thumbnail=""
                                                     class="img-fluid d-block">
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="pt-1">
                                                <h5 class="fs-14 mb-1" data-dz-name="">Logo Actual de la empresa</h5>
                                                <strong class="error text-danger" data-dz-errormessage=""></strong>
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0 ms-3">
                                            <button data-dz-remove="" class="btn btn-sm btn-success">Logo en uso</button>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        </ul>
                        @break
                    @case('logo')
                        <img loading="lazy" id="menu-logo" src="{{ Storage::url($config['logo']) }}" class="" width="50">
                        @break
                    @case('favicon')
                        <img id="app-favicon" src="{{ Storage::url($config['logo']) }}" class="" width="50">
                        @break
                    @case('ruc')
                        <input type="text" class="form-control" id="ruc" placeholder="ingrese el ruc"
                               value="{{ $config['ruc'] }}">
                        @break
                    @case('direccion')
                        {!! $config['direccion'] !!}
                        @break
                    @case('url_web')
                        <input type="url" name="url" id="url" placeholder="https://example.com"
                               pattern="https://.*" size="30" required class="form-control"
                               value="{{ $config['url_web'] }}">
                        @break
                    @case('cuentas_bancarias')
                        @if(!empty($cuentas))
                            @foreach($cuentas as $index => $cuenta)
                                <tr class="clonElement">
                                    <td scope="col" class="number">{{ $index + 1 }}</td>
                                    <td scope="col">
                                        <input class="form-control bg-light border-0 account-bank"
                                               type="text" value="{{ $cuenta['banco'] }}">
                                    </td>
                                    <td scope="col">
                                        <input class="form-control bg-light border-0 account-number"
                                               type="text" value="{{ $cuenta['cuenta'] }}">
                                    </td>
                                    <td scope="col" class="text-end">
                                        <a class="btn btn-danger remove-item"><i class="ri-delete-bin-line"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                        @break
                    @case('nombre_cheques')
                        <input type="text" class="form-control" id="cheque" placeholder="Ingrese el nombre"
                               value="{{ $config['nombre_cheques'] }}">
                        @break
                    @case('telefono_oficina')
                        <input type="text" class="form-control" id="telefono" placeholder="(+505) 8888-9999"
                               value="{{ $config['telefono_oficina'] }}">
                        @break
                    @case('telefono_celular')
                        <input type="text" class="form-control" id="telefono_celular" placeholder="(+505) 8888-9999"
                               value="{{ $config['telefono_celular'] }}">
                        @break
                    @default
                        <p>Item no encontrado</p>
                @endswitch
            @endforeach
        </div>
    @endif

</div>
