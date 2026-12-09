<nav class="sidebar-nav" aria-label="Navegación principal">
    @php($preview = auth()->user()->can('preview-metis'))
    <ul class="nav flex-column" data-search-navigation>
        @foreach (config('ui.navigation') as $group)
            @if ($group['ability'] === null || auth()->user()->can($group['ability']))
                @unless ($loop->first)
                    <li class="nav-item"><small class="fw-semibold text-uppercase">{{ $group['label'] }}</small></li>
                @endunless
                @foreach ($group['items'] as $item)
                    @continue(($item['preview'] ?? false) && ! $preview)
                    <li class="nav-item" data-section-title="{{ $item['label'] }}">
                        <a @class(['nav-link', 'active' => request()->routeIs($item['active'])])
                           href="{{ route($item['route'], $preview ? ['metis_demo' => 1] : []) }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}"
                           @if (request()->routeIs($item['active'])) aria-current="{{ request()->routeIs($item['route']) ? 'page' : 'location' }}" @endif>
                            <x-icon :name="$item['icon']" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            @endif
        @endforeach
    </ul>
</nav>
