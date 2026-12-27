@props(['server', 'activeMenu', 'activeSubMenu' => null])

@php
    $serverRouteParameters = ['server_uuid' => $server->uuid];
    $sentinelStatus = $server->sentinelStatus();
    $proxyNotRunning = $server->proxySet() && ($server->proxy->status ?? 'unknown') !== 'running';
    $sentinelStatusStartedAt = $server->sentinel_waiting_since ?? \Illuminate\Support\Carbon::parse($server->sentinel_updated_at);
    $sentinelTimeoutSeconds = $server->sentinel_waiting_since !== null
        ? $server->firstSentinelReportTimeoutSeconds()
        : $server->waitBeforeDoingSshCheck();
    $sentinelExpiresInMilliseconds = $server->isSentinelEnabled()
        ? max(0, ($sentinelStatusStartedAt->copy()->addSeconds($sentinelTimeoutSeconds)->timestamp - now()->timestamp) * 1000)
        : null;
    $serverMenuItems = [
        [
            'label' => __('common.general'),
            'route' => 'server.show',
            'active' => $activeMenu === 'general',
            'icon' => 'settings',
            'group' => __('common.settings'),
        ],
        [
            'label' => __('common.advanced'),
            'route' => 'server.advanced',
            'active' => $activeMenu === 'advanced',
            'icon' => 'grid',
            'group' => __('common.settings'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.private_key'),
            'route' => 'server.private-key',
            'active' => $activeMenu === 'private-key',
            'icon' => 'keys',
            'group' => __('common.settings'),
            'warning' => (bool) $server->privateKey?->isWeak(),
        ],
        [
            'label' => __('server.cloud_token'),
            'route' => 'server.cloud-provider-token',
            'active' => $activeMenu === 'cloud-provider-token',
            'icon' => 'subscription',
            'group' => __('common.settings'),
            'visible' => (bool) ($server->hetzner_server_id || $server->vultr_instance_id || $server->digitalocean_droplet_id || $server->hostinger_virtual_machine_id),
        ],
        [
            'label' => __('server.ca_certificate'),
            'route' => 'server.ca-certificate',
            'active' => $activeMenu === 'ca-certificate',
            'icon' => 'file',
            'group' => __('common.settings'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.security'),
            'route' => 'server.security',
            'active' => $activeMenu === 'security',
            'icon' => 'shield-alert',
            'group' => __('common.security'),
            'visible' => auth()->user()?->can('update', $server),
            'warning' => filled($server->settings->ssh_host_key_pending),
            'warning_label' => 'SSH host key change pending',
            'children' => [
                ['label' => 'General', 'route' => 'server.security', 'active' => $activeSubMenu === 'overview', 'icon' => 'settings'],
                ['label' => 'Patching', 'route' => 'server.security.patches', 'active' => $activeSubMenu === 'patches', 'icon' => 'refresh', 'visible' => $server->isFunctional()],
                ['label' => 'Vulnerabilities', 'route' => 'server.security.vulnerabilities', 'active' => $activeSubMenu === 'vulnerabilities', 'icon' => 'shield-alert', 'visible' => $server->isFunctional()],
            ],
        ],
        [
            'label' => __('common.cloudflare_tunnel'),
            'route' => 'server.cloudflare-tunnel',
            'active' => $activeMenu === 'cloudflare-tunnel',
            'icon' => 'cloudflare',
            'group' => __('common.networking'),
            'visible' => ! $server->isLocalhost(),
        ],
        [
            'label' => __('common.proxy'),
            'route' => 'server.proxy',
            'active' => $activeMenu === 'proxy',
            'icon' => 'network',
            'group' => __('server.platform'),
            'visible' => ! $server->isSwarmWorker() && $server->canHostResources(),
            'warning' => $server->hasCurrentTraefikOutdatedInfo(),
            'disabled' => ! $server->isFunctional(),
            'tracks_proxy_configuration' => true,
            'children' => [
                ['label' => __('common.configuration'), 'route' => 'server.proxy', 'active' => $activeSubMenu === 'configuration', 'icon' => 'settings'],
                ['label' => __('server.dynamic_configurations'), 'route' => 'server.proxy.dynamic-confs', 'active' => $activeSubMenu === 'dynamic-confs', 'icon' => 'sliders', 'visible' => $server->proxySet()],
                ['label' => __('server.tls_certificates'), 'route' => 'server.proxy.certificates', 'active' => $activeSubMenu === 'certificates', 'icon' => 'shield-star', 'visible' => $server->proxyType() === \App\Enums\ProxyTypes::TRAEFIK->value],
                ['label' => __('common.logs'), 'route' => 'server.proxy.logs', 'active' => $activeSubMenu === 'logs', 'icon' => 'file-content', 'visible' => $server->proxySet(), 'navigate' => false],
            ],
        ],
        [
            'label' => __('server.sentinel'),
            'route' => 'server.sentinel',
            'active' => $activeMenu === 'sentinel',
            'icon' => 'shield-star',
            'group' => __('server.platform'),
            'visible' => ! $server->isSwarm() && ($server->canHostResources() || $server->isBuildServer()) && auth()->user()?->can('viewSentinel', $server),
            'disabled' => ! $server->isFunctional(),
            'warning' => $server->isSentinelEnabled() && $sentinelStatus === 'out_of_sync',
            'tracks_sentinel_status' => true,
            'children' => [
                ['label' => __('common.configuration'), 'route' => 'server.sentinel', 'active' => $activeSubMenu === 'configuration', 'icon' => 'settings'],
                ['label' => __('common.logs'), 'route' => 'server.sentinel.logs', 'active' => $activeSubMenu === 'logs', 'icon' => 'file-content'],
            ],
        ],
        [
            'label' => __('common.resources'),
            'route' => 'server.resources',
            'active' => $activeMenu === 'resources',
            'icon' => 'projects',
            'group' => __('server.platform'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.terminal'),
            'route' => 'server.command',
            'active' => $activeMenu === 'terminal',
            'icon' => 'browser-terminal',
            'group' => __('common.operations'),
            'navigate' => false,
            'visible' => auth()->user()?->can('canAccessTerminal'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.destinations'),
            'route' => 'server.destinations',
            'active' => $activeMenu === 'destinations',
            'icon' => 'destinations',
            'group' => __('common.networking'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.swarm'),
            'route' => 'server.swarm',
            'active' => $activeMenu === 'swarm',
            'icon' => 'layers',
            'group' => __('common.networking'),
            'visible' => $server->isSwarm() || ($server->team->usesSwarm() && ! $server->isBuildServer() && ! $server->settings->is_cloudflare_tunnel),
        ],
        [
            'label' => __('common.images'),
            'route' => 'server.docker-images',
            'active' => $activeMenu === 'docker-images',
            'icon' => 'layers',
            'group' => __('common.operations'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('server.docker_cleanup'),
            'route' => 'server.docker-cleanup',
            'active' => $activeMenu === 'docker-cleanup',
            'icon' => 'broom',
            'group' => __('common.operations'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('server.github_runners'),
            'route' => 'server.github-runners',
            'active' => $activeMenu === 'github-runners',
            'icon' => 'play-circle',
            'group' => __('common.operations'),
            'visible' => ! $server->isLocalhost(),
            'experimental' => true,
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('server.registries'),
            'route' => 'server.registries',
            'active' => $activeMenu === 'registries',
            'icon' => 'layers',
            'group' => __('common.operations'),
            'visible' => auth()->user()?->can('update', $server),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('server.log_drains'),
            'route' => 'server.log-drains',
            'active' => $activeMenu === 'log-drains',
            'icon' => 'notifications',
            'group' => __('common.operations'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.metrics'),
            'route' => 'server.metrics',
            'active' => $activeMenu === 'metrics',
            'icon' => 'graph',
            'group' => __('common.operations'),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.analytics'),
            'route' => 'server.analytics',
            'active' => $activeMenu === 'analytics',
            'icon' => 'analytics',
            'group' => __('common.operations'),
            'visible' => ! $server->isSwarm() && ! $server->isBuildServer(),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('server.transfer'),
            'route' => 'server.transfer',
            'active' => $activeMenu === 'transfer',
            'icon' => 'arrow-right',
            'experimental' => true,
            'group' => __('common.operations'),
            'visible' => ! $server->isLocalhost() && auth()->user()?->can('update', $server),
            'disabled' => ! $server->isFunctional(),
        ],
        [
            'label' => __('common.danger_zone'),
            'route' => 'server.delete',
            'active' => $activeMenu === 'danger',
            'icon' => 'danger',
            'group' => __('common.danger_zone'),
            // Coolify host (id 0) cannot be deleted. Other servers may still use
            // host.docker.internal (e.g. Lima VMs) and must keep the Danger menu.
            'visible' => ! $server->is_coolify_host,
        ],
    ];

    $serverMenuItems = collect($serverMenuItems)
        ->filter(fn (array $item): bool => $item['visible'] ?? true)
        ->values();
    $groupedServerMenuItems = $serverMenuItems->groupBy('group');

    // Pages that the user can star (components/starred-menu). A disabled page cannot be opened, so it is not starrable.
    $starrableMenuItems = $serverMenuItems->reject(fn (array $item): bool => $item['disabled'] ?? false)
        ->map(fn (array $item): array => [
            'key' => $item['route'],
            'label' => $item['label'],
            'icon' => $item['icon'],
            'href' => route($item['route'], $serverRouteParameters),
            'active' => $item['active'],
            'navigate' => $item['navigate'] ?? true,
        ])->values()->all();
@endphp

@php
    // The main sidebar and the mobile drawer show this menu (see components/navbar.blade.php).
    registerMainNavContext(0, 'Servers', 'Back to the main menu', $server->name);
@endphp

{{-- Rendered twice: in the page (CSS hides it; it keeps the command palette items), and teleported into the main sidebar.
     Both copies keep their own warning state (proxy, Sentinel). --}}
@foreach (['page', 'main-nav'] as $placement)
@if ($placement === 'main-nav')
@teleport('#main-nav-context-0')
<div class="nav-context-menu"
    x-data="{
        proxyConfigurationPending: @js($server->hasPendingProxyConfiguration()),
        traefikOutdated: @js($server->hasCurrentTraefikOutdatedInfo()),
        proxyCertificatesNeedReset: @js($server->proxyRequestsP384Certificates() === false),
        proxyNotRunning: @js($proxyNotRunning),
        sentinelOutOfSync: @js($server->isSentinelEnabled() && $sentinelStatus === 'out_of_sync'),
        sentinelExpiryTimer: null,
        scheduleSentinelExpiry(delay) {
            clearTimeout(this.sentinelExpiryTimer);
            if (delay !== null && !this.sentinelOutOfSync) {
                this.sentinelExpiryTimer = setTimeout(() => this.sentinelOutOfSync = true, delay);
            }
        }
    }"
    x-init="scheduleSentinelExpiry(@js($sentinelExpiresInMilliseconds))"
    @proxy-configuration-state-changed.window="
        proxyConfigurationPending = $event.detail.pending;
        traefikOutdated = $event.detail.traefikOutdated;
        proxyCertificatesNeedReset = $event.detail.proxyCertificatesNeedReset;
        proxyNotRunning = $event.detail.proxyNotRunning;
    "
    @sentinel-status-changed.window="
        sentinelOutOfSync = $event.detail.outOfSync;
        scheduleSentinelExpiry($event.detail.expiresInMilliseconds);
    ">
@else
<aside class="application-settings-navigation in-main-nav min-w-0"
    data-settings-search-items="{{ json_encode(settingsSearchItems($groupedServerMenuItems, $serverRouteParameters)) }}"
    x-data="{
        proxyConfigurationPending: @js($server->hasPendingProxyConfiguration()),
        traefikOutdated: @js($server->hasCurrentTraefikOutdatedInfo()),
        proxyCertificatesNeedReset: @js($server->proxyRequestsP384Certificates() === false),
        proxyNotRunning: @js($proxyNotRunning),
        sentinelOutOfSync: @js($server->isSentinelEnabled() && $sentinelStatus === 'out_of_sync'),
        sentinelExpiryTimer: null,
        scheduleSentinelExpiry(delay) {
            clearTimeout(this.sentinelExpiryTimer);
            if (delay !== null && !this.sentinelOutOfSync) {
                this.sentinelExpiryTimer = setTimeout(() => this.sentinelOutOfSync = true, delay);
            }
        }
    }"
    x-init="scheduleSentinelExpiry(@js($sentinelExpiresInMilliseconds))"
    @proxy-configuration-state-changed.window="
        proxyConfigurationPending = $event.detail.pending;
        traefikOutdated = $event.detail.traefikOutdated;
        proxyCertificatesNeedReset = $event.detail.proxyCertificatesNeedReset;
        proxyNotRunning = $event.detail.proxyNotRunning;
    "
    @sentinel-status-changed.window="
        sentinelOutOfSync = $event.detail.outOfSync;
        scheduleSentinelExpiry($event.detail.expiresInMilliseconds);
    ">
@endif
    <nav aria-label="{{ __('server.server_configuration_sections') }}"
        class="grid grid-cols-1 gap-0.5">
        <x-starred-menu.group menu="server" :items="$starrableMenuItems" />
        @foreach ($groupedServerMenuItems as $groupLabel => $groupItems)
            @unless ($loop->first)
                <div class="my-2 border-t border-neutral-200 dark:border-white/[0.06]"
                    aria-hidden="true"></div>
            @endunless
            @foreach ($groupItems as $menuItem)
                @if ($menuItem['disabled'] ?? false)
                    <span wire:key="{{ $placement }}-server-settings-link-{{ str($menuItem['label'])->slug() }}"
                        class="menu-item cursor-not-allowed opacity-40" aria-disabled="true"
                        title="{{ __('common.validate_the_server_connection_first') }}">
                        <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                        <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                    </span>
                @else
                    <div class="starred-menu-row">
                    <a wire:key="{{ $placement }}-server-settings-link-{{ str($menuItem['label'])->slug() }}"
                        @class([
                            'menu-item',
                            'menu-item-active' => $menuItem['active'],
                        ])
                        @if ($menuItem['navigate'] ?? true) {{ wireNavigate() }} @endif
                        href="{{ route($menuItem['route'], $serverRouteParameters) }}">
                        <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                        <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                        @if ($menuItem['tracks_proxy_configuration'] ?? false)
                            <x-attention-mark :label="__('server.proxy_needs_attention')" x-cloak
                                x-show="proxyConfigurationPending || traefikOutdated || proxyNotRunning || proxyCertificatesNeedReset" />
                        @elseif ($menuItem['tracks_sentinel_status'] ?? false)
                            <x-attention-mark :label="__('server.sentinel_is_out_of_sync')" x-cloak x-show="sentinelOutOfSync" />
                        @elseif ($menuItem['warning'] ?? false)
                            <x-attention-mark :label="$menuItem['warning_label'] ?? 'Needs attention'" />
                        @elseif ($menuItem['experimental'] ?? false)
                            <x-experimental-icon class="ml-auto shrink-0" />
                        @endif
                    </a>
                    <x-starred-menu.toggle menu="server" :page="$menuItem['route']" :label="$menuItem['label']" />
                    </div>
                    @if ($menuItem['active'] && isset($menuItem['children']))
                        <div class="col-span-full grid grid-cols-1 gap-0.5 border-l border-neutral-200 pl-2 dark:border-white/[0.08]">
                            @foreach (collect($menuItem['children'])->filter(fn (array $child): bool => $child['visible'] ?? true) as $child)
                                <a wire:key="{{ $placement }}-server-settings-child-{{ str($menuItem['label'].'-'.$child['label'])->slug() }}"
                                    @class(['menu-item', 'menu-item-active' => $child['active']])
                                    @if ($child['navigate'] ?? true) {{ wireNavigate() }} @endif
                                    href="{{ route($child['route'], $serverRouteParameters) }}">
                                    <x-reicon :name="$child['icon']" class="menu-item-icon" />
                                    <span class="menu-item-label">{{ $child['label'] }}</span>
                                    @if ($child['experimental'] ?? false)
                                        <x-experimental-icon class="ml-auto shrink-0" />
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endif
            @endforeach
        @endforeach
    </nav>
@if ($placement === 'main-nav')
</div>
@endteleport
@else
</aside>
@endif
@endforeach
