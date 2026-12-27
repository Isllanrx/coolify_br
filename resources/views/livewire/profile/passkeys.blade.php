<div>
    @if ($enabled)
        @assets
            @vite('resources/js/passkeys.js')
        @endassets
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('common.passkeys') }}</h2>
                    <p>{{ __('profile.sign_in_with_your_fingerprint_face') }}</p>
                </div>
                @if ($available && ! $show_form)
                    <a class="button" href="{{ route('profile.passkeys.confirm') }}">{{ __('profile.add_passkey') }}</a>
                @endif
            </div>
            <div class="application-settings-section-body flex flex-col gap-4">
                @unless ($available)
                    <x-callout type="info" :title="__('profile.passkeys_are_not_available_on_this')">
                        {!! __('profile.passkeys_need_https_on_the_instance', ['localhost' => '<code>localhost</code>']) !!}
                    </x-callout>
                @endunless

                @if ($available && $show_form)
                    <form class="flex flex-col gap-2" x-data="{
                            name: '',
                            loading: false,
                            error: null,
                            init() {
                                const ready = () => { this.name = this.name || window.passkeyDeviceName(); };
                                window.Passkeys ? ready() : window.addEventListener('passkeys:ready', ready, { once: true });
                            },
                            async register() {
                                this.loading = true;
                                this.error = null;
                                try {
                                    if (!window.Passkeys?.isSupported()) {
                                        throw new Error('This browser does not support passkeys.');
                                    }
                                    await window.Passkeys.register({ name: this.name });
                                    await $wire.registered();
                                } catch (e) {
                                    if (e.name !== 'UserCancelledError') {
                                        this.error = e.message;
                                    }
                                } finally {
                                    this.loading = false;
                                }
                            },
                        }" x-on:submit.prevent="register()">
                        <div class="flex items-end gap-2">
                            <x-forms.input x-model="name" :label="__('profile.passkey_name')" required maxlength="255" />
                            <x-forms.button type="submit" isHighlighted x-bind:disabled="loading">{{ __('profile.create_passkey') }}</x-forms.button>
                            <x-forms.button type="button" wire:click="$set('show_form', false)">{{ __('common.cancel') }}</x-forms.button>
                        </div>
                        <p x-cloak x-show="error" x-text="error" class="text-sm text-error"></p>
                    </form>
                @endif

                @forelse ($passkeys as $passkey)
                    <div wire:key="passkey-{{ $passkey->id }}"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 p-3 dark:border-white/[0.07]"
                        x-data="{ editing: false, name: @js($passkey->name), saved: @js($passkey->name) }">
                        <div class="min-w-0">
                            <div x-show="!editing" class="text-sm font-semibold text-black dark:text-fg">{{ $passkey->name }}</div>
                            <form x-cloak x-show="editing" class="flex items-end gap-2"
                                x-on:submit.prevent="$wire.rename({{ $passkey->id }}, name).then(ok => { if (ok) { saved = name; editing = false; } })">
                                <x-forms.input x-model="name" required maxlength="255" :aria-label="__('profile.passkey_name')" />
                                <x-forms.button type="submit">{{ __('common.save') }}</x-forms.button>
                            </form>
                            <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                                {{ $passkey->authenticator ?? __('profile.passkey') }}
                                {{ __('profile.added_time', ['time' => $passkey->created_at->diffForHumans()]) }}
                                · {{ $passkey->last_used_at ? __('profile.last_used_time', ['time' => $passkey->last_used_at->diffForHumans()]) : __('profile.not_used_yet') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-forms.button type="button" x-on:click="editing = !editing; name = saved">
                                <span x-text="editing ? @js(__('common.cancel')) : @js(__('common.rename'))"></span>
                            </x-forms.button>
                            <div wire:key="passkey-delete-{{ $passkey->id }}-{{ md5($passkey->name) }}">
                                <x-modal-confirmation :title="__('profile.delete_passkey_2')" :buttonTitle="__('common.delete')" isErrorButton
                                    submitAction="delete({{ $passkey->id }})"
                                    :actions="[__('profile.you_cannot_sign_in_with_this')]"
                                    confirmationText="{{ $passkey->name }}"
                                    :confirmationLabel="__('profile.enter_the_passkey_name_to_confirm')"
                                    :shortConfirmationLabel="__('profile.passkey_name')" :step3ButtonText="__('profile.delete_passkey')" />
                            </div>
                        </div>
                    </div>
                @empty
                    @if ($available && ! $show_form)
                        <x-empty size="sm" :title="__('profile.no_passkeys')"
                            :description="__('profile.add_a_passkey_to_sign_in')"
                            icon-name="keys" />
                    @endif
                @endforelse

                @error('name')
                    <p class="text-sm text-error">{{ $message }}</p>
                @enderror
            </div>
        </section>
    @endif
</div>
