<div class="flex flex-col gap-6"
    @if (
        $resource->getMorphClass() !== 'App\Models\Application' ||
            ($resource->build_pack !== 'dockercompose' &&
                $resource->destination->server->isMetricsEnabled() &&
                str($resource->status)->contains('running'))) x-init="$wire.loadData()"
    @endif>
    @if ($resource->getMorphClass() === 'App\Models\Application' && $resource->build_pack === 'dockercompose')
        <x-application.settings-section id="metrics-overview-section" :title="__('common.metrics')"
            :helper="__('project.inspect_cpu_and_memory_usage_for')">
            <x-empty size="sm" :title="__('server.metrics_unavailable')"
                :description="__('project.container_metrics_are_not_currently_available')"
                icon-name="dashboard" />
        </x-application.settings-section>
    @elseif (!$resource->destination->server->isMetricsEnabled())
        <x-application.settings-section id="metrics-overview-section" :title="__('common.metrics')"
            :helper="__('project.inspect_cpu_and_memory_usage_for')">
            <x-slot:actions>
                <a class="button"
                    href="{{ route('server.metrics', ['server_uuid' => $resource->destination->server->uuid]) }}"
                    {{ wireNavigate() }}>
                    {{ __('project.server_metrics') }}
                    <x-external-link />
                </a>
            </x-slot:actions>
            <x-empty size="sm" :title="__('project.metrics_are_not_enabled')"
                :description="__('project.enable_metrics_for_this_server_before')"
                icon-name="dashboard" />
        </x-application.settings-section>
    @elseif (!str($resource->status)->contains('running'))
        <x-application.settings-section id="metrics-overview-section" :title="__('common.metrics')"
            :helper="__('project.inspect_cpu_and_memory_usage_for')">
            <x-slot:actions>
                <x-status-badge status="Not running" type="neutral" />
            </x-slot:actions>
            <x-empty size="sm" :title="__('project.container_is_not_running')"
                :description="__('project.start_the_application_to_begin_collecting')"
                icon-name="dashboard" />
        </x-application.settings-section>
    @else
        @if ($this->pollSeconds())
            <div wire:key="metrics-poll-{{ $this->pollSeconds() }}" wire:poll.{{ $this->pollSeconds() }}s="pollData" class="hidden"></div>
        @endif
        <x-application.settings-section id="metrics-overview-section" :title="__('common.metrics')"
            :helper="__('common.inspect_recent_cpu_and_memory_usage')">
            <x-slot:actions>
                <x-live-toggle :active="$live" storageKey="resource-metrics-live" />
            </x-slot:actions>
            <div class="max-w-xs">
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

        <x-application.settings-section id="cpu-metrics-section" :title="__('common.cpu_usage')"
            :helper="__('project.cpu_usage_of_the_container_as')">
            <x-slot:actions>
                <div wire:ignore id="{!! $chartId !!}-cpu-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
            </x-slot:actions>
            <div wire:ignore id="{!! $chartId !!}-cpu" class="min-h-[240px] w-full"></div>

            @script
            <script>
                (() => {
                    checkTheme();

                    const cpuChart = new ApexCharts(document.getElementById('{!! $chartId !!}-cpu'), {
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
                            name: 'CPU',
                            data: [],
                        }],
                        colors: [cpuColor],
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
                            labels: {
                                style: {
                                    colors: textColor,
                                },
                                formatter: value => {
                                    const precision = Math.abs(value) < 1 ? 2 : 1;

                                    return `${Number(value.toFixed(precision))}%`;
                                },
                            },
                        },
                        noData: {
                            text: @js(__('common.loading_cpu_metrics')),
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
                            custom: ({ series, seriesIndex, dataPointIndex, w }) => {
                                const value = series[seriesIndex][dataPointIndex];
                                const timestamp = w.globals.seriesX[seriesIndex][dataPointIndex];

                                return `<div class="apexcharts-tooltip-custom">
                                    <div class="apexcharts-tooltip-custom-value">CPU: <span class="apexcharts-tooltip-value-bold">${value}%</span></div>
                                    ${window.chartTooltipTime(timestamp)}
                                </div>`;
                            },
                        },
                    });

                    cpuChart.render();
                    window.syncChartTooltips('{!! $chartId !!}', [cpuChart]);

                    Livewire.on('refreshChartData-{!! $chartId !!}-cpu', chartData => {
                        checkTheme();
                        cpuChart.updateOptions({
                            colors: [cpuColor],
                            series: [{
                                name: 'CPU',
                                data: chartData[0].seriesData,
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
                                labels: {
                                    style: {
                                        colors: textColor,
                                    },
                                    formatter: value => {
                                        const precision = Math.abs(value) < 1 ? 2 : 1;

                                        return `${Number(value.toFixed(precision))}%`;
                                    },
                                },
                            },
                            noData: {
                                text: @js(__('common.no_cpu_metrics_available')),
                                style: {
                                    color: textColor,
                                },
                            },
                        });
                        renderChartLegend(document.getElementById('{!! $chartId !!}-cpu-legend'), [{
                            name: 'CPU',
                            color: cpuColor,
                            data: chartData[0].seriesData,
                            formatter: value => `${Number(value.toFixed(Math.abs(value) < 1 ? 2 : 1))}%`,
                        }]);
                    });
                })();
            </script>
            @endscript
        </x-application.settings-section>

        <x-application.settings-section id="memory-metrics-section" :title="__('common.memory_usage')"
            :helper="__('project.memory_consumed_by_the_application_container')">
            <x-slot:actions>
                <div wire:ignore id="{!! $chartId !!}-memory-legend" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"></div>
            </x-slot:actions>
            <div wire:ignore id="{!! $chartId !!}-memory" class="min-h-[240px] w-full"></div>

            @script
            <script>
                (() => {
                    checkTheme();

                    const formatMemory = value => value >= 1024 ? `${Number((value / 1024).toFixed(1))} GB` : `${Math.round(value)} MB`;

                    const memoryChart = new ApexCharts(document.getElementById('{!! $chartId !!}-memory'), {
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
                            name: 'Memory',
                            data: [],
                        }],
                        colors: [ramColor],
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
                            labels: {
                                style: {
                                    colors: textColor,
                                },
                                formatter: formatMemory,
                            },
                        },
                        noData: {
                            text: @js(__('common.loading_memory_metrics')),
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
                            custom: ({ series, seriesIndex, dataPointIndex, w }) => {
                                const value = series[seriesIndex][dataPointIndex];
                                const timestamp = w.globals.seriesX[seriesIndex][dataPointIndex];

                                return `<div class="apexcharts-tooltip-custom">
                                    <div class="apexcharts-tooltip-custom-value">Memory: <span class="apexcharts-tooltip-value-bold">${value} MB</span></div>
                                    ${window.chartTooltipTime(timestamp)}
                                </div>`;
                            },
                        },
                    });

                    memoryChart.render();
                    window.syncChartTooltips('{!! $chartId !!}', [memoryChart]);

                    Livewire.on('refreshChartData-{!! $chartId !!}-memory', chartData => {
                        checkTheme();
                        memoryChart.updateOptions({
                            colors: [ramColor],
                            series: [{
                                name: 'Memory',
                                data: chartData[0].seriesData,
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
                                labels: {
                                    style: {
                                        colors: textColor,
                                    },
                                    formatter: formatMemory,
                                },
                            },
                            noData: {
                                text: @js(__('common.no_memory_metrics_available')),
                                style: {
                                    color: textColor,
                                },
                            },
                        });
                        renderChartLegend(document.getElementById('{!! $chartId !!}-memory-legend'), [{
                            name: 'Memory',
                            color: ramColor,
                            data: chartData[0].seriesData,
                            formatter: formatMemory,
                        }]);
                    });
                })();
            </script>
            @endscript
        </x-application.settings-section>
    @endif
</div>
