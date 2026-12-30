<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('common.metrics') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="metrics" />

        <div class="application-settings-form flex w-full flex-col gap-6"
            @if ($server->isMetricsEnabled()) x-init="$wire.loadData()" @endif>
            @if ($server->isMetricsEnabled())
                @if ($this->pollSeconds())
                    <div wire:key="metrics-poll-{{ $this->pollSeconds() }}" wire:poll.{{ $this->pollSeconds() }}s="pollData" class="hidden"></div>
                @endif
                <form wire:submit.prevent="saveMetricsSettings" class="contents">
                    <x-unsaved-bar action="saveMetricsSettings"
                        targets="sentinelMetricsRefreshRateSeconds,sentinelMetricsHistoryDays,sentinelPushIntervalSeconds" />

                    <x-application.settings-section id="server-metrics-overview-section" :title="__('common.metrics')"
                        :helper="__('common.inspect_recent_cpu_and_memory_usage')">
                        <x-slot:actions>
                            <div class="flex items-center gap-2">
                                <x-live-toggle :active="$live" storageKey="server-metrics-live" />
                                <x-forms.button canGate="update" :canResource="$server" wire:click="toggleMetrics">
                                    {{ __('server.disable_metrics') }}
                                </x-forms.button>
                            </div>
                        </x-slot:actions>

                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                                id="sentinelMetricsRefreshRateSeconds" :label="__('server.collection_rate')" required
                                :helper="__('server.seconds_between_metric_samples')" />
                            <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                                id="sentinelMetricsHistoryDays" :label="__('server.history_retention')" required
                                :helper="__('server.days_of_cpu_and_memory_history')" />
                            <x-forms.input canGate="update" :canResource="$server" type="number" min="10"
                                id="sentinelPushIntervalSeconds" :label="__('server.push_interval')" required
                                :helper="__('server.seconds_between_health_reports_sent_to')" />
                        </div>

                        <div class="mt-4 max-w-xs">
                            <x-forms.listbox id="interval" :label="__('common.time_range')" onChange="setInterval" :options="[
                                ['value' => 5, 'label' => __('common.last_5_minutes')],
                                ['value' => 10, 'label' => __('common.last_10_minutes')],
                                ['value' => 30, 'label' => __('common.last_30_minutes')],
                                ['value' => 60, 'label' => __('common.last_hour')],
                                ['value' => 720, 'label' => __('common.last_12_hours')],
                                ['value' => 10080, 'label' => __('common.last_week')],
                                ['value' => 43200, 'label' => __('common.last_30_days')],
                            ]" />
                        </div>
                        <p class="mt-3 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                            {{ __('common.ranges_up_to_one_hour_refresh') }}
                        </p>
                    </x-application.settings-section>
                </form>

                {{-- CPU is the primary signal, so it spans full width; the other four
                     charts fall into a 2x2 below (mirrors the fleet /metrics layout). --}}
                <div class="grid gap-6 lg:grid-cols-2">
                    <x-application.settings-section id="server-cpu-metrics-section" :title="__('common.cpu_usage')" class="lg:col-span-2"
                        :helper="__('server.average_usage_of_all_cpu_cores')">
                        <x-slot:actions>
                            <div wire:ignore id="{!! $chartId !!}-cpu-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
                        </x-slot:actions>
                        <div wire:ignore id="{!! $chartId !!}-cpu" class="min-h-[240px] w-full"></div>
                    </x-application.settings-section>

                    <x-application.settings-section id="server-memory-metrics-section" :title="__('common.memory_usage')"
                        :helper="__('server.percentage_of_physical_memory_currently_used')">
                        <x-slot:actions>
                            <div wire:ignore id="{!! $chartId !!}-memory-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
                        </x-slot:actions>
                        <div wire:ignore id="{!! $chartId !!}-memory" class="min-h-[240px] w-full"></div>
                    </x-application.settings-section>

                    <x-application.settings-section id="server-network-metrics-section" :title="__('server.network_throughput')"
                        :helper="__('server.receive_and_transmit_rate_across_the')">
                        <x-slot:actions>
                            <div wire:ignore id="{!! $chartId !!}-network-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
                        </x-slot:actions>
                        <div wire:ignore id="{!! $chartId !!}-network" class="min-h-[240px] w-full"></div>
                    </x-application.settings-section>

                    <x-application.settings-section id="server-load-metrics-section" :title="__('server.load_average')"
                        :helper="__('server.one_minute_load_average_reported_by')">
                        <x-slot:actions>
                            <div wire:ignore id="{!! $chartId !!}-load-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
                        </x-slot:actions>
                        <div wire:ignore id="{!! $chartId !!}-load" class="min-h-[240px] w-full"></div>
                    </x-application.settings-section>

                    <x-application.settings-section id="server-disk-metrics-section" :title="__('common.disk_usage')"
                        :helper="__('server.percentage_of_the_root_filesystem_used')">
                        <x-slot:actions>
                            <div wire:ignore id="{!! $chartId !!}-disk-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
                        </x-slot:actions>
                        <div wire:ignore id="{!! $chartId !!}-disk" class="min-h-[240px] w-full"></div>
                    </x-application.settings-section>
                </div>

                @script
                    <script>
                        (() => {
                            checkTheme();

                            const formatPercent = value => {
                                const number = Number(value);
                                const precision = Math.abs(number) < 1 ? 2 : 1;

                                return `${Number(number.toFixed(precision))}%`;
                            };

                            const formatNumber = value => Number(Number(value).toFixed(2)).toLocaleString();
                            const formatBytes = value => {
                                const units = ['B', 'KB', 'MB', 'GB', 'TB'];
                                let amount = Number(value) || 0;
                                let unit = 0;
                                while (amount >= 1024 && unit < units.length - 1) { amount /= 1024; unit++; }
                                return `${Number(amount.toFixed(unit === 0 ? 0 : 2))} ${units[unit]}`;
                            };
                            const formatRate = value => `${formatBytes(value)}/s`;


                            const chartOptions = (name, color, loadingText, formatter = formatPercent) => ({
                                chart: {
                                    height: 240,
                                    type: 'area',
                                    toolbar: {
                                        show: false
                                    },
                                    zoom: {
                                        enabled: false
                                    },
                                    animations: {
                                        enabled: true
                                    },
                                    background: 'transparent',
                                },
                                series: [{
                                    name,
                                    data: [],
                                }],
                                colors: [color],
                                stroke: {
                                    curve: 'smooth',
                                    width: 2,
                                },
                                fill: {
                                    type: 'gradient',
                                    gradient: {
                                        opacityFrom: 0.28,
                                        opacityTo: 0.02,
                                        stops: [0, 90, 100],
                                    },
                                },
                                dataLabels: {
                                    enabled: false,
                                },
                                grid: {
                                    borderColor: 'rgba(128, 128, 128, 0.14)',
                                    strokeDashArray: 4,
                                },
                                legend: {
                                    show: false,
                                },
                                xaxis: {
                                    type: 'datetime',
                                    labels: {
                                        datetimeUTC: false,
                                        style: {
                                            colors: textColor,
                                        },
                                    },
                                },
                                yaxis: {
                                    min: 0,
                                    max: max => max > 0 ? max * 1.2 : 1,
                                    forceNiceScale: true,
                                    tickAmount: 4,
                                    labels: {
                                        style: {
                                            colors: textColor,
                                        },
                                        formatter,
                                    },
                                },
                                noData: {
                                    text: loadingText,
                                    style: {
                                        color: textColor,
                                    },
                                },
                                tooltip: {
                                    shared: false,
                                    intersect: false,
                                    followCursor: false,
                                    fixed: {
                                        enabled: false,
                                    },
                                    marker: {
                                        show: false,
                                    },
                                    custom: ({
                                        series,
                                        seriesIndex,
                                        dataPointIndex,
                                        w
                                    }) => {
                                        const timestamp = w.globals.seriesX[seriesIndex][dataPointIndex];
                                        const values = series.map((values, index) => values[dataPointIndex] === undefined ? '' :
                                            `<div class="apexcharts-tooltip-custom-value">${w.globals.seriesNames?.[index] ?? name}: <span class="apexcharts-tooltip-value-bold">${formatter(values[dataPointIndex])}</span></div>`);

                                        return `<div class="apexcharts-tooltip-custom">
                                            ${values.join('')}
                                            ${window.chartTooltipTime(timestamp)}
                                        </div>`;
                                    },
                                },
                            });

                            const cpuChart = new ApexCharts(
                                document.getElementById('{!! $chartId !!}-cpu'),
                                chartOptions('CPU', cpuColor, @js(__('common.loading_cpu_metrics'))),
                            );
                            const memoryChart = new ApexCharts(
                                document.getElementById('{!! $chartId !!}-memory'),
                                chartOptions(@js(__('common.memory')), ramColor, @js(__('common.loading_memory_metrics'))),
                            );

                            const diskChart = new ApexCharts(
                                document.getElementById('{!! $chartId !!}-disk'),
                                chartOptions(@js(__('common.disk')), '#ef4444', @js(__('server.loading_disk_metrics')), formatPercent),
                            );
                            const networkChart = new ApexCharts(
                                document.getElementById('{!! $chartId !!}-network'),
                                {
                                    ...chartOptions(@js(__('common.network')), '#10b981', @js(__('server.loading_network_metrics')), formatRate),
                                    colors: ['#10b981', '#f59e0b'],
                                },
                            );
                            const loadChart = new ApexCharts(
                                document.getElementById('{!! $chartId !!}-load'),
                                chartOptions(@js(__('common.load')), '#14b8a6', @js(__('server.loading_load_metrics')), formatNumber),
                            );

                            const renderLegend = (key, items) => renderChartLegend(
                                document.getElementById(`{!! $chartId !!}-${key}-legend`), items);

                            // Defer to the next frame so the 2x2 grid cells are laid out
                            // before ApexCharts measures them (a zero-width cell renders blank).
                            requestAnimationFrame(() => {
                                cpuChart.render();
                                memoryChart.render();
                                diskChart.render();
                                networkChart.render();
                                loadChart.render();
                                window.syncChartTooltips('{!! $chartId !!}-metrics', [cpuChart, memoryChart, networkChart, loadChart, diskChart]);
                            });

                            Livewire.on('refreshChartData-{!! $chartId !!}-metrics', chartData => {
                                checkTheme();
                                const data = Array.isArray(chartData) ? chartData[0] : chartData;

                                cpuChart.updateOptions({
                                    colors: [cpuColor],
                                    series: [{
                                        name: 'CPU',
                                        data: data.cpuSeries,
                                    }],
                                    xaxis: {
                                        type: 'datetime',
                                        labels: {
                                            datetimeUTC: false,
                                            style: {
                                                colors: textColor,
                                            },
                                        },
                                    },
                                    yaxis: {
                                        min: 0,
                                        max: max => max > 0 ? max * 1.2 : 1,
                                        forceNiceScale: true,
                                        tickAmount: 4,
                                        labels: {
                                            style: {
                                                colors: textColor,
                                            },
                                            formatter: formatPercent,
                                        },
                                    },
                                    noData: {
                                        text: @js(__('common.no_cpu_metrics_available')),
                                        style: {
                                            color: textColor,
                                        },
                                    },
                                });
                                memoryChart.updateOptions({
                                    colors: [ramColor],
                                    series: [{
                                        name: @js(__('common.memory')),
                                        data: data.memorySeries,
                                    }],
                                    xaxis: {
                                        type: 'datetime',
                                        labels: {
                                            datetimeUTC: false,
                                            style: {
                                                colors: textColor,
                                            },
                                        },
                                    },
                                    yaxis: {
                                        min: 0,
                                        max: max => max > 0 ? max * 1.2 : 1,
                                        forceNiceScale: true,
                                        tickAmount: 4,
                                        labels: {
                                            style: {
                                                colors: textColor,
                                            },
                                            formatter: formatPercent,
                                        },
                                    },
                                    noData: {
                                        text: @js(__('common.no_memory_metrics_available')),
                                        style: {
                                            color: textColor,
                                        },
                                    },
                                });
                                diskChart.updateOptions({
                                    series: [{ name: @js(__('common.disk')), data: data.diskSeries || [] }],
                                    noData: { text: @js(__('server.no_disk_metrics_available')) },
                                });
                                networkChart.updateOptions({
                                    series: [
                                        { name: 'RX', data: data.networkRxSeries || [] },
                                        { name: 'TX', data: data.networkTxSeries || [] },
                                    ],
                                    noData: { text: @js(__('server.no_network_metrics_available')) },
                                });
                                loadChart.updateOptions({
                                    series: [{ name: @js(__('common.load')), data: data.loadSeries || [] }],
                                    noData: { text: @js(__('server.no_load_metrics_available')) },
                                });

                                renderLegend('cpu', [{ name: 'CPU', color: cpuColor, data: data.cpuSeries, formatter: formatPercent }]);
                                renderLegend('memory', [{ name: @js(__('common.memory')), color: ramColor, data: data.memorySeries, formatter: formatPercent }]);
                                renderLegend('network', [
                                    { name: 'RX', color: '#10b981', data: data.networkRxSeries, formatter: formatRate },
                                    { name: 'TX', color: '#f59e0b', data: data.networkTxSeries, formatter: formatRate },
                                ]);
                                renderLegend('load', [{ name: @js(__('common.load')), color: '#14b8a6', data: data.loadSeries, formatter: formatNumber }]);
                                renderLegend('disk', [{ name: @js(__('common.disk')), color: '#ef4444', data: data.diskSeries, formatter: formatPercent }]);
                            });
                        })();
                    </script>
                @endscript
            @elseif ($server->isSentinelEnabled())
                <x-application.settings-section id="server-metrics-overview-section" :title="__('common.metrics')"
                    :helper="__('common.inspect_recent_cpu_and_memory_usage')">
                    <x-empty size="sm" :title="__('server.metrics_are_disabled')"
                        :description="__('server.enable_metrics_to_begin_collecting_cpu')"
                        icon-name="dashboard">
                        <x-slot:contents>
                            <x-forms.button canGate="update" :canResource="$server" isHighlighted
                                wire:click="toggleMetrics">
                                {{ __('server.enable_metrics') }}
                            </x-forms.button>
                        </x-slot:contents>
                    </x-empty>
                </x-application.settings-section>
            @else
                <x-application.settings-section id="server-metrics-overview-section" :title="__('common.metrics')"
                    :helper="__('common.inspect_recent_cpu_and_memory_usage')">
                    <x-empty size="sm" :title="__('server.metrics_unavailable')"
                        :description="__('server.sentinel_metrics_are_unavailable_on_build')"
                        icon-name="dashboard">
                        <x-slot:contents>
                            <a class="button"
                                href="{{ route('server.sentinel', ['server_uuid' => $server->uuid]) }}"
                                {{ wireNavigate() }}>
                                {{ __('server.view_sentinel') }}
                                <x-external-link />
                            </a>
                        </x-slot:contents>
                    </x-empty>
                </x-application.settings-section>
            @endif

        </div>
    </div>
</div>
