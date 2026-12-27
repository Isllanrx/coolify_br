<div x-data="{
    emailModalOpen: @js($show_verification),
    openEmailModal() {
        this.emailModalOpen = true;
        this.$nextTick(() => this.$refs.newEmailInput?.focus());
    },
}"
    @close-email-change-modal.window="emailModalOpen = false">
    <x-slot:title>{{ __('profile.profile') }} | Coolify</x-slot>
    <div class="mt-8 flex w-full max-w-none flex-col gap-6 lg:mt-3">

        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <section class="application-settings-section">
                <div class="application-settings-section-header">
                    <div>
                        <h2>{{ __('profile.profile_details') }}</h2>
                        <p>{{ __('profile.your_avatar_display_name_and_verified') }}</p>
                    </div>
                </div>
                <div class="application-settings-section-body grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2" x-data="{
                        preview: null,
                        processing: false,
                        uploadError: null,
                        async prepareAvatar(event) {
                            const file = event.target.files?.[0];
                            if (!file) return;
                            this.processing = true;
                            this.uploadError = null;

                            try {
                                const dataUrl = await new Promise((resolve, reject) => {
                                    const reader = new FileReader();
                                    reader.onload = () => resolve(reader.result);
                                    reader.onerror = reject;
                                    reader.readAsDataURL(file);
                                });
                                const image = await new Promise((resolve, reject) => {
                                    const element = new Image();
                                    element.onload = () => resolve(element);
                                    element.onerror = reject;
                                    element.src = dataUrl;
                                });
                                const cropSize = Math.min(image.naturalWidth, image.naturalHeight);
                                const canvas = document.createElement('canvas');
                                canvas.width = 256;
                                canvas.height = 256;
                                const context = canvas.getContext('2d');
                                context.fillStyle = '#ffffff';
                                context.fillRect(0, 0, 256, 256);
                                context.drawImage(
                                    image,
                                    (image.naturalWidth - cropSize) / 2,
                                    (image.naturalHeight - cropSize) / 2,
                                    cropSize,
                                    cropSize,
                                    0,
                                    0,
                                    256,
                                    256,
                                );
                                const blob = await new Promise((resolve, reject) => {
                                    canvas.toBlob(value => value ? resolve(value) : reject(new Error('JPEG compression failed')), 'image/jpeg', 0.8);
                                });
                                const previewUrl = URL.createObjectURL(blob);
                                const compressed = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
                                this.$wire.upload('avatar', compressed, async () => {
                                    try {
                                        const uploaded = await this.$wire.uploadAvatar();
                                        if (uploaded) {
                                            if (this.preview) URL.revokeObjectURL(this.preview);
                                            this.preview = previewUrl;
                                        } else {
                                            URL.revokeObjectURL(previewUrl);
                                        }
                                    } catch (error) {
                                        URL.revokeObjectURL(previewUrl);
                                        this.uploadError = @js(__('common.the_image_could_not_be_uploaded'));
                                    } finally {
                                        this.processing = false;
                                    }
                                }, () => {
                                    URL.revokeObjectURL(previewUrl);
                                    this.processing = false;
                                    this.uploadError = @js(__('common.the_image_could_not_be_uploaded'));
                                });
                            } catch (error) {
                                this.processing = false;
                                this.uploadError = @js(__('common.the_image_could_not_be_processed'));
                            }
                        },
                    }">
                        <div class="mb-2 text-sm font-medium leading-4">{{ __('common.avatar') }}</div>
                        <div class="flex items-center gap-4">
                            <div class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-neutral-200 text-2xl font-semibold text-neutral-700 dark:bg-white/[0.1] dark:text-fg">
                                <img x-cloak x-show="preview" :src="preview" alt="{{ __('profile.profile_picture_preview') }}"
                                    class="h-full w-full object-cover">
                                @if (auth()->user()->avatar_path)
                                    <img src="{{ profile_avatar_url(auth()->user()) }}"
                                        x-show="!preview" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                                @else
                                    <span x-show="!preview">
                                        {{ strtoupper(mb_substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col gap-2">
                                <div class="flex flex-wrap gap-2">
                                    <input x-ref="avatarInput" type="file" x-on:change="prepareAvatar($event)"
                                        accept="image/jpeg,image/png,image/webp" class="hidden">
                                    <x-forms.button type="button" x-on:click="$refs.avatarInput.click()"
                                        x-bind:disabled="processing">
                                        <span x-text="processing ? @js(__('common.uploading')) : @js(__('common.browse'))"></span>
                                    </x-forms.button>
                                    @if (auth()->user()->avatar_path)
                                        <x-forms.button type="button" wire:click="removeAvatar" x-bind:disabled="processing"
                                            isError>{{ __('common.remove') }}</x-forms.button>
                                    @endif
                                </div>
                                <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('profile.jpg_png_or_webp_shown_in') }}</p>
                                <p x-cloak x-show="uploadError" x-text="uploadError" class="text-xs text-red-500"></p>
                                @error('avatar')
                                    <p class="text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <x-forms.input id="name" :label="__('common.name')" required />
                    <div class="flex items-end gap-2">
                        <x-forms.input id="email" :label="__('common.email')" readonly />
                        <x-forms.button @click="openEmailModal()" type="button"
                            :disabled="$uses_sso" x-bind:disabled="emailModalOpen || {{ $uses_sso ? 'true' : 'false' }}">
                            {{ __('profile.change') }}
                        </x-forms.button>
                    </div>
                </div>
             </section>
         </form>

         @if ($uses_sso)
             <x-callout type="info" :title="__('profile.email_managed_by_sso')">
                 {{ __('profile.signed_in_with_sso') }} @if ($sso_provider_label) ({{ $sso_provider_label }}) @endif. {{ __('profile.email_is_managed_by_your_sso') }}
             </x-callout>
         @endif

         @if (! $uses_sso)
         <template x-teleport="body">
            <div x-show="emailModalOpen" x-cloak
                class="fixed inset-0 z-99 flex h-screen w-screen items-center justify-center p-4">
                <div class="absolute inset-0 h-full w-full bg-black/55 backdrop-blur-[3px]"></div>
                <div x-show="emailModalOpen" x-trap.inert.noscroll="emailModalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-email-title"
                    class="application-settings-form application-settings-section relative w-full max-w-xl overflow-hidden"
                    style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                    <header>
                        <div>
                            <h3 id="{{ $this->getId() }}-email-title">{{ $show_verification ? 'Verify new email' : 'Change email' }}</h3>
                            <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                                @if ($show_verification)
                                    {{ __('profile.code_sent_to_email', ['email' => $new_email ?: auth()->user()->pending_email]) }}
                                @else
                                    {{ __('profile.a_six_digit_verification_code_will') }}
                                @endif
                            </p>
                        </div>
                        <button type="button"
                            @click="@if ($show_verification) $wire.cancelEmailChange().then(() => emailModalOpen = false) @else emailModalOpen = false @endif"
                            class="icon-button shrink-0" aria-label="{{ __('common.close') }}">
                            <x-reicon name="x" class="size-4" />
                        </button>
                    </header>

                    @if ($show_verification)
                        <form wire:submit="verifyEmailChange" class="application-settings-section-body space-y-4">
                            <x-forms.input id="email_verification_code" :label="__('profile.verification_code')" required
                                inputmode="numeric" maxlength="6" />
                            <p class="text-xs text-neutral-500 dark:text-fg-dim">
                                {{ __('profile.the_code_expires_after_minutes_minutes', ['minutes' => config('constants.email_change.verification_code_expiry_minutes', 10)]) }}
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-forms.button wire:click="resendVerificationCode" type="button">{{ __('profile.resend_code') }}</x-forms.button>
                                <x-forms.button type="submit" isHighlighted>{{ __('profile.verify_email') }}</x-forms.button>
                            </div>
                        </form>
                    @else
                        <form wire:submit="requestEmailChange" class="application-settings-section-body space-y-4">
                            <x-forms.input id="new_email" :label="__('profile.new_email_address')" required type="email"
                                x-ref="newEmailInput" />
                            <div class="flex justify-end">
                                <x-forms.button type="submit" isHighlighted>{{ __('profile.send_code') }}</x-forms.button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
         </template>
         @endif

        <form wire:submit="resetPassword">
            <section class="application-settings-section">
                <div class="application-settings-section-header">
                    <div>
                        <h2>{{ __('common.password') }}</h2>
                        <p>Changing your password signs out every active session. Your API tokens keep working, so check
                            them on the <a class="underline" href="{{ route('security.api-tokens') }}" wire:navigate>{{ __('profile.api_tokens') }}</a> page and revoke the ones that you do not know.</p>
                    </div>
                    <x-forms.button type="submit">{{ __('profile.change_password') }}</x-forms.button>
                </div>
                <div class="application-settings-section-body grid gap-4 sm:grid-cols-2">
                    <x-forms.input class="sm:col-span-2" id="current_password" :label="__('profile.current_password')"
                        required type="password" :copyable="false" />
                    <x-forms.input id="new_password" :label="__('common.new_password')" required type="password" :copyable="false" />
                    <x-forms.input id="new_password_confirmation" :label="__('common.confirm_new_password')" required
                        type="password" :copyable="false" />
                </div>
            </section>
        </form>

        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('common.two_factor_authentication') }}</h2>
                    <p>{{ __('profile.add_a_time_based_one_time') }}</p>
                </div>
                @if (request()->user()->two_factor_confirmed_at)
                    <x-status-badge status="Enabled" type="success" />
                @elseif (session('status') !== 'two-factor-authentication-enabled')
                    <x-modal-confirmation :title="__('profile.configure_two_factor_authentication')" :buttonTitle="__('common.configure_2fa')"
                        submitAction="enableTwoFactor" :confirmWithText="false" alwaysConfirmPassword
                        :actions="['Create a secret for your authenticator app. Two-factor authentication starts after you validate a code.']" />
                @endif
            </div>
            <div class="application-settings-section-body">
                @if (session('status') === 'two-factor-authentication-enabled')
                    <div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
                        <div
                            class="flex aspect-square items-center justify-center rounded-[10px] border border-neutral-200 bg-white p-5 dark:border-white/[0.07]">
                            {!! request()->user()->twoFactorQrCodeSvg() !!}
                        </div>
                        <div class="space-y-4">
                            <div>
                                <h3 class="text-sm font-semibold text-black dark:text-fg">{{ __('profile.finish_setup') }}</h3>
                                <p class="mt-1 text-sm text-neutral-500 dark:text-fg-dim">
                                    {{ __('common.scan_the_qr_code_then_enter') }}
                                </p>
                            </div>
                            <form action="/user/confirmed-two-factor-authentication" method="POST"
                                class="flex items-end gap-2"
                                x-init="$nextTick(() => $el.querySelector('input[name=code]')?.focus())">
                                @csrf
                                <x-forms.input name="code" type="text" inputmode="numeric" pattern="[0-9]*" id="code"
                                    :label="__('common.one_time_code')" required />
                                <x-forms.button type="submit">{{ __('common.validate_2fa') }}</x-forms.button>
                            </form>
                            <div x-data="{ showCode: false }">
                                <div x-cloak x-show="showCode" class="space-y-2 pb-3">
                                    <x-forms.copy-input :label="__('profile.setup_key')"
                                        :text="decrypt(request()->user()->two_factor_secret)" />
                                    <x-forms.copy-input :label="__('profile.setup_url')" :text="request()->user()->twoFactorQrCodeUrl()" />
                                </div>
                                <x-forms.button type="button" x-on:click="showCode = !showCode">
                                    <span x-text="showCode ? @js(__('common.hide_manual_setup')) : @js(__('common.show_manual_setup'))"></span>
                                </x-forms.button>
                            </div>
                        </div>
                    </div>
                @elseif (request()->user()->two_factor_confirmed_at)
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-modal-confirmation :title="__('profile.regenerate_recovery_codes_2')" :buttonTitle="__('profile.regenerate_recovery_codes')"
                                submitAction="regenerateRecoveryCodes" :confirmWithText="false" alwaysConfirmPassword
                                :actions="['Replace your recovery codes. The old codes stop working.']" />
                            <x-modal-confirmation :title="__('profile.disable_two_factor_authentication')" :buttonTitle="__('profile.disable_2fa')"
                                isErrorButton submitAction="disableTwoFactor" :confirmWithText="false" alwaysConfirmPassword
                                :actions="['Remove the authenticator secret and the recovery codes. Sign-in no longer asks for a one-time code.']" />
                        </div>
                        @if (session('status') === 'two-factor-authentication-confirmed'
                                || session('status') === 'recovery-codes-generated')
                            <ul aria-label="{{ __('profile.recovery_codes') }}"
                                class="grid gap-2 rounded-lg border border-neutral-200 bg-neutral-50 p-4 font-mono text-xs text-neutral-700 sm:grid-cols-2 dark:border-white/[0.07] dark:bg-white/[0.05] dark:text-fg-dim">
                                @foreach (request()->user()->recoveryCodes() as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @else
                    <x-empty size="sm" :title="__('profile.two_factor_authentication_is_off')"
                        :description="__('profile.configure_an_authenticator_app_to_add')"
                        icon-name="keys" />
                @endif
            </div>
        </section>

        <livewire:profile.passkeys />

        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('common.danger_zone_2') }}</h2>
                    <p>{{ __('profile.destructive_actions_for_your_account_cannot') }}</p>
                </div>
            </div>
            <div class="application-settings-section-body">
                <x-danger-zone :title="__('profile.delete_account')">
                    @if ($accountDeletionBlockers === [])
                        <p>
                            {{ __('profile.permanently_delete_your_account_from_coolify') }}
                        </p>
                        <ul class="space-y-1 text-xs">
                            <li>{{ __('profile.teams_where_you_are_the_only') }}</li>
                            <li>{{ __('profile.you_are_removed_from_all_other') }}</li>
                            <li>{{ __('profile.your_api_tokens_and_sessions_are') }}</li>
                        </ul>
                    @else
                        <p>{{ __('profile.before_you_can_delete_your_account') }}</p>
                        <ul class="space-y-1">
                            @foreach ($accountDeletionBlockers as $blocker)
                                <li>• {{ $blocker }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <x-slot:action>
                        @if ($accountDeletionBlockers === [])
                            <x-modal-confirmation :title="__('profile.confirm_account_deletion')" :buttonTitle="__('profile.delete_account')"
                                isErrorButton submitAction="deleteAccount"
                                :actions="$accountDeletionActions"
                                confirmationText="{{ $email }}"
                                :confirmationLabel="__('profile.enter_your_email_address_to_confirm')"
                                :shortConfirmationLabel="__('common.email')" :step3ButtonText="__('common.permanently_delete')" />
                        @else
                            <x-forms.button isError disabled
                                :tooltip="__('profile.resolve_the_requirements_shown_before_deleting')">
                                {{ __('profile.delete_account') }}
                            </x-forms.button>
                        @endif
                    </x-slot:action>
                </x-danger-zone>
            </div>
        </section>

        @if (session()->has('errors'))
            <x-callout type="danger" :title="__('profile.profile_update_failed')">
                {{ __('profile.something_went_wrong_please_review_the') }}
            </x-callout>
        @endif
    </div>
</div>
