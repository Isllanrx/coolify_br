@props(['application', 'currentRoute', 'flush' => false, 'navOnly' => false])

@php
        $applicationRouteParameters = [
            'project_uuid' => $application->environment->project->uuid,
            'environment_uuid' => $application->environment->uuid,
            'application_uuid' => $application->uuid,
        ];

        $openRecommendations = \App\Enums\ApplicationRecommendation::openFor($application);
        $hasRecommendationsSection = $openRecommendations->isNotEmpty()
            || \App\Enums\ApplicationRecommendation::dismissedFor($application)->isNotEmpty();

        $configurationMenuItems = [
            [
                'label' => __('common.general'),
                'route' => 'project.application.configuration',
                'active' => $currentRoute === 'project.application.configuration',
                'recommendations' => $openRecommendations,
            ],
            [
                'label' => __('common.domains'),
                'route' => 'project.application.domains',
                'active' => $currentRoute === 'project.application.domains',
            ],
            [
                'label' => __('common.advanced'),
                'route' => 'project.application.advanced',
                'active' => $currentRoute === 'project.application.advanced',
            ],
            [
                'label' => __('common.swarm'),
                'route' => 'project.application.swarm',
                'active' => $currentRoute === 'project.application.swarm',
                'visible' => $application->destination?->server?->isSwarm(),
            ],
            [
                'label' => __('common.environment_variables'),
                'route' => 'project.application.environment-variables',
                'active' => $currentRoute === 'project.application.environment-variables',
            ],
            [
                'label' => __('common.persistent_storage'),
                'route' => 'project.application.persistent-storage',
                'active' => $currentRoute === 'project.application.persistent-storage',
            ],
            [
                'label' => __('common.backups'),
                'route' => 'project.application.backup.index',
                'active' => str($currentRoute)->startsWith('project.application.backup'),
            ],
            [
                'label' => __('common.terminal'),
                'route' => 'project.application.command',
                'active' => $currentRoute === 'project.application.command',
                'navigate' => false,
                'visible' => ! $application->destination?->server?->isSwarm() && auth()->user()?->can('canAccessTerminal'),
            ],
            [
                'label' => __('common.files'),
                'route' => 'project.application.files',
                'active' => $currentRoute === 'project.application.files',
                'visible' => ! $application->destination?->server?->isSwarm() && auth()->user()?->can('canAccessTerminal'),
            ],
            [
                'label' => __('common.deployment_logs'),
                'route' => 'project.application.deployment.index',
                'active' => str($currentRoute)->startsWith('project.application.deployment'),
            ],
            [
                'label' => __('common.runtime_logs'),
                'route' => 'project.application.logs',
                'active' => $currentRoute === 'project.application.logs',
            ],
            [
                'label' => __('common.git_source'),
                'route' => 'project.application.source',
                'active' => $currentRoute === 'project.application.source',
                'visible' => $application->git_based(),
            ],
            [
                'label' => 'Scaling',
                'route' => 'project.application.scaling',
                'active' => $currentRoute === 'project.application.scaling',
                'badge' => true,
            ],
            [
                'label' => __('common.scheduled_tasks'),
                'route' => 'project.application.scheduled-tasks.show',
                'active' => str($currentRoute)->startsWith('project.application.scheduled-tasks'),
            ],
            [
                'label' => __('common.webhooks'),
                'route' => 'project.application.webhooks',
                'active' => $currentRoute === 'project.application.webhooks',
            ],
            [
                'label' => __('common.preview_deployments'),
                'route' => 'project.application.preview-deployments',
                'active' => $currentRoute === 'project.application.preview-deployments',
                'visible' => $application->git_based() || $application->build_pack === 'dockerimage',
            ],
            [
                'label' => __('common.healthcheck'),
                'route' => 'project.application.healthcheck',
                'active' => $currentRoute === 'project.application.healthcheck',
                'visible' => $application->build_pack !== 'dockercompose',
            ],
            [
                'label' => __('common.rollback'),
                'route' => 'project.application.rollback',
                'active' => $currentRoute === 'project.application.rollback',
            ],
            [
                'label' => __('common.resource_limits'),
                'route' => 'project.application.resource-limits',
                'active' => $currentRoute === 'project.application.resource-limits',
                'visible' => $application->build_pack !== 'dockercompose',
            ],
            [
                'label' => __('common.resource_operations'),
                'route' => 'project.application.resource-operations',
                'active' => $currentRoute === 'project.application.resource-operations',
            ],
            [
                'label' => 'Maintenance Mode',
                'route' => 'project.application.maintenance',
                'active' => $currentRoute === 'project.application.maintenance',
            ],
            [
                'label' => __('common.metrics'),
                'route' => 'project.application.metrics',
                'active' => $currentRoute === 'project.application.metrics',
            ],
            [
                'label' => __('common.analytics'),
                'route' => 'project.application.analytics',
                'active' => $currentRoute === 'project.application.analytics',
            ],
            [
                'label' => __('common.security'),
                'route' => 'project.application.vulnerabilities',
                'active' => $currentRoute === 'project.application.vulnerabilities',
                'security' => \App\Services\ImageScan\SecurityStatus::stored($application)->status->value,
            ],
            [
                'label' => __('common.tags'),
                'route' => 'project.application.tags',
                'active' => $currentRoute === 'project.application.tags',
            ],
            [
                'label' => __('common.danger_zone'),
                'route' => 'project.application.danger',
                'active' => $currentRoute === 'project.application.danger',
            ],
        ];

        $configurationMenuItems = array_values(array_filter(
            $configurationMenuItems,
            fn (array $item): bool => ($item['visible'] ?? true) && $application->hasConfigurationPage($item['route']),
        ));

        // Icons follow the main sidebar's reicon set
        $menuIcons = [
            __('common.general') => 'settings',
            __('common.domains') => 'globe',
            __('common.advanced') => 'grid',
            __('common.swarm') => 'destinations',
            __('common.environment_variables') => 'variables',
            __('common.persistent_storage') => 'storages',
            __('common.backups') => 'database',
            __('common.terminal') => 'browser-terminal',
            __('common.files') => 'folder',
            __('common.deployment_logs') => 'time-back',
            __('common.runtime_logs') => 'unordered-list',
            __('common.git_source') => 'sources',
            'Scaling' => 'servers',
            __('common.scheduled_tasks') => 'calendar',
            __('common.webhooks') => 'webhook',
            __('common.preview_deployments') => 'eye',
            __('common.healthcheck') => 'feedback',
            __('common.rollback') => 'time-back',
            __('common.resource_limits') => 'cpu',
            __('common.resource_operations') => 'server-update',
            'Maintenance Mode' => 'bandage',
            __('common.metrics') => 'graph',
            __('common.analytics') => 'analytics',
            'Security' => 'shield-alert',
            __('common.tags') => 'tags',
            __('common.danger_zone') => 'danger',
        ];

        // Discord-style groups for the settings sidebar
        $menuGroups = [
            __('common.settings') => [__('common.general'), __('common.domains'), __('common.environment_variables'), __('common.persistent_storage'), __('common.advanced'), __('common.swarm'), __('common.healthcheck')],
            'Observe & troubleshoot' => ['Runtime Logs', 'Deployment Logs', 'Terminal', 'Files', 'Metrics', 'Analytics', 'Security'],
            'Deploy' => ['Git Source', 'Scaling', 'Preview Deployments'],
            __('common.automation') => [__('common.scheduled_tasks'), __('common.webhooks'), __('common.backups')],
            'Operations' => ['Resource Operations', 'Maintenance Mode', 'Resource Limits', 'Rollback', 'Tags'],
            __('common.danger_zone') => [__('common.danger_zone')],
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
                $hasRecommendationsSection ? ['id' => 'recommendations-section', 'label' => 'Recommendations'] : null,
                ['id' => 'application-details-section', 'label' => __('common.application_details')],
                ['id' => 'access-section', 'label' => __('common.access')],
                ['id' => 'build-pipeline-section', 'label' => __('common.build_deploy')],
                $isComposeApp ? null : ['id' => 'container-section', 'label' => __('common.container')],
            ])),
            'project.application.advanced' => [
                ['id' => 'advanced-build-section', 'label' => __('common.build_deploy')],
                ['id' => 'advanced-container-section', 'label' => __('common.container')],
                ['id' => 'advanced-proxy-section', 'label' => __('common.proxy')],
            ],
            'project.application.webhooks' => [
                ['id' => 'deploy-webhook-section', 'label' => __('common.deploy_webhook')],
                ['id' => 'manual-git-webhooks-section', 'label' => __('common.manual_git_webhooks')],
            ],
            'project.application.preview-deployments' => array_values(array_filter([
                ['id' => 'preview-template-section', 'label' => __('common.url_template')],
                $application->build_pack === 'dockerimage'
                    ? ['id' => 'manual-preview-section', 'label' => __('common.manual_preview')]
                    : null,
                ['id' => 'preview-deployments-section', 'label' => __('common.deployments')],
            ])),
            'project.application.resource-operations' => [
                ['id' => 'clone-resource-section', 'label' => __('common.clone_resource')],
                ['id' => 'move-resource-section', 'label' => __('common.move_resource')],
            ],
        ];

        // Pages that the user can star (components/starred-menu)
        $starrableMenuItems = collect($configurationMenuItems)->map(fn (array $item): array => [
            'key' => $item['route'],
            'label' => $item['label'],
            'icon' => $menuIcons[$item['label']] ?? 'settings',
            'href' => route($item['route'], $applicationRouteParameters),
            'active' => $item['active'],
            'navigate' => $item['navigate'] ?? true,
        ])->all();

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
                <nav aria-label="{{ __('common.configuration_sections') }}"
                    class="grid grid-cols-1 gap-0.5">
                    <x-starred-menu.group menu="application" :items="$starrableMenuItems" />
                    @foreach ($groupedMenuItems as $groupLabel => $groupItems)
                        @unless ($loop->first)
                            <div class="my-2 border-t border-neutral-200 dark:border-white/[0.06]"
                                aria-hidden="true"></div>
                        @endunless
                        @foreach ($groupItems as $menuItem)
                            <div wire:key="{{ $placement }}-application-settings-group-{{ str($menuItem['label'])->slug() }}">
                                <div class="starred-menu-row">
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
                                    @if ($menuItem['label'] === __('common.files'))
                                        <x-experimental-icon class="ml-auto shrink-0" />
                                    @endif
                                    @if (filled($menuItem['recommendations'] ?? null))
                                        <x-attention-mark :label="$menuItem['recommendations']->count().' '.str('recommendation')->plural($menuItem['recommendations']->count())" />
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
                                <x-starred-menu.toggle menu="application" :page="$menuItem['route']" :label="$menuItem['label']" />
                                </div>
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
