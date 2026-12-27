@php
    $priorityOptions = [
        ['value' => 1, 'label' => '1 - Min'],
        ['value' => 2, 'label' => '2 - Low'],
        ['value' => 3, 'label' => '3 - Default'],
        ['value' => 4, 'label' => '4 - High'],
        ['value' => 5, 'label' => '5 - Urgent'],
    ];
@endphp

<div>
    <x-slot:title>
        {{ __('notification_settings.ntfy_notifications_coolify') }}
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit" class="flex flex-col gap-6">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('notification_settings.ntfy')"
                :description="__('notification_settings.publish_team_alerts_to_a_topic')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$ntfyEnabled" enabledProperty="ntfyEnabled"
                        toggleMethod="instantSaveNtfyEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    @can('update', $settings)
                        <x-forms.input required id="ntfyUrl" :label="__('notification_settings.server_url')" placeholder="https://ntfy.sh"
                            :helper="__('notification_settings.use_https_ntfy_sh_or_the')" />
                        <x-forms.input type="password" autocomplete="new-password" required id="ntfyTopic" :label="__('notification_settings.topic')"
                            placeholder="coolify-alerts"
                            :helper="__('notification_settings.letters_numbers_hyphens_and_underscores_on')" />
                        <x-forms.listbox id="ntfyAuthMethod" :label="__('common.authentication')" live :options="[
                            ['value' => 'none', 'label' => 'None'],
                            ['value' => 'token', 'label' => 'Access token'],
                            ['value' => 'basic', 'label' => 'Username and password'],
                        ]" />
                        @if ($ntfyAuthMethod === 'token')
                            <x-forms.input type="password" autocomplete="new-password" id="ntfyToken" :label="__('notification_settings.access_token')"
                                :helper="__('notification_settings.create_a_token_with_ntfy_token')" />
                        @elseif ($ntfyAuthMethod === 'basic')
                            <x-forms.input autocomplete="off" id="ntfyUsername" :label="__('common.username')" />
                            <x-forms.input type="password" autocomplete="new-password" id="ntfyPassword" :label="__('common.password')" />
                        @endif
                    @else
                        <x-forms.input disabled :label="__('notification_settings.server_url')" value="Hidden (only admins can view)" />
                        <x-forms.input disabled :label="__('notification_settings.topic')" value="Hidden (only admins can view)" />
                        <x-forms.input disabled :label="__('common.credentials')" value="Hidden (only admins can view)" />
                    @endcan
                </div>
            </x-application.settings-section>

            <x-application.settings-section :title="__('notification_settings.message_priority')"
                :description="__('notification_settings.priority_controls_sound_and_vibration_on')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.listbox canGate="update" :canResource="$settings" id="ntfyPrioritySuccessEvents"
                        :label="__('common.success')" :helper="__('notification_settings.successful_deployments_backups_and_cleanups_and')"
                        :options="$priorityOptions" />
                    <x-forms.listbox canGate="update" :canResource="$settings" id="ntfyPriorityInfoEvents"
                        :label="__('common.info')" :helper="__('notification_settings.general_notices_server_patches_and_test')"
                        :options="$priorityOptions" />
                    <x-forms.listbox canGate="update" :canResource="$settings" id="ntfyPriorityWarningEvents"
                        :label="__('common.warning')" :helper="__('notification_settings.container_restarts_disk_usage_ssl_certificates')"
                        :options="$priorityOptions" />
                    <x-forms.listbox canGate="update" :canResource="$settings" id="ntfyPriorityErrorEvents"
                        :label="__('common.error')" :helper="__('notification_settings.failed_deployments_backups_and_tasks_stopped')"
                        :options="$priorityOptions" />
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="ntfy" />
    </div>
    </x-notification.settings-layout>
</div>
