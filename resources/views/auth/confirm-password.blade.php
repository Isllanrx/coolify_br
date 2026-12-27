<x-layout-simple>
    <x-auth.shell :title="__('common.coolify')" :description="__('sign_in.confirm_your_password_to_continue_to')">
        <div class="flex flex-col gap-4">
            @if (session('status'))
                <x-auth.alert type="success">{{ session('status') }}</x-auth.alert>
            @endif

            @if ($errors->any())
                <x-auth.alert type="error">
                    <div class="flex flex-col gap-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </x-auth.alert>
            @endif

            <div class="auth-guidance">
                <x-reicon name="info-circle" class="mt-0.5 size-4 shrink-0" />
                <p>{{ __('sign_in.this_is_a_secure_area_please') }}</p>
            </div>

            <form action="/user/confirm-password" method="POST" class="flex flex-col gap-4">
                @csrf
                <x-forms.input required type="password" :copyable="false" name="password" autocomplete="current-password" autofocus
                    label="{{ __('input.password') }}" />
                <x-forms.button class="w-full justify-center" type="submit" isHighlighted>
                    {{ __('auth.confirm_password') }}
                </x-forms.button>
            </form>

            @if ($can_confirm_with_passkey)
                <x-auth.passkey-verify options-route="passkey.confirm-options" submit-route="passkey.confirm"
                    :label="__('sign_in.confirm_with_a_passkey')" />
            @endif
        </div>
    </x-auth.shell>
</x-layout-simple>
