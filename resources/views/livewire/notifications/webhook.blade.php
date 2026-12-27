<div>
    <x-slot:title>
        {{ __('notification_settings.webhook_notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.webhook')"
                :description="__('notification_settings.send_json_event_payloads_to_your')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$webhookEnabled" enabledProperty="webhookEnabled"
                        toggleMethod="instantSaveWebhookEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="lg:col-span-2">
                        @can('update', $settings)
                            <x-forms.input type="password" :required="$webhookEnabled" id="webhookUrl" :label="__('common.webhook_url')"
                                :helper="__('notification_settings.coolify_sends_post_requests_to_this')" />
                        @else
                            <x-forms.input disabled :label="__('common.webhook_url')" value="Hidden (only admins can view)" />
                        @endcan
                    </div>
                    <div class="lg:col-span-2">
                        @can('update', $settings)
                            <x-forms.input type="password" id="webhookAuthorizationHeader" :label="__('notification_settings.authorization_header')"
                                :placeholder="__('notification_settings.bearer_your_token')"
                                :helper="__('notification_settings.optional_coolify_sends_this_value_in')" />
                        @else
                            <x-forms.input disabled :label="__('notification_settings.authorization_header')" value="Hidden (only admins can view)" />
                        @endcan
                    </div>
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="webhook" />
    </div>
    </x-notification.settings-layout>
</div>
