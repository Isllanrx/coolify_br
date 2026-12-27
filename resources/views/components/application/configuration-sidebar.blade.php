@props(['application', 'currentRoute', 'flush' => false, 'navOnly' => false])

@php
        $applicationRouteParameters = [
            'project_uuid' => $application->environment->project->uuid,
            'environment_uuid' => $application->environment->uuid,
            'application_uuid' => $application->uuid,
        ];

        $configurationMenuItems = [
            [
                'label' => __('General'),
                'route' => 'project.application.configuration',
                'active' => $currentRoute === 'project.application.configuration',
            ],
            [
                'label' => __('Domains'),
                'route' => 'project.application.domains',
                'active' => $currentRoute === 'project.application.domains',
            ],
            [
                'label' => __('Advanced'),
                'route' => 'project.application.advanced',
                'active' => $currentRoute === 'project.application.advanced',
            ],
            [
                'label' => __('Swarm'),
                'route' => 'project.application.swarm',
                'active' => $currentRoute === 'project.application.swarm',
                'visible' => $application->destination?->server?->isSwarm(),
            ],
            [
                'label' => __('Environment Variables'),
                'route' => 'project.application.environment-variables',
                'active' => $currentRoute === 'project.application.environment-variables',
            ],
            [
                'label' => __('Persistent Storage'),
                'route' => 'project.application.persistent-storage',
                'active' => $currentRoute === 'project.application.persistent-storage',
            ],
            [
                'label' => __('Backups'),
                'route' => 'project.application.backup.index',
                'active' => str($currentRoute)->startsWith('project.application.backup'),
            ],
            [
                'label' => __('Terminal'),
                'route' => 'project.application.command',
                'active' => $currentRoute === 'project.application.command',
                'navigate' => false,
                'visible' => ! $application->destination?->server?->isSwarm() && auth()->user()?->can('canAccessTerminal'),
            ],
            [
                'label' => __('Files'),
                'route' => 'project.application.files',
                'active' => $currentRoute === 'project.application.files',
                'visible' => ! $application->destination?->server?->isSwarm() && auth()->user()?->can('canAccessTerminal'),
            ],
            [
                'label' => __('Deployment Logs'),
                'route' => 'project.application.deployment.index',
                'active' => str($currentRoute)->startsWith('project.application.deployment'),
            ],
            [
                'label' => __('Runtime Logs'),
                'route' => 'project.application.logs',
                'active' => $currentRoute === 'project.application.logs',
            ],
            [
                'label' => __('Git Source'),
                'route' => 'project.application.source',
                'active' => $currentRoute === 'project.application.source',
                'visible' => $application->git_based(),
            ],
            [
                'label' => __('Servers'),
                'route' => 'project.application.servers',
                'active' => $currentRoute === 'project.application.servers',
                'badge' => true,
            ],
            [
                'label' => __('Scheduled Tasks'),
                'route' => 'project.application.scheduled-tasks.show',
                'active' => str($currentRoute)->startsWith('project.application.scheduled-tasks'),
            ],
            [
                'label' => __('Webhooks'),
                'route' => 'project.application.webhooks',
                'active' => $currentRoute === 'project.application.webhooks',
            ],
            [
                'label' => __('Preview Deployments'),
                'route' => 'project.application.preview-deployments',
                'active' => $currentRoute === 'project.application.preview-deployments',
                'visible' => $application->git_based() || $application->build_pack === 'dockerimage',
            ],
            [
                'label' => __('Healthcheck'),
                'route' => 'project.application.healthcheck',
                'active' => $currentRoute === 'project.application.healthcheck',
                'visible' => $application->build_pack !== 'dockercompose',
            ],
            [
                'label' => __('Rollback'),
                'route' => 'project.application.rollback',
                'active' => $currentRoute === 'project.application.rollback',
            ],
            [
                'label' => __('Resource Limits'),
                'route' => 'project.application.resource-limits',
                'active' => $currentRoute === 'project.application.resource-limits',
                'visible' => $application->build_pack !== 'dockercompose',
            ],
            [
                'label' => __('Resource Operations'),
                'route' => 'project.application.resource-operations',
                'active' => $currentRoute === 'project.application.resource-operations',
            ],
            [
                'label' => 'Maintenance Mode',
                'route' => 'project.application.maintenance',
                'active' => $currentRoute === 'project.application.maintenance',
            ],
            [
                'label' => __('Metrics'),
                'route' => 'project.application.metrics',
                'active' => $currentRoute === 'project.application.metrics',
            ],
            [
                'label' => __('Analytics'),
                'route' => 'project.application.analytics',
                'active' => $currentRoute === 'project.application.analytics',
            ],
            [
                'label' => __('Security'),
                'route' => 'project.application.vulnerabilities',
                'active' => $currentRoute === 'project.application.vulnerabilities',
                'security' => \App\Services\ImageScan\SecurityStatus::stored($application)->status->value,
            ],
            [
                'label' => __('Tags'),
                'route' => 'project.application.tags',
                'active' => $currentRoute === 'project.application.tags',
            ],
            [
                'label' => __('Danger Zone'),
                'route' => 'project.application.danger',
                'active' => $currentRoute === 'project.application.danger',
            ],
        ];

        $configurationMenuItems = array_values(array_filter(
            $configurationMenuItems,
            fn (array $item): bool => $item['visible'] ?? true,
        ));

        // Icons follow the main sidebar's reicon set
        $menuIcons = [
            __('General') => 'settings',
            __('Domains') => 'globe',
            __('Advanced') => 'grid',
            __('Swarm') => 'destinations',
            __('Environment Variables') => 'variables',
            __('Persistent Storage') => 'storages',
            __('Backups') => 'database',
            __('Terminal') => 'browser-terminal',
            __('Files') => 'folder',
            __('Deployment Logs') => 'time-back',
            __('Runtime Logs') => 'unordered-list',
            __('Git Source') => 'sources',
            __('Servers') => 'servers',
            __('Scheduled Tasks') => 'calendar',
            __('Webhooks') => 'webhook',
            __('Preview Deployments') => 'eye',
            __('Healthcheck') => 'feedback',
            __('Rollback') => 'time-back',
            __('Resource Limits') => 'cpu',
            __('Resource Operations') => 'server-update',
            'Maintenance Mode' => 'bandage',
            __('Metrics') => 'graph',
            __('Analytics') => 'analytics',
            'Security' => 'shield-alert',
            __('Tags') => 'tags',
            __('Danger Zone') => 'danger',
        ];

        // Discord-style groups for the settings sidebar
        $menuGroups = [
            __('Settings') => [__('General'), __('Domains'), __('Environment Variables'), __('Persistent Storage'), __('Advanced'), __('Swarm'), __('Healthcheck')],
            'Observe & troubleshoot' => ['Runtime Logs', 'Deployment Logs', 'Terminal', 'Files', 'Metrics', 'Analytics', 'Security'],
            __('Deploy') => [__('Git Source'), __('Servers'), __('Preview Deployments')],
            __('Automation') => [__('Scheduled Tasks'), __('Webhooks'), __('Backups')],
            'Operations' => ['Resource Operations', 'Maintenance Mode', 'Resource Limits', 'Rollback', 'Tags'],
            __('Danger Zone') => [__('Danger Zone')],
        ];
        $groupedMenuItems = collect($menuGroups)
            ->map(fn (array $labels) => collect($labels)
                ->map(fn (string $label) => collect($configurationMenuItems)->firstWhere('label', $label))
                ->filter()
                ->values())
            ->filter(fn ($items) => $items->isNotEmpty());

        // In-page sections (cards) that the command palette can search
        $isComposeApp = $application->build_pack === 'dockercompose';
        $pageSections = [
            'project.application.configuration' => array_values(array_filter([
                ['id' => 'application-details-section', 'label' => __('Application details')],
                ['id' => 'access-section', 'label' => __('Access')],
                ['id' => 'build-pipeline-section', 'label' => __('Build & deploy')],
                $isComposeApp ? null : ['id' => 'container-section', 'label' => __('Container')],
            ])),
            'project.application.advanced' => [
                ['id' => 'advanced-build-section', 'label' => __('Build & deploy')],
                ['id' => 'advanced-container-section', 'label' => __('Container')],
                ['id' => 'advanced-proxy-section', 'label' => __('Proxy')],
            ],
            'project.application.webhooks' => [
                ['id' => 'deploy-webhook-section', 'label' => __('Deploy webhook')],
                ['id' => 'manual-git-webhooks-section', 'label' => __('Manual Git webhooks')],
            ],
            'project.application.preview-deployments' => array_values(array_filter([
                ['id' => 'preview-template-section', 'label' => __('URL template')],
                $application->build_pack === 'dockerimage'
                    ? ['id' => 'manual-preview-section', 'label' => __('Manual preview')]
                    : null,
                ['id' => 'preview-deployments-section', 'label' => __('Deployments')],
            ])),
            'project.application.resource-operations' => [
                ['id' => 'clone-resource-section', 'label' => __('Clone resource')],
                ['id' => 'move-resource-section', 'label' => __('Move resource')],
            ],
        ];

        // Pages and in-page sections that the command palette (⌘K) can search on this page
        $settingsSearchItems = settingsSearchItems($groupedMenuItems, $applicationRouteParameters, $pageSections);
    @endphp

@php
    // The main sidebar and the mobile drawer show this menu (see components/navbar.blade.php).
    registerMainNavContext(0, 'Dashboard', 'Back to the main menu', $application->name);
@endphp

{{-- Rendered twice: in the page (CSS hides it; it keeps the command palette items), and teleported into the main sidebar.
     navOnly renders only the sidebar copy, as the parent menu of a deeper page (e.g. a backup). --}}
@foreach ($navOnly ? ['main-nav'] : ['page', 'main-nav'] as $placement)
@if ($placement === 'main-nav')
@teleport('#main-nav-context-0')
<div class="nav-context-menu">
@else
<aside @class([
    'application-settings-navigation in-main-nav min-w-0',
    'is-flush' => $flush,
]) data-settings-search-items="{{ json_encode($settingsSearchItems) }}">
@endif
                <nav aria-label="{{ __('Configuration sections') }}"
                    class="grid grid-cols-1 gap-0.5">
                    @foreach ($groupedMenuItems as $groupLabel => $groupItems)
                        @unless ($loop->first)
                            <div class="my-2 border-t border-neutral-200 dark:border-white/[0.06]"
                                aria-hidden="true"></div>
                        @endunless
                        @foreach ($groupItems as $menuItem)
                            <div wire:key="{{ $placement }}-application-settings-group-{{ str($menuItem['label'])->slug() }}">
                                <a wire:key="{{ $placement }}-application-settings-link-{{ str($menuItem['label'])->slug() }}"
                                    @class([
                                        'menu-item',
                                        'menu-item-active' => $menuItem['active'],
                                    ])
                            @if ($menuItem['navigate'] ?? true) {{ wireNavigate() }} @endif
                                    href="{{ route($menuItem['route'], $applicationRouteParameters) }}"
                                    >
                                    <x-reicon :name="$menuIcons[$menuItem['label']] ?? 'settings'" class="menu-item-icon" />
                                    <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                                    @if ($menuItem['label'] === __('Files'))
                                        <x-beta-badge class="ml-auto shrink-0" />
                                    @endif
                                    <x-image-scan.security-dot :status="$menuItem['security'] ?? null" />
                                    @if ($menuItem['label'] === 'Deployment Logs')
                                        <livewire:project.application.deployment-dot :application="$application"
                                            :key="$placement.'-application-deployment-dot-'.$application->uuid" />
                                    @endif
                                    @if ($menuItem['badge'] ?? false)
                                        <span class="shrink-0">
                                            <livewire:project.application.server-status-badge :application="$application"
                                                :key="$placement.'-application-server-status-'.$application->uuid" />
                                        </span>
                                    @endif
                                </a>
                            </div>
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
