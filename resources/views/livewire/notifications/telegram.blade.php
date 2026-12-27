<div>
    <x-slot:title>
        {{ __('notification_settings.telegram_notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.telegram')"
                :description="__('notification_settings.deliver_team_notifications_through_a_telegram')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$telegramEnabled" enabledProperty="telegramEnabled"
                        toggleMethod="instantSaveTelegramEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    @can('update', $settings)
                        <x-forms.input type="password" autocomplete="new-password" :required="$telegramEnabled" id="telegramToken"
                            :label="__('notification_settings.bot_api_token')" :helper="__('notification_settings.create_a_bot_with_botfather_to')" />
                        <x-forms.input type="password" autocomplete="new-password" :required="$telegramEnabled" id="telegramChatId"
                            :label="__('notification_settings.chat_id')" :helper="__('notification_settings.add_the_bot_to_your_chat')" />
                    @else
                        <x-forms.input disabled :label="__('notification_settings.bot_api_token')" value="Hidden (only admins can view)" />
                        <x-forms.input disabled :label="__('notification_settings.chat_id')" value="Hidden (only admins can view)" />
                    @endcan
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="telegram" threaded />
    </div>
    </x-notification.settings-layout>
</div>
