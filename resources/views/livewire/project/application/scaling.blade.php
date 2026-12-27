<form wire:submit="submit" class="application-settings-form mb-6 flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section id="replicas-section" :title="__('application.replicas')"
        :helper="__('application.run_more_than_one_container_of')">
        <x-slot:actions>
            <x-experimental-badge />
        </x-slot:actions>

        @if ($application->build_pack === 'dockercompose')
            <p class="text-[13px] text-neutral-500 dark:text-fg-dim">{{ $unavailableReason }}</p>
        @else
            @if ($unavailableReason)
                <x-callout :type="$application->replicas > 1 ? 'warning' : 'info'" :title="__('application.replicas_are_unavailable')" class="mb-4">
                    {{ $unavailableReason }}
                    @if ($application->replicas > 1)
                        {{ __('application.only_one_container_runs_set_the') }}
                    @endif
                </x-callout>
            @elseif ($application->persistentStorages()->exists())
                <x-callout type="warning" :title="__('application.replicas_share_persistent_storage')" class="mb-4">
                    {{ __('application.all_replicas_use_the_same_volumes') }}
                </x-callout>
            @endif

            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input id="replicas" type="number" min="1" :max="\App\Models\Application::MAX_REPLICAS" required
                    :label="__('application.replicas')" :disabled="filled($unavailableReason) && $application->replicas <= 1" canGate="update"
                    :canResource="$application" />
            </div>
            <p class="mt-3 text-[13px] text-neutral-500 dark:text-fg-dim">
                {{ __('application.replicas_run_on_one_server_to') }}
            </p>
        @endif
    </x-application.settings-section>

    @if ($application->build_pack !== 'dockercompose')
        <x-application.settings-section id="load-balancer-section" :title="__('application.load_balancer')"
            :helper="__('application.how_the_proxy_shares_the_requests')">
            @if ($loadBalancerUnavailableReason)
                <x-callout type="info" :title="__('application.load_balancer_is_unavailable')">{{ $loadBalancerUnavailableReason }}</x-callout>
            @else
                <div x-data class="flex flex-col gap-4">
                    <x-callout type="info" :title="__('application.load_balancer_needs_replicas')" x-show="Number($wire.replicas) < 2">
                        {{ __('application.set_more_than_one_replica_to') }}
                    </x-callout>
                    <fieldset x-bind:disabled="Number($wire.replicas) < 2" class="flex min-w-0 flex-col gap-4"
                        x-data="{ clientIp: @js(\App\Enums\LoadBalancerStrategy::ClientIp->value) }">
                        <div class="grid items-end gap-4 lg:grid-cols-2">
                            <x-forms.listbox id="loadBalancerStrategy" :label="__('application.strategy')" :options="$strategies"
                                canGate="update" :canResource="$application" />
                            <div x-show="$wire.loadBalancerStrategy !== clientIp" class="-mx-2.5">
                                <x-forms.checkbox id="isStickySessionEnabled" :label="__('application.sticky_sessions')"
                                    :helper="__('application.the_proxy_sets_a_cookie_so')"
                                    fullWidth canGate="update" :canResource="$application" />
                            </div>
                            <p x-show="$wire.loadBalancerStrategy === clientIp"
                                class="flex min-h-9 items-center text-[13px] text-neutral-500 dark:text-fg-dim">
                                {{ __('application.client_ip_already_keeps_each_visitor') }}
                            </p>
                        </div>
                        <div x-show="$wire.isStickySessionEnabled && $wire.loadBalancerStrategy !== clientIp"
                            class="grid gap-4 lg:grid-cols-2">
                            <x-forms.input id="stickySessionCookieName" :label="__('application.cookie_name')" required
                                :helper="__('application.lowercase_letters_digits_and_starting_with')"
                                canGate="update" :canResource="$application" />
                            <x-forms.listbox id="stickySessionMaxAge" :label="__('application.keep_the_cookie_for')"
                                :options="$stickySessionDurations" :disabled="! $supportsStickySessionMaxAge"
                                :helper="$supportsStickySessionMaxAge ? null : 'The proxy of this server keeps the cookie until the browser closes. Traefik 3.0 or the current Caddy proxy can keep it longer.'"
                                canGate="update" :canResource="$application" />
                        </div>
                    </fieldset>
                </div>
            @endif
        </x-application.settings-section>
    @endif
</form>
