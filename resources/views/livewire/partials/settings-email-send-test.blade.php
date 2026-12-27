@php
    $inputId ??= 'testEmailAddress';
@endphp

@if (is_transactional_emails_enabled() && auth()->user()->isAdminFromSession())
    <x-modal-input :title="__('common.send_test_email')">
        <x-slot:content>
            <button type="button" class="button">
                <x-reicon name="notifications" class="size-3.5" />
                {{ __('common.send_test') }}
            </button>
        </x-slot:content>
        <form wire:submit.prevent="sendTestEmail" class="application-settings-form flex flex-col gap-4">
            <x-forms.input wire:model="testEmailAddress" :placeholder="__('common.test_example_com')" :id="$inputId"
                :label="__('common.recipient')" required />
            <x-forms.checkbox id="testUsesNotificationSender" :label="__('settings.send_from_the_notification_sender')" />
            <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                <button type="submit" class="button" @click="modalOpen=false">{{ __('common.send_email') }}</button>
            </div>
        </form>
    </x-modal-input>
@else
    {{-- Always show the button, so that admins know a test is possible once a provider is saved. --}}
    <button type="button" class="button" disabled
        title="{{ is_transactional_emails_enabled() ? 'Only admins can send a test email.' : 'Save an email provider first.' }}">
        <x-reicon name="notifications" class="size-3.5" />
        {{ __('common.send_test') }}
    </button>
@endif
