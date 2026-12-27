<div class="application-settings-form w-full max-w-none">
    <x-slot:title>
        {{ __('subscription.subscribe') }} | Coolify
    </x-slot>

    <x-dashboard.navbar section="subscription" :title="__('common.subscription')"
        :subtitle="__('subscription.choose_a_plan_for_coolify_cloud')" />

    @if (auth()->user()->isAdminFromSession())
        @if ($loading)
            <div wire:init="getStripeStatus">
                <x-skeleton.settings-sections :count="2" :label="__('subscription.loading_your_subscription_status')" />
            </div>
        @else
            @if ($isUnpaid)
                <x-application.settings-section :title="__('subscription.payment_failed')"
                    :description="__('subscription.your_latest_coolify_cloud_payment_could')">
                    <x-callout type="danger" :title="__('subscription.subscription_payment_is_past_due')">
                        {{ __('subscription.update_the_payment_method_or_settle') }}
                    </x-callout>
                    <div class="mt-4">
                        <x-forms.button wire:click="stripeCustomerPortal" isHighlighted>{{ __('subscription.open_billing_portal') }}</x-forms.button>
                    </div>
                </x-application.settings-section>
            @else
                @if ($isCancelled || ! data_get(currentTeam(), 'subscription'))
                    <x-callout type="warning" :title="__('subscription.no_active_subscription')" class="mb-6">
                        {{ __('subscription.choose_a_plan_to_continue_using') }}
                    </x-callout>
                @endif
                {{-- Stripe is the only cloud provider; always render pricing so the page is never blank. --}}
                <livewire:subscription.pricing-plans />
            @endif
        @endif
    @else
        <x-application.settings-section :title="__('common.subscription')"
            :description="__('subscription.only_team_administrators_can_manage_billing')">
            <x-callout type="danger" :title="__('common.insufficient_permissions')">
                {{ __('subscription.you_are_not_an_admin_so') }}
                <a class="underline dark:text-white" href="{{ config('constants.urls.contact') }}"
                    target="_blank">{{ __('subscription.contact_us') }}</a>.
            </x-callout>
        </x-application.settings-section>
    @endif
</div>
