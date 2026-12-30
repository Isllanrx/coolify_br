<x-auth.shell :title="__('common.two_factor_authentication_required')"
    :description="__('common.team_requires_two_factor_authentication_configure', ['team' => $teamName ?? __('common.your_team')])">
    <div class="flex flex-col gap-4">
        @if (request()->user()->two_factor_confirmed_at)
            <p class="text-sm text-neutral-500 dark:text-fg-dim">
                {{ __('common.two_factor_authentication_is_on_save') }}
            </p>
            <div
                class="grid gap-2 rounded-lg border border-neutral-200 bg-neutral-50 p-4 font-mono text-xs text-neutral-700 sm:grid-cols-2 dark:border-white/[0.07] dark:bg-white/[0.05] dark:text-fg-dim">
                @foreach (request()->user()->recoveryCodes() as $code)
                    <div>{{ $code }}</div>
                @endforeach
            </div>
            <a href="{{ route('dashboard') }}" class="button w-full justify-center">{{ __('common.continue') }}</a>
        @elseif (session('status') === 'two-factor-authentication-enabled' || request()->user()->two_factor_secret)
            <div
                class="flex items-center justify-center rounded-[10px] border border-neutral-200 bg-white p-5 dark:border-white/[0.07]">
                {!! request()->user()->twoFactorQrCodeSvg() !!}
            </div>
            <p class="text-sm text-neutral-500 dark:text-fg-dim">
                {{ __('common.scan_the_qr_code_then_enter') }}
            </p>
            <form action="/user/confirmed-two-factor-authentication" method="POST" class="flex flex-col gap-4"
                x-init="$nextTick(() => $el.querySelector('input[name=code]')?.focus())">
                @csrf
                <x-forms.input name="code" type="text" inputmode="numeric" pattern="[0-9]*" id="code"
                    :label="__('common.one_time_code')" required />
                {{-- Livewire views replace $errors with the component bag, so read the Fortify error from the session. --}}
                @if ($codeError = session('errors')?->getBag('confirmTwoFactorAuthentication')->first('code'))
                    <x-auth.alert type="error">{{ $codeError }}</x-auth.alert>
                @endif
                <x-forms.button class="w-full justify-center" type="submit" isHighlighted>{{ __('common.validate_2fa') }}</x-forms.button>
            </form>
            <div x-data="{ showCode: false }">
                <div x-cloak x-show="showCode" class="space-y-2 pb-3">
                    <x-forms.copy-input :text="decrypt(request()->user()->two_factor_secret)" />
                    <x-forms.copy-input :text="request()->user()->twoFactorQrCodeUrl()" />
                </div>
                <x-forms.button class="w-full justify-center" type="button" x-on:click="showCode = !showCode">
                    <span x-text="showCode ? @js(__('common.hide_manual_setup')) : @js(__('common.show_manual_setup'))"></span>
                </x-forms.button>
            </div>
        @else
            <form action="/user/two-factor-authentication" method="POST">
                @csrf
                <x-forms.button class="w-full justify-center" type="submit" isHighlighted>{{ __('common.configure_2fa') }}</x-forms.button>
            </form>
        @endif
        @if (!request()->user()->two_factor_confirmed_at && $teamsWithoutTwoFactor->isNotEmpty())
            <div class="flex flex-col gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                <p class="text-sm text-neutral-500 dark:text-fg-dim">{{ __('common.or_switch_to_a_team_that') }}</p>
                @foreach ($teamsWithoutTwoFactor as $teamWithoutTwoFactor)
                    <form action="{{ route('two-factor.required.switch-team') }}" method="POST">
                        @csrf
                        <input type="hidden" name="team_id" value="{{ $teamWithoutTwoFactor->id }}">
                        <x-forms.button class="w-full justify-center" type="submit">{{ $teamWithoutTwoFactor->name }}</x-forms.button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
    @unless (request()->user()->two_factor_confirmed_at)
        <x-slot:footer>
            <span>{{ __('common.not_now') }}</span>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="auth-text-link">{{ __('common.log_out') }}</button>
            </form>
        </x-slot:footer>
    @endunless
</x-auth.shell>
