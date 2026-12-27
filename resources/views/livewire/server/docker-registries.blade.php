<div class="w-full">
    <x-slot:title>
        {{ __('server.docker_registries') }} | Coolify
    </x-slot>

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex min-w-0 flex-col gap-1">
            <h1 class="min-w-0 text-[24px]! leading-7! font-semibold! tracking-tight!">{{ __('server.docker_registries') }}</h1>
            <p class="text-[12px] text-neutral-500 dark:text-fg-dim">
                {!! __('server.registry_logins_on_each_server_read', ['multi' => '<b>'.e(__('server.multi_server_login')).'</b>', 'command' => '<code>docker login &lt;registry&gt;</code>']) !!}
            </p>
        </div>
        @if ($servers->isNotEmpty())
            <x-modal-input :buttonTitle="__('server.multi_server_login')" :title="__('server.log_in_on_multiple_servers')" isHighlightedButton
                :subtitle="__('server.runs_docker_login_on_each_server')">
                <livewire:server.docker-registries.login key="registry-login-overview" />
            </x-modal-input>
        @endif
    </div>

    @if ($servers->isEmpty())
        <x-empty :title="__('common.no_servers_yet')"
            :description="__('server.add_a_server_to_manage_its')"
            icon-name="servers" />
    @else
        <div class="flex flex-col gap-4">
            @foreach ($servers as $server)
                <livewire:server.docker-registries.server-registries :server="$server"
                    :key="'docker-registries-'.$server->uuid" />
            @endforeach
        </div>
    @endif
</div>
