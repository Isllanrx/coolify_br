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
// Shared by the application and service analytics tabs. A resource with several Sentinel
// keys (compose services, previews) is merged, so latency and uniques become approximate.
$approxBadge = fn (string $tooltip) => '<span title="'.e($tooltip).'" class="ml-1.5 inline-flex items-center rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-medium tracking-wide text-amber-700 uppercase dark:bg-amber-500/10 dark:text-amber-400">'.e(__('common.approximate')).'</span>';
?>
<div class="flex flex-col gap-6">
    @if (! $enabled)
        <x-application.settings-section id="analytics-section" :title="__('common.analytics')"
            :helper="__('application.inspect_traffic_statistics_reported_by_sentinel')">
            @if ($analyticsServerUuid)
                <x-slot:actions>
                    <a class="button" href="{{ route('server.analytics', ['server_uuid' => $analyticsServerUuid]) }}"
                        {{ wireNavigate() }}>
                        {{ __('application.server_analytics') }}
                        <x-external-link />
                    </a>
                </x-slot:actions>
            @endif
            <x-empty size="sm" :title="__('common.traffic_analytics_is_not_enabled')"
                :description="__('application.enable_sentinel_traffic_analytics_for_this')"
                icon-name="network" />
        </x-application.settings-section>
    @elseif (! $overview)
        <x-application.settings-section id="analytics-section" :title="__('common.analytics')"
            :helper="__('application.inspect_traffic_statistics_reported_by_sentinel')">
            <x-empty size="sm" :title="__('common.no_analytics_data_yet')"
                :description="__('application.we_could_not_load_traffic_analytics')"
                icon-name="network" />
        </x-application.settings-section>
    @else
        {{-- Keyed so the lazy-load morph replaces the placeholder skeleton, which has the same
             sections, instead of patching it in place: Alpine does not start the x-data
             components (Locations toggle and globe, table pagers) on reused skeleton nodes. --}}
        <div wire:key="analytics-loaded" class="flex flex-col gap-6">
            @if ($live)
                <div wire:poll.60s="loadData" class="hidden"></div>
            @endif

            <x-application.settings-section id="analytics-range-section" :title="__('common.analytics')"
                :helper="__('application.inspect_traffic_statistics_reported_by_sentinel')">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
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
                </x-slot:actions>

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
                                {!! $approxBadge(__('application.summed_across_services_visitors_of_more')) !!}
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
                                {!! $approxBadge(__('application.highest_p95_latency_across_services_not')) !!}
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

            <x-application.settings-section id="analytics-requests-section" :title="__('common.requests')" flush
                :helper="__('common.total_request_volume_over_time_for')">
                @include('livewire.traffic._requests-chart')
            </x-application.settings-section>

            <x-application.settings-section id="analytics-status-codes-section" :title="__('common.status_codes')"
                :helper="__('common.share_of_responses_by_http_status')">
                @include('livewire.traffic._status-codes')
            </x-application.settings-section>

            <x-application.settings-section id="analytics-paths-section" :title="__('common.top_paths')"
                :helper="__('common.most_requested_paths_for_the_selected')" flush>
                @include('livewire.traffic._paths-list', ['paths' => $topPaths])
            </x-application.settings-section>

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
                    'label' => 'Top HTTP versions',
                    'rows' => data_get($breakdowns, 'protocol', []),
                    'helper' => 'Request volume by negotiated HTTP protocol version.',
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
        </div>
    @endif
</div>
