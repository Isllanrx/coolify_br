<div class="application-settings-form w-full max-w-none">
    <x-slot:title>
        {{ __('common.subscription') }} | Coolify
    </x-slot>

    <x-dashboard.navbar section="subscription" :title="__('common.subscription')"
        :subtitle="__('subscription.plan_and_billing_for_coolify_cloud')" />

    <livewire:subscription.actions />
</div>
