@php
    $securityMenuItems = collect([
        [
            'label' => __('common.private_keys'),
            'route' => 'security.private-key.index',
            'active' => request()->routeIs('security.private-key.*'),
            'icon' => 'keys',
        ],
        [
            'label' => 'API Tokens',
            'route' => 'security.api-tokens',
            'active' => request()->routeIs('security.api-tokens'),
            'icon' => 'code',
        ],
        auth()->user()?->can('viewAny', App\Models\CloudProviderToken::class) ? [
            'label' => __('security.cloud_tokens'),
            'route' => 'security.cloud-tokens',
            'active' => request()->routeIs('security.cloud-tokens*'),
            'icon' => 'cloud',
        ] : null,
        auth()->user()?->can('viewAny', App\Models\IntegrationToken::class) ? [
            'label' => __('security.integration_tokens'),
            'route' => 'security.integration-tokens',
            'active' => request()->routeIs('security.integration-tokens'),
            'icon' => 'network',
        ] : null,
        auth()->user()?->can('viewAny', App\Models\CloudInitScript::class) ? [
            'label' => __('security.cloud_init_scripts'),
            'route' => 'security.cloud-init-scripts',
            'active' => request()->routeIs('security.cloud-init-scripts*'),
            'icon' => 'file-content',
        ] : null,
    ])->filter();
@endphp

{{-- These pages are in the Keys & Tokens submenu of the main sidebar (components/navbar.blade.php). --}}
<section class="w-full max-w-none">
    <header class="settings-mobile-header xl:hidden">
        <h1 class="settings-mobile-title">{{ __('security.keys_tokens') }}</h1>
        <p class="settings-mobile-description">{{ __('security.manage_ssh_keys_cloud_credentials_and') }}</p>
    </header>
    {{-- Feeds the page search with the Keys & Tokens pages. --}}
    <div hidden data-settings-search-items="{{ json_encode(settingsSearchItems(['Keys & Tokens' => $securityMenuItems], [])) }}"></div>
    <div class="min-w-0">
        @isset($actions)
            <div class="mb-3 flex min-h-8 flex-wrap items-center justify-end gap-2">
                {{ $actions }}
            </div>
        @endisset
        {{ $slot }}
    </div>
</section>
