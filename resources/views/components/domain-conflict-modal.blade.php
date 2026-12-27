@props([
    'conflicts' => [],
    'showModal' => false,
    'confirmAction' => 'confirmDomainUsage',
])

@if ($showModal && count($conflicts) > 0)
    <div x-data="{ modalOpen: true }" x-init="$nextTick(() => { modalOpen = true })"
        @keydown.escape.window="modalOpen = false; $wire.set('showDomainConflictModal', false)"
        :class="{ 'z-40': modalOpen }" class="relative w-auto h-auto">
        <template x-teleport="body">
            <div x-show="modalOpen"
                class="fixed inset-0 z-99 flex min-h-full items-center justify-center overflow-y-auto p-4" x-cloak>
                <div x-show="modalOpen" class="absolute inset-0 bg-black/50 backdrop-blur-[2px]"></div>
                <div x-show="modalOpen" x-trap.inert.noscroll="modalOpen" role="dialog" aria-modal="true"
                    aria-labelledby="domain-conflict-modal-title" x-transition:enter="ease-out duration-100"
                    x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                    class="application-settings-form application-settings-section relative w-full lg:min-w-[36rem] lg:max-w-2xl"
                    style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                    <header>
                        <h3 id="domain-conflict-modal-title">{{ __('common.domain_already_in_use') }}</h3>
                        <button @click="modalOpen = false; $wire.set('showDomainConflictModal', false)" aria-label="{{ __('common.close') }}"
                            class="flex size-7 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.06] dark:hover:text-fg">
                            <x-reicon name="x" class="size-4" />
                        </button>
                    </header>
                    <div class="application-settings-section-body">
                        <x-callout type="danger" :title="__('common.domain_conflict_detected')" class="mb-4">
                            {{ __('common.the_following_domain_s_are_already') }}
                        </x-callout>

                        <div class="mb-4">
                            <ul class="space-y-2">
                                @foreach ($conflicts as $conflict)
                                    <li class="flex items-start text-[12px] leading-5 text-red-600 dark:text-red-400">
                                        <div>
                                            <strong>{{ $conflict['domain'] }}</strong> {{ __('common.is_used_by') }}
                                            @if ($conflict['resource_type'] === 'instance' || blank($conflict['resource_link'] ?? null))
                                                <strong>{{ $conflict['resource_name'] }}</strong>
                                            @else
                                                <a href="{{ $conflict['resource_link'] }}" target="_blank"
                                                    class="underline hover:text-red-400">
                                                    {{ $conflict['resource_name'] }}
                                                </a>
                                            @endif
                                            ({{ $conflict['resource_type'] }}@if (filled($conflict['service_name'] ?? null)): {{ $conflict['service_name'] }}@endif)
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <x-callout type="warning" :title="__('common.what_will_happen_if_you_continue')" class="mb-4">
                            @if (isset($consequences))
                                {{ $consequences }}
                            @else
                                <ul class="mt-2 ml-4 list-disc">
                                    <li>{{ __('common.only_one_resource_will_be_accessible') }}</li>
                                    <li>{{ __('common.the_routing_behavior_will_be_unpredictable') }}</li>
                                    <li>{{ __('common.you_may_experience_service_disruptions') }}</li>
                                    <li>{{ __('common.ssl_certificates_might_not_work_correctly') }}</li>
                                </ul>
                            @endif
                        </x-callout>

                        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                            <x-forms.button @click="modalOpen = false; $wire.set('showDomainConflictModal', false)">
                                {{ __('common.cancel') }}
                            </x-forms.button>
                            <x-forms.button wire:click="{{ $confirmAction }}" @click="modalOpen = false" isError>
                                {{ __('common.proceed_anyway') }}
                            </x-forms.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif
