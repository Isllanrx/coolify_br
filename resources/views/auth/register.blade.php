<?php
if (! function_exists('getOldOrLocal')) {
    function getOldOrLocal($key, $localValue)
    {
        return old($key) != '' ? old($key) : (app()->environment('local') ? $localValue : '');
    }
}

$name = getOldOrLocal('name', 'test3 normal user');
$email = getOldOrLocal('email', 'test3@example.com');
?>

<x-layout-simple>
    <x-auth.shell :title="__('common.coolify')"
        :description="$isFirstUser ? 'Create the root account for this instance.' : 'Create your account to get started.'">
        <div class="flex flex-col gap-4">
            @if ($isRootUserPredefined)
                <x-auth.alert type="warning">
                    <p class="font-medium">{{ __('sign_in.root_user_not_created') }}</p>
                    <p class="mt-0.5 text-black/70 dark:text-white/70">{{ __('sign_in.coolify_creates_the_root_account_from') }}</p>
                    <code class="mt-2 block font-mono text-xs">docker logs coolify</code>
                </x-auth.alert>
            @elseif ($isRootSetupWindowPending)
                <x-auth.alert type="warning">
                    <p class="font-medium">{{ __('sign_in.coolify_is_starting') }}</p>
                    <p class="mt-0.5 text-black/70 dark:text-white/70">{{ __('sign_in.coolify_has_not_finished_its_start') }}</p>
                    <code class="mt-2 block font-mono text-xs">docker restart coolify</code>
                </x-auth.alert>
            @elseif ($isRootSetupWindowClosed)
                <x-auth.alert type="warning">
                    <p class="font-medium">{{ __('sign_in.setup_window_closed') }}</p>
                    <p class="mt-0.5 text-black/70 dark:text-white/70">{{ __('sign_in.you_can_create_the_root_account', ['minutes' => \App\Support\RootSetupWindow::MINUTES]) }}</p>
                    <code class="mt-2 block font-mono text-xs">docker restart coolify</code>
                </x-auth.alert>
            @elseif ($isFirstUser)
                <x-auth.alert type="warning">
                    <p class="font-medium">{{ __('sign_in.full_instance_access') }}</p>
                    <p class="mt-0.5 text-black/70 dark:text-white/70">{{ __('sign_in.this_first_account_becomes_the_root', ['minutes' => \App\Support\RootSetupWindow::MINUTES]) }}</p>
                </x-auth.alert>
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

            @unless ($isRootSetupWindowClosed)
            <form action="/register" method="POST" class="flex flex-col gap-4">
                @csrf
                <x-forms.input id="name" required type="text" name="name" value="{{ $name }}" autofocus
                    autocomplete="name" label="{{ __('input.name') }}" />
                <x-forms.input id="email" required type="email" name="email" value="{{ $email }}"
                    autocomplete="email" label="{{ __('input.email') }}" />
                <x-forms.input id="password" required type="password" :copyable="false" name="password" autocomplete="new-password"
                    label="{{ __('input.password') }}" />
                <x-forms.input id="password_confirmation" required type="password" :copyable="false" name="password_confirmation"
                    autocomplete="new-password" label="{{ __('input.password.again') }}" />

                <div class="auth-guidance">
                    <x-reicon name="info-circle" class="mt-0.5 size-4 shrink-0" />
                    <p>{{ __('common.use_at_least_8_characters_with') }}</p>
                </div>

                <x-forms.button class="w-full justify-center" type="submit" isHighlighted>
                    {{ __('sign_in.create_account') }}
                </x-forms.button>
            </form>
            @endunless
        </div>

        @if (! $isFirstUser)
            <x-slot:footer>
                <span>{{ __('sign_in.already_have_an_account') }}</span>
                <a href="{{ route('login') }}"
                    class="auth-text-link underline">{{ __('auth.already_registered') }}</a>
            </x-slot:footer>
        @endif
    </x-auth.shell>
</x-layout-simple>
