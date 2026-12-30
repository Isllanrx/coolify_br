@php($meta = $server->server_metadata)
<dl
    class="mt-4 grid gap-x-6 gap-y-5 border-t border-neutral-200 pt-4 sm:grid-cols-2 lg:grid-cols-3 dark:border-white/[0.08]">
    @foreach ([
        'server.operating_system' => $meta['os'] ?? __('server.n_a'),
        'server.architecture' => $meta['arch'] ?? __('server.n_a'),
        'server.kernel' => $meta['kernel'] ?? __('server.n_a'),
        'server.cpu_cores' => $meta['cpus'] ?? __('server.n_a'),
        'common.memory' => isset($meta['memory_bytes']) ? round($meta['memory_bytes'] / 1073741824, 1) . ' GB' : __('server.n_a'),
        'server.docker_version' => $server->dockerVersion() ?? __('server.n_a'),
        'server.compose_version' => $server->composeVersion() ?? __('server.n_a'),
        'server.up_since' => $meta['uptime_since'] ?? __('server.n_a'),
    ] as $detailLabel => $detailValue)
        <div>
            <dt class="text-xs font-medium text-neutral-500 dark:text-fg-dim">
                {{ __($detailLabel) }}
            </dt>
            <dd class="mt-1 text-sm font-medium text-neutral-950 dark:text-fg">
                {{ $detailValue }}
            </dd>
        </div>
    @endforeach
</dl>
@if ($server->detectedGpus() !== [])
    <div class="mt-5">
        <p class="text-xs font-medium text-neutral-500 dark:text-fg-dim">{{ __('server.gpus') }}</p>
        <x-server.gpu-list :server="$server" class="mt-2" />
    </div>
@endif
