<div>
    <x-slot:title>
        {{ __('notification_settings.discord_notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.discord')"
                :description="__('notification_settings.send_team_notifications_to_a_discord')">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$discordEnabled" enabledProperty="discordEnabled"
                        toggleMethod="instantSaveDiscordEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.listbox canGate="update" :canResource="$settings" id="discordPingEnabled" :label="__('notification_settings.critical_event_mention')"
                        :helper="__('notification_settings.mention_people_in_discord_when_a')"
                        onChange="instantSaveDiscordPingEnabled"
                        :disabled="!auth()->user()->can('update', $settings)" :options="[
                            ['value' => true, 'label' => 'Mention'],
                            ['value' => false, 'label' => __('notification_settings.do_not_mention')],
                        ]" />
                    @if ($discordPingEnabled)
                        <x-forms.input canGate="update" :canResource="$settings" id="discordPingText" :label="__('notification_settings.mention_text')"
                            :placeholder="__('notification_settings.here')"
                            helper="Text sent with critical events. Leave empty to use @here.<br><br>Examples: @everyone, &lt;@USER_ID&gt; (user), &lt;@&amp;ROLE_ID&gt; (role). You can add more mentions and text." />
                    @endif
                    <div class="lg:col-span-2">
                        @can('update', $settings)
                            <x-forms.input type="password" :required="$discordEnabled" id="discordWebhookUrl" :label="__('common.webhook_url')"
                                :helper="__('notification_settings.create_an_incoming_webhook_in_your')" />
                        @else
                            <x-forms.input disabled :label="__('common.webhook_url')" value="Hidden (only admins can view)" />
                        @endcan
                    </div>
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="discord" />
    </div>
    </x-notification.settings-layout>
</div>
