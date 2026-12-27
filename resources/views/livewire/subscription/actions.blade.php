<div wire:init="loadRefundEligibility" class="application-settings-workspace flex flex-col gap-6" x-data="{
    qty: {{ $quantity }},
    get current() { return $wire.server_limits; },
    activeServers: {{ currentTeam()->managedServers()->count() }},
    preview: @js($pricePreview),
    previewError: null,
    loading: false,
    showModal: false,
    async fetchPreview() {
        if (this.qty < 2 || this.qty > 100 || this.qty === this.current) { return; }
        const quantity = this.qty;
        this.loading = true;
        this.preview = null;
        this.previewError = null;
        try {
            const error = await window.callLivewire($wire, 'loadPricePreview', quantity);
            if (this.qty === quantity) {
                this.preview = $wire.pricePreview;
                this.previewError = error;
            }
        } catch {
            this.previewError = 'Could not load price preview. Refresh the page and try again.';
        } finally {
            this.loading = false;
        }
    },
    fmt(cents) {
        if (!this.preview) return '';
        const c = this.preview.currency;
        return c === 'USD' ? '$' + (cents / 100).toFixed(2) : (cents / 100).toFixed(2) + ' ' + c;
    },
    get isReduction() { return this.qty < this.activeServers; },
    get hasChanged() { return this.qty !== this.current; },
    get hasPreview() { return this.preview !== null; },
    openAdjust() {
        this.showModal = true;
    },
    closeAdjust() {
        this.showModal = false;
        this.qty = this.current;
        this.preview = null;
        this.previewError = null;
    }
}" @success.window="preview = null; showModal = false; qty = $wire.server_limits"
    @keydown.escape.window="if (showModal) { closeAdjust(); }">
    @if (subscriptionProvider() === 'stripe')
        {{-- Plan Overview --}}
        <x-application.settings-section :title="__('subscription.plan_and_billing')">
            <div class="flex flex-col gap-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg! font-semibold!">
                            @if (data_get(currentTeam(), 'subscription')->type() == 'dynamic')
                                {{ __('subscription.pay_as_you_go_2') }}
                            @else
                                {{ data_get(currentTeam(), 'subscription')->type() }}
                            @endif
                        </h2>
                        <span class="text-sm text-neutral-500">{{ $billingInterval === 'yearly' ? __('subscription.yearly_billing') : __('subscription.monthly_billing') }}</span>
                        @if (currentTeam()->subscription->stripe_cancel_at_period_end)
                            <x-status-badge type="warning" :label="__('subscription.cancelling_at_end_of_period')" />
                        @else
                            <x-status-badge type="success" :label="__('common.active')" />
                        @endif
                    </div>
                    <div class="text-sm flex items-center gap-2 flex-wrap">
                        <span>
                            <span class="text-neutral-500">{{ __('subscription.active_servers') }}</span>
                            <span class="font-medium {{ currentTeam()->serverOverflow() ? 'text-red-500' : 'dark:text-white' }}">{{ currentTeam()->servers->count() }}</span>
                            <span class="text-neutral-500">/</span>
                            <span class="font-medium dark:text-white" x-text="current"></span>
                            <span class="text-neutral-500">{{ __('subscription.paid') }}</span>
                        </span>
                        @if ($refundCheckLoading)
                            <span class="text-neutral-500">&middot;</span>
                            <x-loading compact :text="__('common.loading_2')" />
                        @elseif ($nextBillingDate)
                            <span class="text-neutral-500">&middot;</span>
                            <span class="text-neutral-500">
                                @if (currentTeam()->subscription->stripe_cancel_at_period_end)
                                    {{ __('subscription.cancels_on') }} <span class="dark:text-white font-medium">{{ $nextBillingDate }}</span>
                                @else
                                    {{ __('subscription.next_billing') }} <span class="dark:text-white font-medium">{{ $nextBillingDate }}</span>
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                @if (currentTeam()->serverOverflow())
                    <x-callout type="danger" :title="__('subscription.server_limit_exceeded')" class="mt-4">
                        {{ __('subscription.you_must_delete_count_servers_or', ['count' => currentTeam()->servers->count() - $server_limits]) }}
                    </x-callout>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <x-forms.button isHighlighted @click="openAdjust()">{{ __('subscription.adjust_server_limit') }}</x-forms.button>
                    <x-forms.button class="gap-2" wire:click="stripeCustomerPortal">
                        <x-reicon name="subscription" class="size-3.5" />
                        {{ __('subscription.open_billing_portal') }}
                    </x-forms.button>
                </div>

                {{-- Adjust Server Limit Modal --}}
                <template x-teleport="body" wire:ignore>
                    <div x-show="showModal"
                        class="fixed top-0 left-0 z-99 flex items-center justify-center w-screen h-screen p-4" x-cloak>
                        <div x-show="showModal" class="absolute inset-0 w-full h-full bg-black/20 backdrop-blur-xs"
                            @click="closeAdjust()">
                        </div>
                        <div x-show="showModal" x-trap.inert.noscroll="showModal" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-adjust-server-limit-title"
                            x-transition:enter="ease-out duration-100"
                            x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave="ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                            class="application-settings-section application-settings-form relative flex max-h-[calc(100vh-2rem)] w-full max-w-xl flex-col shadow-modal">
                            <div class="flex min-h-11 shrink-0 items-center justify-between px-4">
                                <h3 id="{{ $this->getId() }}-adjust-server-limit-title" class="text-[13px]! font-semibold!">{{ __('subscription.adjust_server_limit') }}</h3>
                                <button type="button" @click="closeAdjust()"
                                    class="flex size-7 items-center justify-center rounded-md text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.06] dark:hover:text-fg">
                                    <x-reicon name="x" class="size-3.5" />
                                </button>
                            </div>
                            <div class="application-settings-section-body relative w-auto space-y-4 overflow-y-auto p-4">
                                {{-- Server count input --}}
                                <div>
                                    <label for="{{ $this->getId() }}-paid-servers" class="mb-1.5 block">{{ __('subscription.paid_servers') }}</label>
                                    <div class="flex items-center gap-3">
                                        <input id="{{ $this->getId() }}-paid-servers" type="number" min="{{ $minServerLimit }}" max="{{ $maxServerLimit }}" step="1"
                                            x-model.number="qty"
                                            @input="preview = null; previewError = null"
                                            @change="qty = Math.min({{ $maxServerLimit }}, Math.max({{ $minServerLimit }}, Math.trunc(qty) || {{ $minServerLimit }}))"
                                            class="h-8! w-24 rounded-lg! border-neutral-200! bg-white! px-2! py-0! text-center! text-[13px]! font-semibold! shadow-none! focus:ring-0! dark:border-white/[0.08]! dark:bg-white/[0.04]! dark:text-fg!">
                                        <x-forms.button
                                            isHighlighted
                                            x-bind:disabled="!hasChanged || loading"
                                            @click="fetchPreview()">
                                            {{ __('subscription.calculate_price') }}
                                        </x-forms.button>
                                    </div>
                                </div>

                                {{-- Loading --}}
                                <div x-show="loading" x-cloak>
                                    <x-loading :text="__('subscription.loading_price_preview')" />
                                </div>

                                {{-- Error --}}
                                <p x-show="!loading && previewError" x-cloak role="alert" class="text-sm text-error">
                                    <span x-text="previewError"></span>
                                    If this happens again, please <a href="{{ config('constants.urls.contact') }}" target="_blank" class="underline">{{ __('subscription.contact_us') }}</a>.
                                </p>

                                {{-- Price Preview --}}
                                <div class="space-y-4" x-show="!loading && hasPreview" x-cloak>
                                    <div>
                                        <div class="text-xs font-bold text-neutral-500 uppercase tracking-wide pb-1.5">{{ __('subscription.due_now') }}</div>
                                        <div class="flex justify-between gap-6 text-sm font-bold">
                                            <span class="dark:text-white">{{ __('subscription.prorated_charge') }}</span>
                                            <span class="dark:text-warning" x-text="fmt(preview?.due_now)"></span>
                                        </div>
                                        <p class="text-xs text-neutral-500 pt-1">{{ __('subscription.charged_immediately_to_your_payment_method') }}</p>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-neutral-500 uppercase tracking-wide pb-1.5">
                                            {{ __('subscription.next_billing_cycle') }}
                                            @if ($nextBillingDate)
                                                <span class="normal-case font-normal">&middot; {{ $nextBillingDate }}</span>
                                            @endif
                                        </div>
                                        <div class="space-y-1.5">
                                            <div class="flex justify-between gap-6 text-sm">
                                                <span class="text-neutral-500" x-text="preview?.quantity + ' servers × ' + fmt(preview?.unit_price)"></span>
                                                <span class="dark:text-white" x-text="fmt(preview?.recurring_subtotal)"></span>
                                            </div>
                                            <div class="flex justify-between gap-6 text-sm" x-show="preview?.tax_description" x-cloak>
                                                <span class="text-neutral-500" x-text="preview?.tax_description"></span>
                                                <span class="dark:text-white" x-text="fmt(preview?.recurring_tax)"></span>
                                            </div>
                                            <div class="flex justify-between gap-6 text-sm font-bold pt-1.5 border-t dark:border-coolgray-400 border-neutral-200">
                                                <span class="dark:text-white">{{ __('subscription.total') }} <span x-text="preview?.billing_interval === 'year' ? @js(__('subscription.year')) : @js(__('subscription.month'))">{{ __('subscription.month') }}</span></span>
                                                <span class="dark:text-white" x-text="fmt(preview?.recurring_total)"></span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Update Button with Confirmation --}}
                                    <x-modal-confirmation
                                        :title="__('subscription.confirm_server_limit_update')"
                                        :buttonTitle="__('subscription.update_server_limit')"
                                        submitAction="updateQuantity"
                                        :confirmWithText="false"
                                        :confirmWithPassword="false"
                                        :actions="[
                                            __('subscription.your_server_limit_will_be_updated'),
                                            __('subscription.the_prorated_amount_will_be_invoiced'),
                                        ]"
                                        :warningMessage="__('subscription.this_will_update_your_subscription_and')"
                                        :step2ButtonText="__('subscription.confirm_pay')">
                                        <x-slot:content>
                                            <x-forms.button class="w-full" @click="$wire.set('quantity', qty)">
                                                {{ __('subscription.update_server_limit') }}
                                            </x-forms.button>
                                        </x-slot:content>
                                    </x-modal-confirmation>
                                </div>

                                {{-- Reduction Warning --}}
                                <div x-show="isReduction" x-cloak>
                                    <x-callout type="danger" :title="__('common.warning')">
                                        {{ __('subscription.reducing_below_your_active_server_count') }}
                                    </x-callout>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </x-application.settings-section>

        <x-application.settings-section :title="__('subscription.manage_subscription')">
            {{-- Cancel Subscription --}}
            <section aria-labelledby="subscription-cancellation" class="flex flex-col gap-3">
                <div class="space-y-1">
                    <h3 id="subscription-cancellation" class="text-sm! font-medium!">{{ __('subscription.cancel_subscription') }}</h3>
                    <p class="text-sm text-neutral-500">{{ __('subscription.keep_access_until_the_end_of') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if (currentTeam()->subscription->stripe_cancel_at_period_end)
                        <x-forms.button wire:click="resumeSubscription">{{ __('subscription.resume_subscription') }}</x-forms.button>
                    @else
                        <x-modal-confirmation :title="__('subscription.cancel_at_end_of_billing_period')"
                            :buttonTitle="__('subscription.cancel_at_period_end')" submitAction="cancelAtPeriodEnd"
                            :actions="[
                                __('subscription.your_subscription_will_remain_active_until'),
                                __('subscription.no_further_charges_will_be_made'),
                                __('subscription.you_can_resubscribe_at_any_time'),
                            ]" confirmationText="{{ currentTeam()->name }}"
                            :confirmationLabel="__('subscription.enter_your_team_name_to_confirm')"
                            :shortConfirmationLabel="__('common.team_name')" :step2ButtonText="__('subscription.confirm_cancellation')" />
                        @php
                            $deleteAccountCheckbox = [
                                'id' => 'deleteAccount',
                                'label' => 'Delete my account',
                                'actions' => $deleteAccountActions,
                            ];
                        @endphp
                        @if ($isRefundEligible)
                            <div wire:key="cancel-immediately-refundable">
                                <x-modal-confirmation :title="__('subscription.cancel_immediately_2')" :buttonTitle="__('subscription.cancel_immediately')"
                                    isErrorButton submitAction="cancelImmediately"
                                    :checkboxes="[
                                        [
                                            'id' => 'refundLatestPayment',
                                            'label' => __('subscription.refund_my_latest_payment_eligible_for', ['days' => $refundDaysRemaining]),
                                            'default_warning' => __('subscription.no_refund_will_be_issued_for'),
                                        ],
                                        ...($canDeleteAccount ? [$deleteAccountCheckbox] : []),
                                    ]"
                                    :actions="[
                                        __('subscription.your_subscription_will_be_cancelled_immediately'),
                                        __('subscription.all_servers_will_be_deactivated'),
                                    ]" confirmationText="{{ currentTeam()->name }}"
                                    :confirmationLabel="__('subscription.enter_your_team_name_to_confirm')"
                                    :shortConfirmationLabel="__('common.team_name')" :step2ButtonText="__('subscription.permanently_cancel')" />
                            </div>
                        @else
                            <div wire:key="cancel-immediately-standard">
                                <x-modal-confirmation :title="__('subscription.cancel_immediately_2')" :buttonTitle="__('subscription.cancel_immediately')"
                                    isErrorButton submitAction="cancelImmediately"
                                    :checkboxes="$canDeleteAccount ? [$deleteAccountCheckbox] : []"
                                    :actions="[
                                        __('subscription.your_subscription_will_be_cancelled_immediately'),
                                        __('subscription.all_servers_will_be_deactivated'),
                                        __('subscription.no_refund_will_be_issued_for'),
                                    ]" confirmationText="{{ currentTeam()->name }}"
                                    :confirmationLabel="__('subscription.enter_your_team_name_to_confirm')"
                                    :shortConfirmationLabel="__('common.team_name')" :step2ButtonText="__('subscription.permanently_cancel')" />
                            </div>
                        @endif
                    @endif
                </div>
                @if (currentTeam()->subscription->stripe_cancel_at_period_end)
                    <p class="text-sm text-neutral-500">{{ __('subscription.your_subscription_is_set_to_cancel') }}</p>
                @elseif (isCloud() && $deleteAccountBlockers)
                    <p class="text-sm text-neutral-500">{{ __('subscription.to_also_delete_your_account_first', ['delete_account_blockers' => implode(' ', $deleteAccountBlockers)]) }}</p>
                @endif
            </section>

            {{-- Refund --}}
            <section aria-labelledby="subscription-refund" class="mt-5 flex flex-col gap-3 border-t border-neutral-200 pt-5 dark:border-white/[0.08]">
                <h3 id="subscription-refund" class="text-sm! font-medium!">{{ __('subscription.refund') }}</h3>
                @if (! $refundCheckLoading && $isRefundEligible)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-modal-confirmation :title="__('subscription.request_full_refund_2')" :buttonTitle="__('subscription.request_full_refund')"
                            isErrorButton submitAction="refundSubscription"
                            :actions="[
                                __('subscription.your_latest_payment_will_be_fully'),
                                __('subscription.your_subscription_will_be_cancelled_immediately'),
                                __('subscription.all_servers_will_be_deactivated'),
                            ]" confirmationText="{{ currentTeam()->name }}"
                            :confirmationLabel="__('subscription.enter_your_team_name_to_confirm')" :shortConfirmationLabel="__('common.team_name')"
                            :step2ButtonText="__('subscription.confirm_refund_cancel')" />
                    </div>
                @endif
                <div class="text-sm text-neutral-500">
                    @if ($refundCheckLoading)
                        <x-loading compact :text="__('subscription.checking_refund_eligibility')" />
                    @elseif ($isRefundEligible)
                        {!! __('subscription.eligible_for_a_full_refund_mdash', ['days' => '<strong class="dark:text-warning">'.e($refundDaysRemaining).'</strong>']) !!}
                    @elseif ($refundAlreadyUsed)
                        {{ __('subscription.refund_already_processed_each_team_is') }}
                    @else
                        {{ __('subscription.not_eligible_for_a_refund') }}
                    @endif
                </div>
            </section>

        </x-application.settings-section>

        <div class="text-sm text-neutral-500">
            {{ __('subscription.need_help') }} <a class="underline dark:text-white" href="{{ config('constants.urls.contact') }}" target="_blank">{{ __('subscription.contact_us_2') }}</a>
        </div>
    @endif
</div>
