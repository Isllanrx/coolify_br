@php
    $destinationRouteParameters = ['destination_uuid' => $destination->uuid];
    $destinationMenuItems = collect([
        [
            'label' => __('common.general'),
            'route' => 'destination.show',
            'active' => request()->routeIs('destination.show'),
            'icon' => 'settings',
        ],
        $destination->getMorphClass() === 'App\\Models\\StandaloneDocker' ? [
            'label' => __('common.resources'),
            'route' => 'destination.resources',
            'active' => request()->routeIs('destination.resources'),
            'icon' => 'grid',
        ] : null,
        [
            'label' => __('common.danger_zone'),
            'route' => 'destination.danger',
            'active' => request()->routeIs('destination.danger'),
            'icon' => 'danger',
        ],
    ])->filter();
@endphp

<x-main-nav-menu back-label="Destinations" back-title="Back to Integrations" :name="$destination->name"
    data-settings-search-items="{{ json_encode(settingsSearchItems([__('common.destination') => $destinationMenuItems], $destinationRouteParameters)) }}">
    <nav aria-label="{{ __('destination.destination_settings') }}"
        class="grid grid-cols-1 gap-0.5">
        @foreach ($destinationMenuItems as $menuItem)
            @if ($menuItem['route'] === 'destination.danger')
                <div class="col-span-full my-2 border-t border-neutral-200 dark:border-white/[0.06]" aria-hidden="true"></div>
            @endif
            <a wire:key="destination-settings-{{ str($menuItem['label'])->slug() }}"
                @class(['menu-item', 'menu-item-active' => $menuItem['active']])
                {{ wireNavigate() }} href="{{ route($menuItem['route'], $destinationRouteParameters) }}">
                <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                <span class="menu-item-label">{{ $menuItem['label'] }}</span>
            </a>
        @endforeach
    </nav>
</x-main-nav-menu>
