<div>
    <x-slot:title>
        {{ __('settings.instance_backup') }} | Coolify
    </x-slot>

    <x-settings.layout>
    <div class="application-settings-form mx-auto flex w-full max-w-none min-w-0 flex-col gap-6">
        @if ($server->isFunctional())
            @if (isset($database) && isset($backup))
                <form wire:submit="submit">
                    {{-- Exclude is_backup_before_update_enabled (instantSave) so the bar does not flash. --}}
                    <x-unsaved-bar action="submit" targets="description" />

                    <x-application.settings-section :title="__('settings.instance_database')">
                        <div class="grid gap-4 lg:grid-cols-2">
                            <x-forms.input :label="__('common.name')" readonly :value="$database->name" />
                            <x-forms.input :label="__('common.description')" id="description" />
                            <div class="lg:col-span-2">
                                <x-forms.input :label="__('common.uuid')" readonly :value="$database->uuid" />
                            </div>
                            <x-forms.input :label="__('common.user')" readonly :value="$database->postgres_user" />
                        </div>
                    </x-application.settings-section>
                </form>

                <livewire:project.database.backup-edit :backup="$backup" :available-s3-storages="$s3s" />

                <x-application.settings-section :title="__('settings.backup_before_update')"
                    :description="__('settings.back_up_the_coolify_database_before')">
                    <div class="max-w-md">
                        <x-forms.listbox id="is_backup_before_update_enabled" :label="__('common.database_backup')"
                            onChange="instantSave" :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]"
                            :helper="__('settings.runs_this_backup_once_before_every')" />
                    </div>
                </x-application.settings-section>

                <livewire:project.database.backup-executions :backup="$backup" />
            @else
                <x-application.settings-section :title="__('settings.instance_backup_2')">
                    <x-empty :title="__('settings.backup_is_not_configured')"
                        :description="__('settings.coolify_needs_an_internal_database_resource')"
                        icon-name="database" size="sm">
                        <x-slot:actions>
                            <x-forms.button wire:click="addCoolifyDatabase" isHighlighted>
                                {{ __('common.configure_backup') }}
                            </x-forms.button>
                        </x-slot:actions>
                    </x-empty>
                </x-application.settings-section>
            @endif
        @else
            <x-application.settings-section :title="__('settings.instance_backup_2')">
                <x-callout type="danger" :title="__('settings.localhost_is_not_ready')">
                    {{ __('settings.validate_the_localhost_connection_before_configuring') }}
                    <a href="{{ route('server.show', [$server->uuid]) }}" class="font-medium underline"
                        {{ wireNavigate() }}>{{ __('settings.open_server_settings') }}</a>
                </x-callout>
            </x-application.settings-section>
        @endif
    </div>
    </x-settings.layout>
</div>
