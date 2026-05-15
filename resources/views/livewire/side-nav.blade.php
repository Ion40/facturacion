<div>
    <ul class="navbar-nav" id="navbar-nav">
        <div id="menu-skeleton"
             @if($readyToLoad) wire:loading.block @endif
             wire:target="initMenu, $refresh">
            @for($i = 0; $i < 8; $i++)
                <li class="nav-item">
                    <a class="nav-link menu-link" href="javascript:void(0);">
                        <div class="skeleton-icon shimmer"></div>
                        <div class="skeleton-text shimmer"></div>
                    </a>
                </li>
            @endfor
        </div>

        @if($readyToLoad)
            <div wire:loading.remove wire:target="initMenu, $refresh">
                @foreach($menuItems as $id => $item)
                    <li class="nav-item">
                        @if(count($item['submodules']) > 0)
                            <a class="nav-link menu-link" href="#menu-{{$id}}" data-bs-toggle="collapse" role="button">
                                <i class="{{ $item['icon'] }}"></i>
                                <span>{{ $item['name'] }}</span>
                            </a>
                            <div class="collapse menu-dropdown" id="menu-{{$id}}">
                                <ul class="nav nav-sm flex-column">
                                    @foreach($item['submodules'] as $sub)
                                        <li class="nav-item">
                                            <a href="javascript:void(0)" class="nav-link"
                                               wire:click.prevent="navegar('{{ $sub->url_path }}')">
                                                {{ $sub->module_name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <a class="nav-link menu-link" href="javascript:void(0);"
                               wire:click.prevent="navegar('{{ $item['url'] }}')">
                                <i class="{{ $item['icon'] }}"></i>
                                <span>{{ $item['name'] }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </div>
        @endif
    </ul>

    <div wire:init="initMenu"></div>
</div>
