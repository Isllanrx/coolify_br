@props(['server'])

@php($gpus = $server->detectedGpus())

<div {{ $attributes->merge(['class' => 'text-[12px] leading-5 text-neutral-600 dark:text-fg-dim']) }}>
    @if ($gpus === null)
        <p>{{ __('server.not_checked_yet_refresh_to_find') }}</p>
    @elseif ($gpus === [])
        <p>{!! __('server.no_nvidia_gpu_found_command_is', ['command' => '<span class="font-mono">nvidia-smi</span>']) !!}</p>
    @else
        <ul>
            @foreach ($gpus as $gpu)
                <li wire:key="server-{{ $server->id }}-gpu-{{ $gpu['uuid'] }}">
                    <span class="font-mono font-medium text-neutral-950 dark:text-fg">{{ $gpu['index'] }}</span>
                    · {{ $gpu['name'] }} · {{ round($gpu['memory_mb'] / 1024, 1) }} GB ·
                    <span class="font-mono">{{ $gpu['uuid'] }}</span>
                </li>
            @endforeach
        </ul>
        @unless (data_get($server->server_metadata, 'nvidia_container_toolkit'))
            <p class="mt-1 text-warning-900 dark:text-warning">
                {{ __('server.nvidia_container_toolkit_not_found_containers') }}
                <a href="https://docs.nvidia.com/datacenter/cloud-native/container-toolkit/latest/install-guide.html"
                    class="underline" target="_blank">{{ __('server.install_it') }}</a> {{ __('server.and_restart_docker') }}
            </p>
        @endunless
    @endif
</div>
