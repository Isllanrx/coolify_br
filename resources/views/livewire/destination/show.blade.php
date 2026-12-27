<div>
    <x-slot:title>
        {{ $destination->name }} | {{ __('common.destination') }} | Coolify
    </x-slot>

    @php
        $destinationSubtitle = $destination->getMorphClass() === 'App\Models\StandaloneDocker'
            ? __('destination.docker_network_on_server', ['server' => data_get($destination, 'server.name', 'server')])
            : __('destination.deprecated_docker_swarm_network');
    @endphp

    <x-dashboard.navbar section="destination" :parameters="['destination_uuid' => $destination->uuid]"
        :title="$name" :subtitle="$destinationSubtitle" :mobileTitleOnly="true" />

    <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0">
        <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
            @include('livewire.destination.sidebar', ['destination' => $destination])

            <div class="min-w-0">
                @if ($destination->getMorphClass() !== 'App\Models\StandaloneDocker')
                    <x-callout type="warning" :title="__('common.docker_swarm_support_is_deprecated')" class="mb-6">
                        {{ config('deprecations.swarm') }}
                    </x-callout>
                @endif

                @if (request()->routeIs('destination.danger'))
                    <div class="application-settings-form">
                        <x-application.settings-section id="destination-danger-section" :title="__('common.danger_zone_2')"
                            :helper="__('destination.destructive_actions_for_this_destination_cannot')">
                            <x-danger-zone :title="__('destination.delete_destination')">
                                <p>
                                    {!! __('destination.permanently_delete_name_from_coolify_the', ['name' => '<strong class="font-semibold">'.e($destination->name).'</strong>']) !!}
                                </p>
                                <p>{{ __('destination.delete_or_move_every_attached_resource') }}</p>
                                <x-slot:action>
                                    @if ($network !== 'coolify')
                                        <x-modal-confirmation :title="__('destination.confirm_destination_deletion')"
                                            :buttonTitle="__('destination.delete_destination')" isErrorButton submitAction="delete"
                                            :actions="[__('destination.this_permanently_deletes_the_destination_and')]"
                                            confirmationText="{{ $destination->name }}"
                                            :confirmationLabel="__('destination.please_confirm_by_entering_the_destination')"
                                            :shortConfirmationLabel="__('destination.destination_name')" :confirmWithPassword="false"
                                            :step2ButtonText="__('common.permanently_delete')" canGate="delete"
                                            :canResource="$destination" />
                                    @else
                                        <x-forms.button isError disabled :tooltip="__('destination.the_default_coolify_destination_cannot_be')">
                                            {{ __('destination.delete_destination') }}
                                        </x-forms.button>
                                    @endif
                                </x-slot:action>
                            </x-danger-zone>
                        </x-application.settings-section>
                    </div>
                @else
                    <form wire:submit="submit" class="application-settings-form">
                    <x-unsaved-bar action="submit" />

                    <x-application.settings-section :title="__('common.general')"
                        :description="$destination->getMorphClass() === 'App\Models\StandaloneDocker'
                            ? __('destination.docker_network_used_to_connect_deployed')
                            : __('destination.deprecated_docker_swarm_network_2')">
                    @if ($destination->getMorphClass() !== 'App\Models\StandaloneDocker')
                        <x-slot:actions>
                            <x-status-badge :label="__('common.deprecated')" type="warning" />
                        </x-slot:actions>
                    @endif

                        <div class="grid gap-4 lg:grid-cols-2">
                            <x-forms.input canGate="update" :canResource="$destination" id="name" :label="__('common.name')" />
                            <x-forms.input id="serverIp" :label="__('destination.server_ip')" readonly />
                            @if ($destination->getMorphClass() === 'App\Models\StandaloneDocker')
                                <div class="lg:col-span-2">
                                    <x-forms.input id="network" :label="__('common.docker_network')" readonly />
                                </div>
                            @endif
                        </div>
                    </x-application.settings-section>
                    </form>
                @endif
            </div>
        </div>
    </section>
</div>
