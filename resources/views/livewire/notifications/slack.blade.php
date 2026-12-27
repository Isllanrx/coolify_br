<div>
    <x-slot:title>
        {{ __('notification_settings.slack_notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.slack')"
                :description="__('notification_settings.send_team_notifications_to_slack_through')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$slackEnabled" enabledProperty="slackEnabled"
                        toggleMethod="instantSaveSlackEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="lg:col-span-2">
                        @can('update', $settings)
                            <x-forms.input type="password" :required="$slackEnabled" id="slackWebhookUrl" :label="__('common.webhook_url')"
                                :helper="__('notification_settings.create_an_incoming_webhook_in_your_slack')" />
                        @else
                            <x-forms.input disabled :label="__('common.webhook_url')" value="Hidden (only admins can view)" />
                        @endcan
                    </div>
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="slack" />
    </div>
    </x-notification.settings-layout>
</div>
