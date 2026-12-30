@php
    $settingsMenuSections = [
        __('common.configuration') => [
            ['label' => __('common.general'), 'route' => 'settings.index', 'icon' => 'settings'],
            ['label' => __('common.advanced'), 'route' => 'settings.advanced', 'icon' => 'grid'],
            ['label' => __('settings.updates'), 'route' => 'settings.updates', 'icon' => 'refresh3'],
            ['label' => 'Image Scanning', 'route' => 'settings.image-scanning', 'icon' => 'shield-alert'],
        ],
        __('settings.instance') => [
            ['label' => __('common.authentication'), 'route' => 'settings.oauth', 'icon' => 'keys'],
            ['label' => __('common.email'), 'route' => 'settings.email', 'icon' => 'mail'],
            ['label' => __('common.backup'), 'route' => 'settings.backup', 'icon' => 'database'],
        ],
    ];
@endphp

{{-- The pages are in the Settings submenu of the main sidebar (components/navbar.blade.php). --}}
<section class="application-settings-workspace w-full max-w-none">
    <header class="settings-mobile-header xl:hidden">
        <h1 class="settings-mobile-title">{{ __('settings.instance_settings') }}</h1>
        <p class="settings-mobile-description">{{ __('settings.configure_global_settings_for_this_coolify') }}</p>
    </header>
    {{-- Feeds the page search with the settings pages. --}}
    <div hidden data-settings-search-items="{{ json_encode(settingsSearchItems($settingsMenuSections, [])) }}"></div>
    @isset($submenu)
        {{-- Sub-items of the current page, under its entry in the main sidebar. --}}
        @teleport('#main-nav-active-children')
            <div>{{ $submenu }}</div>
        @endteleport
    @endisset
    <div class="min-w-0">
        {{ $slot }}
    </div>
</section>
