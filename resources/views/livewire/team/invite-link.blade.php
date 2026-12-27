<div>
    @can('manageInvitations', currentTeam())
        <form wire:submit="viaLink">
            <x-application.settings-section :title="__('team.invite_a_member')"
                :description="__('team.create_a_reusable_invitation_link_or')">
                <x-slot:actions>
                    @if (is_transactional_emails_enabled())
                        <x-forms.button type="button" wire:click.prevent="viaEmail">
                            <x-reicon name="notifications" class="size-3.5" />
                            {{ __('common.send_email') }}
                        </x-forms.button>
                    @endif
                    <x-forms.button type="submit" wire:target="viaLink"
                        defaultClass="button button-highlighted">
                        <x-reicon name="plus" class="size-3.5" />
                        {{ __('team.generate_link') }}
                    </x-forms.button>
                </x-slot:actions>

                @if (!is_transactional_emails_enabled() && isInstanceAdmin())
                    <x-callout type="warning" :title="__('team.email_delivery_is_not_configured')">
                        {{ __('team.configure_transactional_email_in_instance_settings') }}
                    </x-callout>
                @endif

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <x-forms.input id="email" type="email" :label="__('team.email_address')"
                        :placeholder="__('team.teammate_example_com')" required />
                    <div class="flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <x-forms.listbox id="role" :label="__('common.role')" :options="array_values(array_filter([
                                auth()->user()->role() === 'owner' ? ['value' => 'owner', 'label' => __('common.owner')] : null,
                                ['value' => 'admin', 'label' => __('common.admin')],
                                ['value' => 'member', 'label' => __('team.member')],
                            ]))" />
                        </div>
                        <div x-show="$wire.role === 'member'" class="shrink-0">
                            <x-forms.button type="button" defaultClass="button button-highlighted"
                                title="{{ \App\Services\Access\MemberAccess::summary($grants) }}"
                                wire:click="$dispatch('open-invitation-access', { access: {{ Js::from($grants) }} })">
                                <x-reicon name="keys" class="size-3.5" />
                                {{ __('common.scopes') }}
                            </x-forms.button>
                        </div>
                    </div>
                    <p x-show="$wire.role === 'member'" class="text-[12px] text-neutral-500 lg:col-span-2 dark:text-fg-faint">
                        Scopes: <span class="text-neutral-700 dark:text-fg-dim">{{ \App\Services\Access\MemberAccess::summary($grants) }}</span>
                    </p>
                </div>
            </x-application.settings-section>
        </form>
    @endcan
</div>
