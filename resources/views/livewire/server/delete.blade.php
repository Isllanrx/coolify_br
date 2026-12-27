<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.delete_server') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="danger" />

        <div class="application-settings-form w-full">
            @if (! $server->is_coolify_host)
                <x-application.settings-section id="server-danger-section" :title="__('common.delete_server')"
                    :helper="__('server.permanently_remove_this_server_and_its')"
                    class="server-danger-section">
                    <x-danger-zone :title="__('server.this_action_cannot_be_undone')">
                        <p>
                        {{ __('server.the_server_will_be_removed_from') }}
                        @if ($server->isTransferredAway())
                            {{ __('server.this_server_was_transferred_to_another_coolify') }}
                        @elseif ($resourcesToDelete->isNotEmpty())
                            {{ __('server.it_currently_contains_managed_resources_enable') }}
                        @endif
                        </p>
                        @if (! $server->isTransferredAway() && $resourcesToDelete->isNotEmpty())
                            <div>
                                <p>{{ __('server.deleted_with_delete_all_resources') }}</p>
                                <ul class="list-disc pl-5">
                                    @foreach ($resourcesToDelete as $resource)
                                        <li>{{ $resource->name }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($detachedApplications->isNotEmpty())
                            <div>
                                <p>{{ __('server.removed_only_from_this_server_not') }}</p>
                                <ul class="list-disc pl-5">
                                    @foreach ($detachedApplications as $application)
                                        <li>{{ __('server.name_will_keep_running_on_application', ['name' => $application->name, 'application' => data_get($application, 'destination.server.name')]) }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($server->hostinger_virtual_machine_id && ! $server->isTransferredAway())
                            <p>
                            {{ __('server.hostinger_deletes_the_vps_only_at') }}
                            <a class="underline" href="https://hpanel.hostinger.com/" target="_blank"
                                rel="noopener noreferrer">{{ __('server.manage_the_vps_and_billing_in') }}</a>
                            </p>
                        @endif
                        @if (! $server->isTransferredAway() && ! $server->settings->is_reachable)
                            <p>
                            {{ __('server.the_server_is_not_reachable_so') }}
                            </p>
                        @endif
                        <p>{{ __('server.type_the_server_name_in_the') }}</p>
                        <x-slot:action>
                        @php
                            $deleteActions = $server->isTransferredAway()
                                ? [__('server.this_server_and_the_records_of')]
                                : [__('server.this_server_will_be_permanently_deleted')];
                            foreach ($detachedApplications as $application) {
                                $deleteActions[] = "Application {$application->name} will be removed from this server and will keep running on ".data_get($application, 'destination.server.name').'.';
                            }
                            $deleteWarningMessage = null;
                            if ($server->isTransferredAway()) {
                                $deleteWarningMessage = __('server.this_removes_the_option_to_undo');
                            }
                            if ($server->hostinger_virtual_machine_id && ! $server->isTransferredAway()) {
                                $deleteWarningMessage = __('server.hostinger_deletes_a_vps_only_at', ['link' => '<a class="underline font-semibold" href="https://hpanel.hostinger.com/" target="_blank" rel="noopener noreferrer">'.e(__('server.cancel_the_vps_in_hpanel')).'</a>']);
                            }
                        @endphp
                        <x-modal-confirmation :title="__('server.confirm_server_deletion')" isErrorButton
                            :buttonTitle="__('common.delete_server')" submitAction="delete"
                            :actions="$deleteActions" :warningMessage="$deleteWarningMessage"
                            :checkboxes="$checkboxes" confirmationText="{{ $server->name }}"
                            :confirmationLabel="__('server.please_confirm_by_entering_the_server')"
                            :shortConfirmationLabel="__('common.server_name')" />
                        </x-slot:action>
                    </x-danger-zone>
                </x-application.settings-section>
            @endif
        </div>
    </div>
</div>
