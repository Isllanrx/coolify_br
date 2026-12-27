<div x-data="{ selected: 'monthly' }" class="w-full">
    <x-application.settings-section :title="__('subscription.pay_as_you_go')"
        :description="__('subscription.dynamic_pricing_based_on_the_number')">
        <x-slot:actions>
            <div
                class="flex h-8 items-center rounded-lg border border-neutral-200 bg-neutral-100 p-0.5 dark:border-white/[0.08] dark:bg-white/[0.035]">
                <button type="button" x-on:click="selected = 'monthly'"
                    class="app-tab h-6! px-2.5!"
                    :class="selected === 'monthly'
                        ? 'bg-coollabs/10 text-coollabs ring-1 ring-coollabs/25 dark:bg-brand/15 dark:text-brand-light dark:ring-brand-light/25'
                        : ''">
                    {{ __('subscription.monthly') }}
                </button>
                <button type="button" x-on:click="selected = 'yearly'"
                    class="app-tab h-6! px-2.5!"
                    :class="selected === 'yearly'
                        ? 'bg-coollabs/10 text-coollabs ring-1 ring-coollabs/25 dark:bg-brand/15 dark:text-brand-light dark:ring-brand-light/25'
                        : ''">
                    {{ __('subscription.yearly') }}
                </button>
            </div>
        </x-slot:actions>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)]">
            <div
                class="rounded-[10px] border border-neutral-200 bg-neutral-50 p-4 dark:border-white/[0.08] dark:bg-white/[0.05]">
                <p class="text-[11px] font-medium text-neutral-500 dark:text-fg-faint">{{ __('subscription.base_price') }}</p>
                <div class="mt-2 flex items-end gap-1.5">
                    <span x-show="selected === 'monthly'" x-cloak
                        class="text-2xl font-semibold tracking-tight">$5</span>
                    <span x-show="selected === 'yearly'" x-cloak
                        class="text-2xl font-semibold tracking-tight">$4</span>
                    <span class="pb-0.5 text-[12px] text-neutral-500 dark:text-fg-dim">{{ __('subscription.per_month') }}</span>
                </div>
                <p class="mt-2 text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
                    <span x-show="selected === 'monthly'" x-cloak>{{ __('subscription.3_per_additional_server_billed_monthly') }}</span>
                    <span x-show="selected === 'yearly'" x-cloak>{{ __('subscription.2_70_per_additional_server_billed') }}</span>
                </p>

                <div class="mt-4">
                    <x-forms.button x-show="selected === 'monthly'" x-cloak class="w-full justify-center"
                        wire:click="subscribeStripe('dynamic-monthly')" isHighlighted>
                        {{ __('subscription.subscribe_monthly') }}
                    </x-forms.button>
                    <x-forms.button x-show="selected === 'yearly'" x-cloak class="w-full justify-center"
                        wire:click="subscribeStripe('dynamic-yearly')" isHighlighted>
                        {{ __('subscription.subscribe_yearly') }}
                    </x-forms.button>
                </div>
            </div>

            <div class="divide-y divide-neutral-200 dark:divide-white/[0.07]">
                @foreach ([
                    __('subscription.connect_unlimited_servers'),
                    __('subscription.deploy_unlimited_resources_per_server'),
                    __('subscription.transactional_email_notifications'),
                    __('subscription.support_by_email'),
                    __('subscription.all_upcoming_platform_features'),
                ] as $feature)
                    <div class="flex min-h-10 items-center gap-2.5 py-2 text-[12px]">
                        <x-reicon name="check-circle" class="size-4 shrink-0 text-emerald-500" />
                        <span>{{ $feature }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="mt-5 text-[11px] leading-5 text-neutral-500 dark:text-fg-faint">
            {{ __('subscription.bring_your_own_servers_from_any') }}
        </p>
    </x-application.settings-section>
</div>
