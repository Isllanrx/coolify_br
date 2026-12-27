@props(['database', 'currentRoute', 'navOnly' => false])

@php
    $databaseRouteParameters = [
        'project_uuid' => $database->environment->project->uuid,
        'environment_uuid' => $database->environment->uuid,
        'database_uuid' => $database->uuid,
    ];

    $configurationItems = collect([
        ['label' => __('common.general'), 'route' => 'project.database.configuration', 'icon' => 'settings'],
        ['label' => __('common.environment_variables'), 'route' => 'project.database.environment-variables', 'icon' => 'variables'],
        ['label' => __('common.persistent_storage'), 'route' => 'project.database.persistent-storage', 'icon' => 'storages'],
        ['label' => __('common.backups'), 'route' => 'project.database.backup.index', 'icon' => 'database', 'visible' => $database->isBackupSolutionAvailable()],
        ['label' => __('common.servers'), 'route' => 'project.database.servers', 'icon' => 'servers'],
        ['label' => __('common.runtime_logs'), 'route' => 'project.database.logs', 'icon' => 'unordered-list', 'navigate' => false],
        ['label' => __('common.terminal'), 'route' => 'project.database.command', 'icon' => 'browser-terminal', 'navigate' => false, 'visible' => auth()->user()?->can('canAccessTerminal')],
        ['label' => __('common.files'), 'route' => 'project.database.files', 'icon' => 'folder', 'visible' => auth()->user()?->can('canAccessTerminal')],
        ['label' => __('common.webhooks'), 'route' => 'project.database.webhooks', 'icon' => 'webhook'],
        ['label' => __('common.healthcheck'), 'route' => 'project.database.healthcheck', 'icon' => 'feedback'],
        ['label' => __('common.resource_limits'), 'route' => 'project.database.resource-limits', 'icon' => 'cpu'],
        ['label' => __('common.resource_operations'), 'route' => 'project.database.resource-operations', 'icon' => 'server-update'],
        ['label' => __('common.metrics'), 'route' => 'project.database.metrics', 'icon' => 'graph'],
        ['label' => 'Security', 'route' => 'project.database.vulnerabilities', 'icon' => 'shield-alert',
            'security' => \App\Services\ImageScan\SecurityStatus::stored($database)->status->value],
        ['label' => __('common.tags'), 'route' => 'project.database.tags', 'icon' => 'tags'],
        ['label' => __('common.danger_zone'), 'route' => 'project.database.danger', 'icon' => 'danger'],
    ])->filter(fn (array $item): bool => $item['visible'] ?? true)
        ->map(fn (array $item): array => [
            ...$item,
            'active' => $currentRoute === $item['route']
                || ($item['route'] === 'project.database.backup.index'
                    && str($currentRoute)->startsWith('project.database.backup')),
        ]);

    $menuGroups = [
        __('common.settings') => [__('common.general'), __('common.environment_variables'), __('common.persistent_storage'), __('common.healthcheck')],
        'Observe & troubleshoot' => ['Runtime Logs', 'Terminal', 'Files', 'Metrics', 'Security'],
        __('common.deploy') => [__('common.servers')],
        'Automation' => ['Webhooks', 'Backups'],
        __('common.operations') => [__('common.resource_operations'), __('common.resource_limits'), __('common.tags')],
        __('common.danger_zone') => [__('common.danger_zone')],
    ];

    $groupedItems = collect($menuGroups)
        ->map(fn (array $labels) => collect($labels)
            ->map(fn (string $label) => $configurationItems->firstWhere('label', $label))
            ->filter()
            ->values())
        ->filter(fn ($items) => $items->isNotEmpty());

    $pageSections = array_values(array_filter([
        ['id' => 'database-details-section', 'label' => __('common.database_details')],
        $database->type() === 'standalone-sqlite' ? null : ['id' => 'access-section', 'label' => __('common.access')],
        ['id' => 'container-section', 'label' => __('common.container')],
        $database->type() === 'standalone-postgresql'
            ? ['id' => 'initialization-scripts-section', 'label' => __('common.initialization_scripts')]
            : null,
    ]));
@endphp

@php
    // Pages that the user can star (components/starred-menu)
    $starrableMenuItems = $configurationItems->map(fn (array $item): array => [
        'key' => $item['route'],
        'label' => $item['label'],
        'icon' => $item['icon'],
        'href' => route($item['route'], $databaseRouteParameters),
        'active' => $item['active'],
        'navigate' => $item['navigate'] ?? true,
    ])->values()->all();

    // The main sidebar and the mobile drawer show this menu (see components/navbar.blade.php).
    registerMainNavContext(0, 'Dashboard', 'Back to the main menu', $database->name);
@endphp

{{-- Rendered twice: in the page (CSS hides it; it keeps the command palette items), and teleported into the main sidebar.
     navOnly renders only the sidebar copy, as the parent menu of a deeper page (e.g. a backup). --}}
@foreach ($navOnly ? ['main-nav'] : ['page', 'main-nav'] as $placement)
@if ($placement === 'main-nav')
@teleport('#main-nav-context-0')
<div class="nav-context-menu">
@else
<aside class="application-settings-navigation in-main-nav min-w-0"
    data-settings-search-items="{{ json_encode(settingsSearchItems($groupedItems, $databaseRouteParameters, ['project.database.configuration' => $pageSections])) }}">
@endif
    <nav aria-label="{{ __('common.database_settings') }}"
        class="grid grid-cols-1 gap-0.5">
        <x-starred-menu.group menu="database" :items="$starrableMenuItems" />
        @foreach ($groupedItems as $groupLabel => $groupItems)
            @unless ($loop->first)
                <div class="my-2 border-t border-neutral-200 dark:border-white/[0.06]" aria-hidden="true"></div>
            @endunless
            @foreach ($groupItems as $menuItem)
                <div class="starred-menu-row">
                <a @class(['menu-item', 'menu-item-active' => $menuItem['active']])
                    @if ($menuItem['navigate'] ?? true) {{ wireNavigate() }} @endif
                    href="{{ route($menuItem['route'], $databaseRouteParameters) }}">
                    <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                    <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                    @if ($menuItem['label'] === __('common.files'))
                        <x-experimental-icon class="ml-auto shrink-0" />
                    @endif
                    <x-image-scan.security-dot :status="$menuItem['security'] ?? null" />
                </a>
                <x-starred-menu.toggle menu="database" :page="$menuItem['route']" :label="$menuItem['label']" />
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
