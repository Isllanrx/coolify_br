<div class="runtime-logs-page">
    <x-slot:title>
        {{ data_get_str($resource, 'name')->limit(10) }} > {{ __('common.logs') }} | Coolify
    </x-slot>

    @if ($type === 'application')
        <livewire:project.shared.configuration-checker :resource="$resource" />
        <livewire:project.application.heading :application="$resource" wire:key="application-heading-logs" />
    @elseif ($type === 'database')
        <livewire:project.database.heading :database="$resource" />
    @elseif ($type === 'service')
        <livewire:project.service.heading :service="$resource" :parameters="$parameters" :query="$query"
            title="{{ __('common.logs') }}" />
    @endif

    @php
        $archives ??= [];
        $archiveOffServers ??= collect();
        $archiveOptions ??= [];
        $selectedArchive ??= null;
        $totalContainers = collect($serverContainers)->flatten(1)->count();
        $functionalServers = $servers->filter(fn ($server) => $server->isFunctional());
        $logsUnavailable = $containersLoaded && $archives === [] && (
            $servers->isEmpty()
            || $functionalServers->isEmpty()
            || $totalContainers === 0
        );
        $logTargets = $targets ?? null;
        $logSources = is_array($logTargets) ? ($logTargets['sources'] ?? []) : [];
        $primarySource = $logSources[0] ?? null;
        $selectedLogServer = is_array($primarySource)
            ? $servers->firstWhere('uuid', $primarySource['server'])
            : null;
    @endphp

    @if (in_array($type, ['application', 'database', 'service'], true))
        <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0">
            <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
                @if ($type === 'application')
                    <x-application.configuration-sidebar :application="$resource" current-route="project.application.logs" />
                @elseif ($type === 'database')
                    <x-database.configuration-sidebar :database="$resource" current-route="project.database.logs" />
                @else
                    <x-service.configuration-sidebar :service="$resource" current-route="project.service.logs" />
                @endif
                <div class="runtime-logs-column min-w-0">
    @endif

    <div wire:loading.block wire:target="loadAllContainers" class="hidden w-full">
        <x-skeleton.logs />
    </div>

    <div class="w-full" x-init="if (! $wire.containersLoaded) { $wire.loadAllContainers() }"
        wire:loading.remove wire:target="loadAllContainers">
        @foreach ($archiveOffServers as $archiveOffServer)
            <x-callout type="info" :title="__('project.logs_of_removed_containers_are_not')" class="mb-4">
                {{ $archiveOffServer->name }} deletes the logs of a container when the container is removed.
                Turn on <a class="underline" href="{{ route('server.sentinel', ['server_uuid' => $archiveOffServer->uuid]) }}" {{ wireNavigate() }}>{{ __('common.keep_logs_of_removed_containers') }}</a>
                {{ __('project.to_read_them_here_later') }}
            </x-callout>
        @endforeach
        @if (! $containersLoaded)
            <x-skeleton.logs />
        @elseif ($logsUnavailable)
            @if ($servers->isEmpty())
                <x-empty size="lg" :title="__('project.runtime_logs_unavailable')"
                    :description="__('project.connect_and_validate_a_server_before')"
                    icon-name="file-content" />
            @elseif ($functionalServers->isEmpty())
                <x-empty size="lg" :title="__('project.runtime_logs_unavailable')"
                    :description="__('project.no_functional_servers_are_available_so')"
                    icon-name="file-content" />
            @elseif (count($serverErrors) > 0)
                <x-empty size="lg" :title="__('project.runtime_logs_unavailable')"
                    :description="__('project.could_not_load_containers_first', ['first' => collect($serverErrors)->first()])"
                    icon-name="file-content" />
            @else
                <x-empty size="lg" :title="__('project.runtime_logs_unavailable')"
                    :description="__('project.no_containers_are_running_so_there')"
                    icon-name="file-content" />
            @endif
        @else
            <div class="runtime-logs-workspace">
                @foreach ($servers as $serverModel)
                    @if (! $serverModel->isFunctional())
                        <x-callout type="warning" :title="__('project.server_unavailable')">
                            {{ $serverModel->name }} {{ __('project.is_not_functional_so_its_container') }}
                        </x-callout>
                    @elseif (isset($serverErrors[$serverModel->id]))
                        <x-callout type="warning" :title="__('project.could_not_load_containers')">
                            {{ $serverModel->name }}: {{ $serverErrors[$serverModel->id] }}
                        </x-callout>
                    @endif
                @endforeach

                @php
                    $showArchivePicker = count($archiveOptions) > 1 || ($archiveOptions !== [] && $logSources !== []);
                    $showDeploymentPicker = ! $selectedArchive && $logSources !== [] && count($logTargets['deployments']) > 1;
                    $showServicePicker = ! $selectedArchive && $logSources !== [] && count($logTargets['services']) > 1;
                @endphp
                @if ($showArchivePicker || $showDeploymentPicker || $showServicePicker)
                    <div class="flex shrink-0 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                        @if ($showArchivePicker)
                            <div class="w-full sm:w-60" wire:key="runtime-logs-archives">
                                <x-forms.listbox id="archive" :label="__('common.container')" live searchable portal
                                    searchPlaceholder="Search containers" :options="$archiveOptions" />
                            </div>
                        @endif
                        @if ($showDeploymentPicker)
                            <div class="w-full sm:w-60" wire:key="runtime-logs-deployments">
                                <x-forms.listbox id="pullRequestId" :label="__('common.deployment')" live searchable portal
                                    :searchPlaceholder="__('common.search_deployments')" :options="$logTargets['deployments']" />
                            </div>
                        @endif
                        @if ($showServicePicker)
                            <div class="w-full sm:w-60" wire:key="runtime-logs-services">
                                <x-forms.listbox id="service" :label="__('common.service')" live searchable portal
                                    :searchPlaceholder="__('project.search_services')" :options="$logTargets['services']" />
                            </div>
                        @endif
                    </div>
                @endif

                @if ($selectedArchive && $archiveServer)
                    <x-callout type="info" :title="__('project.removed_container')">
                        {{ __('project.selected_archive_no_longer_exists_these', ['selected_archive' => $selectedArchive['container'], 'name' => $archiveServer->name]) }}
                    </x-callout>
                    <livewire:project.shared.get-logs
                        wire:key="runtime-logs-archive-{{ $selectedArchive['server'] }}-{{ $selectedArchive['file'] }}"
                        :server="$archiveServer"
                        :resource="$resource"
                        :container="$selectedArchive['container']"
                        :archive-file="$selectedArchive['file']"
                        :collapsible="false"
                        :fill="true" />
                @elseif ($selectedLogServer && $logSources !== [])
                    <livewire:project.shared.get-logs
                        wire:key="runtime-logs-{{ $logTargets['streamKey'] }}"
                        :server="$selectedLogServer"
                        :resource="$resource"
                        :container="$primarySource['container']"
                        :sources="count($logSources) > 1 ? $logSources : []"
                        :collapsible="false"
                        :fill="true" />
                @else
                    <x-empty size="lg" :title="__('project.runtime_logs_unavailable')"
                        :description="__('project.no_containers_are_running_so_there')"
                        icon-name="file-content" />
                @endif
            </div>
        @endif
    </div>
    @if (in_array($type, ['application', 'database', 'service'], true))
                </div>
            </div>
        </section>
    @endif
</div>
