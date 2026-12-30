                <form wire:submit.prevent="submit" class="application-settings-form flex flex-col gap-6">
                    <x-unsaved-bar action="submit" />
                    <x-application.settings-section id="server-overview-section" :title="__('server.server_overview')"
                        :helper="__('server.operating_system_and_hardware_details_for')">
                        <x-slot:actions>
                            <x-forms.button type="button" wire:click="refreshServerMetadata"
                                :disabled="! $server->isFunctional()"
                                :tooltip="$server->isFunctional() ? null : __('server.validate_the_connection_first')">
                                <x-reicon name="refresh" class="size-3.5" />
                                {{ $server->server_metadata ? __('server.refresh_details') : __('server.fetch_server_details') }}
                            </x-forms.button>
                            <x-forms.button type="button" wire:click.prevent="checkLocalhostConnection"
                                :isHighlighted="! $server->isFunctional()" canGate="update" :canResource="$server">
                                <x-reicon :name="$server->isFunctional() ? 'refresh' : 'alert-circle'" class="size-3.5" />
                                {{ $server->isFunctional() ? __('server.revalidate_connection') : __('common.validate_connection') }}
                            </x-forms.button>
                        </x-slot:actions>

                        @include('livewire.server.partials.force-disabled-callout')

                        @if ($this->limaStartCommand)
                            <x-callout type="info" :title="__('server.start_this_lima_vm_locally')" class="mb-4">
                                <code
                                    class="mt-2 block overflow-x-auto rounded-lg bg-neutral-950 px-3 py-2 font-mono text-[11px] text-neutral-200">{{ $this->limaStartCommand }}</code>
                            </x-callout>
                        @endif

                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-white/[0.06] dark:text-fg-dim">
                                <x-reicon name="servers" class="size-4.5" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-neutral-950 dark:text-fg">{{ __('server.localhost') }}</p>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                    @if ($server->isFunctional())
                                        {{ __('server.the_server_is_reachable_validated_and') }}
                                    @else
                                        {{ __('server.validate_the_local_docker_connection_before') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($server->server_metadata)
                            @include('livewire.server.partials.server-details', ['server' => $server])
                        @endif
                    </x-application.settings-section>

                    @if ($server->validation_logs)
                        <x-application.settings-section :title="__('server.previous_validation_output')"
                            :helper="__('server.the_latest_output_produced_while_checking')">
                            <div
                                class="max-h-72 overflow-auto rounded-lg bg-neutral-950 p-4 font-mono text-xs leading-5 text-neutral-300">
                                {!! $server->validation_logs !!}
                            </div>
                        </x-application.settings-section>
                    @endif

                    <x-application.settings-section id="server-connection-section" :title="__('common.connection')"
                        :helper="__('server.configure_how_coolify_identifies_and_connects')">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-forms.input canGate="update" :canResource="$server" id="name" :label="__('common.name')"
                                required :disabled="$isValidating" />
                            <x-forms.input canGate="update" :canResource="$server" id="description"
                                :label="__('common.description')" :disabled="$isValidating" />
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="password" id="ip"
                                :label="__('common.ip_address_or_domain')"
                                :helper="__('server.enter_a_hostname_or_ip_address')"
                                required :disabled="$isValidating" />
                            <x-forms.input canGate="update" :canResource="$server" id="user" :label="__('common.ssh_user')"
                                required :disabled="$isValidating" />
                            <x-forms.input canGate="update" :canResource="$server" type="number" id="port"
                                :label="__('common.ssh_port')" required :disabled="$isValidating" />
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="number"
                                id="connectionTimeout" :label="__('server.connection_timeout')"
                                :helper="__('server.seconds_to_wait_before_an_ssh')" min="1" max="300"
                                required :disabled="$isValidating" />
                            <x-forms.listbox searchable id="serverTimezone" :label="__('server.server_timezone')"
                                :helper="__('server.used_for_backup_schedules_cron_jobs')"
                                :searchPlaceholder="__('common.search_timezones')" :searchEmptyText="__('common.no_matching_timezone')"
                                :options="collect($this->timezones)->map(fn ($timezone) => [
                                    'value' => $timezone,
                                    'label' => $timezone,
                                ])->all()" :disabled="$isValidating" canGate="update" :canResource="$server" />
                            <x-forms.input canGate="update" :canResource="$server"
                                placeholder="https://example.com" id="wildcardDomain" :label="__('server.wildcard_domain')"
                                :helper="__('server.new_resources_can_receive_generated_subdomains')"
                                :disabled="$isValidating" />
                        </div>
                    </x-application.settings-section>
                </form>
