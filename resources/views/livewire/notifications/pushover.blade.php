<div>
    <x-slot:title>
        {{ __('notification_settings.pushover_notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.pushover')"
                :description="__('notification_settings.deliver_team_alerts_through_your_pushover')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$pushoverEnabled" enabledProperty="pushoverEnabled"
                        toggleMethod="instantSavePushoverEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    @can('update', $settings)
                        <x-forms.input type="password" :required="$pushoverEnabled" id="pushoverUserKey" :label="__('notification_settings.user_key')"
                            :helper="__('notification_settings.find_this_in_the_pushover_dashboard')" />
                        <x-forms.input type="password" :required="$pushoverEnabled" id="pushoverApiToken" :label="__('common.api_token')"
                            :helper="__('notification_settings.create_an_application_in_pushover_to')" />
                    @else
                        <x-forms.input disabled :label="__('notification_settings.user_key')" value="Hidden (only admins can view)" />
                        <x-forms.input disabled :label="__('common.api_token')" value="Hidden (only admins can view)" />
                    @endcan
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="pushover" />
    </div>
    </x-notification.settings-layout>
</div>
