<?php
$rangeListboxOptions = [
    ['value' => '24h', 'label' => __('common.last_24_hours')],
    ['value' => '7d', 'label' => __('common.last_7_days')],
    ['value' => '30d', 'label' => __('common.last_30_days')],
];

$dimensionLabels = [
    'referer' => __('common.referrers'),
    'browser' => __('common.browsers'),
    'os' => __('common.operating_systems'),
];

$approxBadge = fn (string $tooltip) => '<span title="'.e($tooltip).'" class="ml-1.5 inline-flex items-center rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-medium tracking-wide text-amber-700 uppercase dark:bg-amber-500/10 dark:text-amber-400">'.e(__('common.approximate')).'</span>';

$serverListboxOptions = array_merge(
    [['value' => '', 'label' => __('common.all_servers')]],
    collect($serverOptions)->map(fn ($name, $uuid) => ['value' => $uuid, 'label' => $name])->values()->all(),
);
$appListboxOptions = array_merge(
    [['value' => '', 'label' => __('common.all_resources')]],
    $appGroupedOptions,
);
?>
<div class="flex w-full min-w-0 flex-col gap-6">
    @if ($scopedServerUuid === null)
        <x-slot:title>
            {{ __('common.analytics') }} | Coolify
        </x-slot>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-4">
        @if ($scopedServerUuid === null)
            <div class="min-w-0">
                <h1 class="min-w-0 text-[24px]! leading-7! font-semibold! tracking-tight!">{{ __('common.analytics') }}</h1>
                <p class="mt-1 text-[13px] text-neutral-500 dark:text-fg-dim">
                    {{ __('common.request_traffic_across_every_application_and') }}
                </p>
            </div>
        @endif

        @if ($servers->isNotEmpty() && $overview)
            <div class="flex flex-wrap items-center gap-2">
                @if ($scopedServerUuid === null)
                    <div class="relative w-full transition-opacity sm:w-52"
                        wire:loading.class="pointer-events-none opacity-60" wire:target="serverUuid">
                        <x-forms.listbox id="serverUuid" live :options="$serverListboxOptions" :placeholder="__('common.all_servers')" />
                        <div class="absolute inset-0 hidden items-center justify-center rounded-lg bg-white/70 dark:bg-base/70"
                            wire:loading.flex wire:target="serverUuid">
                            <x-loading compact :aria-label="__('common.loading_analytics')" />
                        </div>
                    </div>
                @endif
                {{-- Re-key on the server filter so the application listbox re-initializes with the
                     newly-scoped options (and reset value) instead of showing stale Alpine state. --}}
                <div class="relative w-full transition-opacity sm:w-52" wire:key="app-filter-{{ $serverUuid }}"
                    wire:loading.class="pointer-events-none opacity-60" wire:target="appUuid">
                    <x-forms.listbox id="appUuid" live :options="$appListboxOptions" :placeholder="__('common.all_resources')" />
                    <div class="absolute inset-0 hidden items-center justify-center rounded-lg bg-white/70 dark:bg-base/70"
                        wire:loading.flex wire:target="appUuid">
                        <x-loading compact :aria-label="__('common.loading_analytics')" />
                    </div>
                </div>

                <div class="flex w-full items-center gap-2 sm:ml-auto sm:w-auto">
                    <div class="relative w-full transition-opacity sm:w-44"
                        wire:loading.class="pointer-events-none opacity-60" wire:target="setRange">
                        <x-forms.listbox id="range" onChange="setRange" :onChangeArgs="[]" :options="$rangeListboxOptions" />
                        <div class="absolute inset-0 hidden items-center justify-center rounded-lg bg-white/70 dark:bg-base/70"
                            wire:loading.flex wire:target="setRange">
                            <x-loading compact :aria-label="__('common.loading_analytics')" />
                        </div>
                    </div>
                    <x-live-toggle :active="$live" storageKey="traffic-live" :title="__('common.turn_live_refresh_on_or_off')" />
                </div>
            </div>
        @endif
    </div>

    {{-- Nudge: enabled-eligible servers that haven't turned traffic analytics on yet. --}}
    @if ($scopedServerUuid === null && ! empty($eligibleDisabledServers))
        <div wire:key="analytics-traffic-nudge" x-data="{ dismissed: localStorage.getItem('traffic-nudge-{{ $nudgeKey }}') === '1' }" x-show="!dismissed" x-cloak
            class="flex items-start gap-3 rounded-xl border border-neutral-200 bg-white px-4 py-3 shadow-sm dark:border-white/[0.08] dark:bg-white/[0.025]">
            <div class="min-w-0 flex-1">
                <p class="text-[12px] font-semibold text-black dark:text-fg">
                    {{ count($eligibleDisabledServers) === 1 ? __('common.1_server_can_start_collecting_traffic') : __('common.count_servers_can_start_collecting_traffic', ['count' => count($eligibleDisabledServers)]) }}
                </p>
                <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-fg-dim">
                    {{ __('common.enabling_regenerates_the_proxy_config_and') }}
                    {{ __('common.works_with_traefik_caddy') }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if (count($eligibleDisabledServers) === 1)
                    <a class="button" href="{{ route('server.analytics', ['server_uuid' => $eligibleDisabledServers[0]['uuid']]) }}" {{ wireNavigate() }}>
                        {{ __('common.set_up_on') }} {{ \Illuminate\Support\Str::limit($eligibleDisabledServers[0]['name'], 16) }}
                    </a>
                @else
                    <a class="button" href="{{ route('server.index') }}" {{ wireNavigate() }}>
                        {{ __('common.view_servers') }}
                    </a>
                @endif
                <button type="button" title="{{ __('common.dismiss') }}"
                    @click="dismissed = true; localStorage.setItem('traffic-nudge-{{ $nudgeKey }}', '1')"
                    class="flex h-6 w-6 items-center justify-center rounded-md text-neutral-400 transition-colors hover:text-black dark:text-fg-faint dark:hover:text-fg">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M6 18L18 6" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    @if ($servers->isEmpty())
        @if ($scopedServerUuid === null)
            <x-empty size="sm" :title="__('common.traffic_analytics_is_not_enabled')"
                :description="__('common.enable_traffic_analytics_on_a_server')"
                icon-name="analytics">
                <x-slot:contents>
                    <a class="button" href="{{ route('server.index') }}" {{ wireNavigate() }}>
                        {{ __('common.view_servers') }}
                    </a>
                </x-slot:contents>
            </x-empty>
        @endif
    @elseif (! $overview)
        <x-empty size="sm" :title="__('common.no_analytics_data_yet')"
            :description="__('common.we_could_not_load_traffic_analytics')"
            icon-name="analytics" />
    @else
        @if ($live)
            <div wire:poll.60s="loadData" class="hidden"></div>
        @endif

        {{-- KPIs --}}
        <x-application.settings-section id="analytics-overview-section" :title="__('common.overview')"
            :helper="__('common.aggregate_request_volume_for_the_selected')">
            <div class="grid grid-cols-2 gap-px overflow-hidden rounded-lg bg-neutral-200 sm:grid-cols-3 lg:grid-cols-5 dark:bg-white/[0.07]">
                <div class="flex flex-col bg-[var(--coollabs-base)] px-4 py-3">
                    <span class="text-[11px] font-medium tracking-wide text-neutral-500 uppercase dark:text-fg-dim">{{ __('common.requests') }}</span>
                    <span class="mt-1 text-xl font-semibold text-black tabular-nums dark:text-fg" title="{{ __('common.count_requests', ['count' => number_format($overview['requests'] ?? 0)]) }}">{{ compactNumber($overview['requests'] ?? 0) }}</span>
                    <div class="mt-auto pt-3">
                        @include('livewire.traffic._sparkline', [
                            'id' => $chartId.'-spark-requests',
                            'initial' => $this->requestsSpark(),
                            'colorVar' => '--chart-status-3xx',
                            'event' => 'refreshChartData-'.$chartId.'-status',
                            'key' => 'requestsSpark',
                        ])
                    </div>
                </div>
                <div class="flex flex-col bg-[var(--coollabs-base)] px-4 py-3">
                    <span class="flex items-center text-[11px] font-medium tracking-wide text-neutral-500 uppercase dark:text-fg-dim">
                        {{ __('common.unique_visitors') }}
                        @if ($uniquesApproximate)
                            {!! $approxBadge(__('common.summed_across_servers_or_services_visitors')) !!}
                        @endif
                    </span>
                    <span class="mt-1 text-xl font-semibold text-black tabular-nums dark:text-fg" title="{{ __('common.count_unique_visitors', ['count' => number_format($overview['uniqueVisitors'] ?? 0)]) }}">{{ compactNumber($overview['uniqueVisitors'] ?? 0) }}</span>
                    <div class="mt-auto pt-3">
                        @include('livewire.traffic._sparkline', [
                            'id' => $chartId.'-spark-visitors',
                            'initial' => $this->uniquesSpark(),
                            'colorVar' => '--chart-status-2xx',
                            'event' => 'refreshChartData-'.$chartId.'-status',
                            'key' => 'uniquesSpark',
                        ])
                    </div>
                </div>
                <div class="flex flex-col bg-[var(--coollabs-base)] px-4 py-3">
                    <span class="text-[11px] font-medium tracking-wide text-neutral-500 uppercase dark:text-fg-dim">{{ __('common.bandwidth') }}</span>
                    <span class="mt-1 text-xl font-semibold text-black tabular-nums dark:text-fg">{{ formatBytes($this->bandwidthBytes()) }}</span>
                    <div class="mt-auto pt-3">
                        @include('livewire.traffic._sparkline', [
                            'id' => $chartId.'-spark-bandwidth',
                            'initial' => $this->bandwidthSpark(),
                            'colorVar' => '--chart-spark-bandwidth',
                            'event' => 'refreshChartData-'.$chartId.'-status',
                            'key' => 'bandwidthSpark',
                        ])
                    </div>
                </div>
                <div class="flex flex-col bg-[var(--coollabs-base)] px-4 py-3">
                    <span class="text-[11px] font-medium tracking-wide text-neutral-500 uppercase dark:text-fg-dim">{{ __('common.error_rate') }}</span>
                    <span class="mt-1 text-xl font-semibold text-black tabular-nums dark:text-fg">{{ $this->errorRate() }}%</span>
                    <div class="mt-auto pt-3">
                        @include('livewire.traffic._sparkline', [
                            'id' => $chartId.'-spark-errors',
                            'initial' => $this->errorsSpark(),
                            'colorVar' => '--chart-status-5xx',
                            'event' => 'refreshChartData-'.$chartId.'-status',
                            'key' => 'errorsSpark',
                        ])
                    </div>
                </div>
                <div class="col-span-2 flex flex-col bg-[var(--coollabs-base)] px-4 py-3 sm:col-span-1">
                    <span class="flex items-center text-[11px] font-medium tracking-wide text-neutral-500 uppercase dark:text-fg-dim">
                        {{ __('common.p95_latency') }}
                        @if ($latencyApproximate)
                            {!! $approxBadge(__('common.highest_p95_latency_across_servers_or')) !!}
                        @endif
                    </span>
                    <span class="mt-1 text-xl font-semibold text-black tabular-nums dark:text-fg">{{ formatLatency($overview['latencyP95'] ?? 0) }}</span>
                    <div class="mt-auto pt-3">
                        @include('livewire.traffic._sparkline', [
                            'id' => $chartId.'-spark-latency',
                            'initial' => $this->latencySpark(),
                            'colorVar' => '--chart-status-4xx',
                            'event' => 'refreshChartData-'.$chartId.'-status',
                            'key' => 'latencySpark',
                        ])
                    </div>
                </div>
            </div>
        </x-application.settings-section>

        {{-- Requests over time (single area series). --}}
        <x-application.settings-section id="analytics-requests-section" :title="__('common.requests')" flush
            :helper="__('common.total_request_volume_over_time_for')">
            @include('livewire.traffic._requests-chart')
        </x-application.settings-section>

        {{-- Status codes: stacked bar of responses by status class. --}}
        <x-application.settings-section id="analytics-status-codes-section" :title="__('common.status_codes')"
            :helper="__('common.share_of_responses_by_http_status')">
            @include('livewire.traffic._status-codes')
        </x-application.settings-section>

        {{-- Top applications + Top hosts side by side; Top paths spans full width below.
             When filtered to one app, only Top paths applies. --}}
        <div @class(['grid grid-cols-1 gap-6', 'lg:grid-cols-2' => $appUuid === ''])>
            @if ($appUuid === '')
                <x-application.settings-section id="analytics-hosts-section" :title="__('common.top_hosts')"
                    :helper="__('common.served_hostnames_ranked_by_request_volume')" flush>
                    @include('livewire.traffic._hosts-list', ['hosts' => $topHosts])
                </x-application.settings-section>

                <x-application.settings-section id="analytics-apps-section" :title="__('common.top_applications')"
                    :helper="__('common.applications_and_services_ranked_by_request')" flush>
                    @if (empty($topApps))
                        <x-empty size="sm" :title="__('common.no_application_data')"
                            :description="__('common.no_per_application_requests_were_recorded')"
                            icon-name="unordered-list" />
                    @else
                        @php $maxAppRequests = max(1, (int) collect($topApps)->max('requests')); @endphp
                        {{-- Keyed so the lazy-load morph does not reuse the placeholder skeleton nodes. --}}
                        <div wire:key="analytics-apps-table" x-data="trafficTable()">
                            <div class="flex items-center gap-3 px-4 py-2 text-[11px] font-medium text-neutral-500 dark:text-fg-dim">
                                @include('livewire.traffic._sort-header', ['column' => 'name', 'label' => __('common.application_service'), 'text' => true, 'class' => 'min-w-0 flex-1'])
                                <span class="hidden w-16 shrink-0 sm:inline" aria-hidden="true"></span>
                                @include('livewire.traffic._sort-header', ['column' => 'requests', 'label' => __('common.requests'), 'class' => 'w-16 shrink-0'])
                                @include('livewire.traffic._sort-header', ['column' => 'bytesOut', 'label' => __('common.bandwidth'), 'class' => 'hidden w-16 shrink-0 sm:inline-flex', 'title' => __('common.total_response_data_sent')])
                                <span class="size-3.5 shrink-0" aria-hidden="true"></span>
                            </div>
                            <div class="flex flex-col">
                            @foreach ($topApps as $row)
                                @php
                                    $appHref = $row['link'] ?? null;
                                    $appWidth = min(100, round(($row['requests'] / $maxAppRequests) * 100, 1));
                                @endphp
                                <{{ $appHref ? 'a' : 'div' }} wire:key="analytics-app-{{ $row['uuid'] }}"
                                    @if ($appHref) href="{{ $appHref }}" {{ wireNavigate() }} @endif
                                    data-row="{{ json_encode(['name' => (string) $row['name'], 'requests' => (int) $row['requests'], 'bytesOut' => (int) $row['bandwidth']]) }}"
                                    x-show="shown($el)"
                                    class="flex min-h-11 items-center gap-3 border-t border-neutral-200 px-4 py-2 transition-colors hover:bg-neutral-50 dark:border-white/[0.07] dark:hover:bg-white/[0.03]">
                                    <span class="flex min-w-0 flex-1 items-baseline gap-1.5">
                                        <span class="truncate text-[12px] text-black dark:text-fg">{{ $row['name'] }}</span>
                                        @if (! empty($row['isService']))
                                            <span class="shrink-0 text-[10px] font-medium tracking-wide text-neutral-400 uppercase dark:text-fg-faint">{{ __('common.service') }}</span>
                                        @endif
                                        @if (! empty($row['domain']))
                                            <span class="hidden truncate text-[11px] text-neutral-400 sm:inline dark:text-fg-faint">{{ $row['domain'] }}</span>
                                        @endif
                                    </span>
                                    <div class="hidden h-1 w-16 shrink-0 overflow-hidden rounded-full bg-neutral-100 sm:block dark:bg-white/[0.06]">
                                        <div class="h-full rounded-full bg-[var(--chart-status-3xx)]" style="width: {{ $appWidth }}%;"></div>
                                    </div>
                                    <span class="w-16 shrink-0 text-right text-[12px] font-medium tabular-nums text-black dark:text-fg"
                                        title="{{ __('common.count_requests', ['count' => number_format($row['requests'])]) }}">{{ compactNumber($row['requests']) }}</span>
                                    <span class="hidden w-16 shrink-0 text-right text-[11px] tabular-nums text-neutral-400 sm:inline dark:text-fg-faint">{{ formatBytes($row['bandwidth']) }}</span>
                                    @if ($appHref)
                                        <svg class="size-3.5 shrink-0 text-neutral-300 dark:text-fg-faint" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    @else
                                        <span class="size-3.5 shrink-0" aria-hidden="true"></span>
                                    @endif
                                </{{ $appHref ? 'a' : 'div' }}>
                            @endforeach
                            </div>
                            @include('livewire.traffic._pager')
                        </div>
                    @endif
                </x-application.settings-section>
            @endif
        </div>

        {{-- Top paths (full width). --}}
        <x-application.settings-section id="analytics-paths-section" :title="__('common.top_paths')"
            :helper="__('common.most_requested_paths_for_the_selected')" flush>
            @include('livewire.traffic._paths-list', ['paths' => $topPaths])
        </x-application.settings-section>

        {{-- Locations (countries and cities) --}}
        @include('livewire.traffic._geo', [
            'countries' => data_get($breakdowns, 'country', []),
            'cities' => trafficCityRows(data_get($breakdowns, 'city', [])),
            'attribution' => $attribution,
        ])

        {{-- Requests by device type (donut) + HTTP versions / cache / status. --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-application.settings-section id="analytics-device-section" :title="__('common.requests_by_device_type')"
                :helper="__('common.share_of_requests_by_client_device')">
                @php $deviceChart = $this->deviceChartData(); @endphp
                @include('livewire.traffic._device-chart', [
                    'labels' => $deviceChart['labels'],
                    'series' => $deviceChart['series'],
                ])
            </x-application.settings-section>

            @include('livewire.traffic._breakdown-section', [
                'dimension' => 'protocol',
                'label' => __('common.top_http_versions'),
                'rows' => data_get($breakdowns, 'protocol', []),
                'helper' => __('common.request_volume_by_negotiated_http_protocol'),
            ])
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @include('livewire.traffic._breakdown-section', [
                'dimension' => 'cache',
                'label' => __('common.top_cache_statuses'),
                'rows' => data_get($breakdowns, 'cache', []),
                'helper' => __('common.reverse_proxy_cache_outcome_hit_miss'),
            ])
            @include('livewire.traffic._breakdown-section', [
                'dimension' => 'status',
                'label' => __('common.top_status_codes'),
                'rows' => data_get($breakdowns, 'status', []),
                'helper' => __('common.most_frequent_http_response_status_codes'),
            ])
        </div>

        {{-- Referrers / browsers / OS / AI agents / IPs, two per row. --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($dimensionLabels as $dimension => $label)
                @include('livewire.traffic._breakdown-section', [
                    'dimension' => $dimension,
                    'label' => $label,
                    'rows' => data_get($breakdowns, $dimension, []),
                ])
            @endforeach
            @include('livewire.traffic._breakdown-section', [
                'dimension' => 'agent',
                'label' => __('common.ai_agents_bots'),
                'rows' => data_get($breakdowns, 'agent', []),
                'helper' => __('common.bot_and_ai_crawler_traffic_gptbot'),
            ])
            @php($ipModeEnum = \App\Enums\TrafficIpMode::tryFrom($ipMode) ?? \App\Enums\TrafficIpMode::Full)
            @if ($ipModeEnum !== \App\Enums\TrafficIpMode::Off)
                @include('livewire.traffic._breakdown-section', [
                    'dimension' => 'ip',
                    'label' => $ipModeEnum->breakdownLabel(),
                    'rows' => data_get($breakdowns, 'ip', []),
                    'helper' => $ipModeEnum->breakdownHelper(),
                ])
            @endif
        </div>

        {{-- User agents (full width — raw UA strings are long). --}}
        @include('livewire.traffic._breakdown-section', [
            'dimension' => 'useragent',
            'label' => __('common.top_user_agents'),
            'rows' => data_get($breakdowns, 'useragent', []),
            'helper' => __('common.most_frequent_raw_user_agent_strings'),
        ])
    @endif
</div>
