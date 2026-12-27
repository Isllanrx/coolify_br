@php
    $notificationMenuItems = [
        ['label' => __('common.email'), 'route' => 'notifications.email', 'icon' => 'mail'],
        ['label' => __('common.discord'), 'route' => 'notifications.discord', 'brandIcon' => 'discord'],
        ['label' => __('common.telegram'), 'route' => 'notifications.telegram', 'brandIcon' => 'telegram'],
        ['label' => __('common.slack'), 'route' => 'notifications.slack', 'brandIcon' => 'slack'],
        ['label' => __('common.pushover'), 'route' => 'notifications.pushover', 'brandIcon' => 'pushover'],
        ['label' => 'Ntfy', 'route' => 'notifications.ntfy', 'brandIcon' => 'ntfy-mono'],
        ['label' => 'Gotify', 'route' => 'notifications.gotify', 'brandIcon' => 'gotify'],
        ['label' => __('common.webhook'), 'route' => 'notifications.webhook', 'icon' => 'destinations'],
    ];
@endphp

{{-- These pages are in the Notifications submenu of the main sidebar (components/navbar.blade.php). --}}
<section class="w-full max-w-none">
    <header class="settings-mobile-header xl:hidden">
        <h1 class="settings-mobile-title">{{ __('common.notifications') }}</h1>
        <p class="settings-mobile-description">{{ __('settings.configure_how_your_team_receives_deployment') }}</p>
    </header>
    {{-- Feeds the page search with the Notifications pages. --}}
    <div hidden data-settings-search-items="{{ json_encode(settingsSearchItems(['Notifications' => $notificationMenuItems], [])) }}"></div>
    <div class="min-w-0">
        {{ $slot }}
    </div>
</section>
