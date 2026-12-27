<div>
    <x-slot:title>
        {{ __('notification_settings.gotify_notifications_coolify') }}
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('notification_settings.gotify')"
                :description="__('notification_settings.deliver_team_alerts_through_your_self')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$gotifyEnabled" enabledProperty="gotifyEnabled"
                        toggleMethod="instantSaveGotifyEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    @can('update', $settings)
                        <x-forms.input type="text" :required="$gotifyEnabled" id="gotifyUrl" :label="__('notification_settings.server_url')"
                            :helper="__('notification_settings.e_g_https_gotify_example_com')" />
                        <x-forms.input type="password" :required="$gotifyEnabled" id="gotifyToken" :label="__('notification_settings.application_token')"
                            :helper="__('notification_settings.create_an_application_in_your_gotify')" />
                    @else
                        <x-forms.input disabled :label="__('notification_settings.server_url')" value="Hidden (only admins can view)" />
                        <x-forms.input disabled :label="__('notification_settings.application_token')" value="Hidden (only admins can view)" />
                    @endcan
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="gotify" />
    </div>
    </x-notification.settings-layout>
</div>
