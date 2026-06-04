<ul class="navbar-nav pb-4" id="navbar-nav">
    @foreach($menu as $parent)
        <li class="menu-title">
            <span data-key="t-{{ strtolower($parent->name) }}">{{ $parent->name }}</span>
        </li>

        @foreach($parent->children as $child)
            <li class="nav-item">
                <a class="nav-link menu-link" href="{{ route($child->url_path) }}">
                    <i class="{{ $child->icon_class }}"></i>
                    <span>{{ $child->name }}</span>
                </a>
            </li>
        @endforeach
    @endforeach
</ul>
