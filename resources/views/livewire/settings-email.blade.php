<div>
    <x-slot:title>
        {{ __('settings.transactional_email') }} | Coolify
    </x-slot>

    <x-settings.layout>
    <div class="application-settings-form mx-auto flex w-full max-w-none min-w-0 flex-col gap-6">
        {{-- One bar for the whole page. Save validates only the provider that is selected. --}}
        <x-unsaved-bar action="submit"
            targets="smtpFromName,smtpFromAddress,smtpHost,smtpPort,smtpEncryption,smtpUsername,smtpPassword,smtpTimeout,smtpEhloDomain,resendApiKey,resendFromName,resendFromAddress,notificationFromName,notificationFromAddress" />

        <form wire:submit="submit">
            <x-application.settings-section :title="__('common.email_delivery')"
                :description="__('common.only_one_provider_sends_email_select')">
                <x-slot:badges>
                    <div class="w-40">
                        <x-forms.listbox id="emailProvider" onChange="selectEmailProvider"
                            :options="collect(email_provider_labels())
                                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                                ->values()
                                ->all()" />
                    </div>
                </x-slot:badges>
                <x-slot:actions>
                    @include('livewire.partials.settings-email-send-test')
                </x-slot:actions>
                <div class="grid gap-4 lg:grid-cols-3">
                    @if ($emailProvider === 'none')
                        <p class="text-sm text-neutral-500 lg:col-span-3 dark:text-neutral-400">
                            {{ __('settings.coolify_does_not_send_email_select') }}
                        </p>
                    @endif

                    @if ($emailProvider !== $this->activeEmailProvider)
                        <div class="lg:col-span-3">
                            <x-callout type="warning" :title="__('common.not_active_yet')">
                                {{ __('common.enter_the_email_provider_settings_and', ['email_provider' => email_provider_labels()[$emailProvider]]) }}
                                @if ($this->activeEmailProvider === 'none')
                                    {{ __('settings.until_then_coolify_does_not_send') }}
                                @else
                                    {{ __('common.until_then_coolify_sends_email_with', ['active_email_provider' => email_provider_labels()[$this->activeEmailProvider]]) }}
                                @endif
                            </x-callout>
                        </div>
                    @endif

                    @if ($emailProvider === 'smtp')
                        @include('livewire.partials.smtp-server-picker')
                    @elseif ($emailProvider === 'resend')
                        <x-forms.input required type="password" id="resendApiKey" :placeholder="__('common.api_key')"
                            :label="__('common.resend_api_key')" autocomplete="new-password" />
                        <x-forms.input required id="resendFromName" :helper="__('common.name_shown_in_email_from_resend')"
                            :label="__('common.from_name')" />
                        <x-forms.input required id="resendFromAddress"
                            :helper="__('common.address_used_in_email_from_resend')"
                            :label="__('common.from_address')" />
                    @endif

                    @if ($emailProvider !== 'none')
                        <x-forms.input id="notificationFromName" :placeholder="__('settings.uses_the_from_name_when_empty')"
                            :helper="__('settings.name_shown_in_notification_emails_deployments')"
                            :label="__('settings.notification_from_name')" />
                        <x-forms.input id="notificationFromAddress" :placeholder="__('settings.uses_the_from_address_when_empty')"
                            :helper="__('settings.address_used_for_notification_emails_password')"
                            :label="__('settings.notification_from_address')" />
                    @endif
                </div>
            </x-application.settings-section>
        </form>
    </div>
    </x-settings.layout>
</div>
