<div>
    @if ($isInstalled)
        <x-callout type="success" :title="__('server.sysbox_is_installed')">
            {{ __('server.jobs_get_a_private_docker_daemon') }}
        </x-callout>
    @else
        <x-callout type="warning" :title="__('server.sysbox_is_not_installed')">
            {{ __('server.isolated_docker_needs_the_sysbox_runtime', ['config' => config('constants.github_runner.sysbox.version')]) }}
            @can('update', $server)
                <div class="mt-3">
                    <x-forms.button type="button" wire:click="installSysbox"
                        wire:loading.attr="disabled" wire:target="installSysbox">
                        {{ __('server.install_sysbox') }}
                    </x-forms.button>
                </div>
            @endcan
        </x-callout>
    @endif
</div>
